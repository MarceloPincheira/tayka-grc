"""Extrae en memoria la orientación de la edición chilena de 2022."""

import re
from itertools import groupby
from pathlib import Path
from typing import NamedTuple
from unicodedata import normalize

import pdfplumber


class _Line(NamedTuple):
    page: int
    bottom: float
    size: int
    text: str


_CODES = [
    f"{chapter}.{number}"
    for chapter, count in ((5, 37), (6, 8), (7, 14), (8, 34))
    for number in range(1, count + 1)
]
_SECTIONS = {
    "Control": "control",
    "Propósito": "purpose",
    "Guía": "guidance",
    "Otra información": "additional",
    "Otros datos": "additional",
}
_ITEM = re.compile(r"^([a-z]\)|\d+\)|—) ")
_REFERENCE = re.compile(r"\[(\d+)\]")


def _clean(text: str) -> str:
    # La fuente dibuja un espacio superpuesto a la segunda mitad de las ligaduras.
    text = normalize("NFKC", re.sub(r"([ﬁﬂ]) ", r"\1", text))
    text = re.sub(r"\s+([.,;:)])", r"\1", " ".join(text.split()))
    text = re.sub(r"([“(]) +", r"\1", text)
    text = re.sub(r"(\[\d+\])([“”])", r"\2 \1", text)
    return re.sub(r"(\[\d+\])(?=\w)", r"\1 ", text)


def _superscript(char: dict) -> bool:
    return round(char["size"], 1) == 9.1


def _baseline(char: dict) -> float:
    # Las llamadas del traductor se elevan 3,7 puntos sobre la línea de texto.
    return char["bottom"] + (3.7 if _superscript(char) else 0)


def _line(page: int, chars: list[dict]) -> _Line:
    parts = []
    chars.sort(key=lambda c: c["x0"])
    for raised, group in groupby(chars, _superscript):
        run = "".join(c["text"] for c in group)
        parts.append(f"[{run}]" if raised else run)
    return _Line(page, _baseline(chars[0]), round(max(c["size"] for c in chars)), _clean("".join(parts)))


def _lines(page) -> list[_Line]:
    # Solo la caja tipográfica interior. Excluye bandas laterales, cabecera y pie.
    chars = (c for c in page.chars if c["upright"] and 32 < c["x0"] < 566 and 70 < c["top"] < 785)
    lines = []
    group = []
    for char in sorted(chars, key=_baseline):
        if group and _baseline(char) - _baseline(group[0]) > 1.3:
            lines.append(_line(page.page_number, group))
            group = []
        group.append(char)
    if group:
        lines.append(_line(page.page_number, group))
    return lines


def _comparison(page, caption: _Line) -> tuple[str, float]:
    # La tabla de la guía 5.1 se lee por celdas. La tabla de atributos del
    # control siguiente, en la misma página, tiene cinco columnas.
    tables = [t for t in page.find_tables() if t.bbox[1] > caption.bottom and len(t.columns) == 3]
    if len(tables) != 1 or len(tables[0].rows) != 3:
        raise ValueError("No se pudo identificar la tabla de orientación 5.1.")
    cells = tables[0].extract(expand_ligatures=False)
    lines = [caption.text]
    for row in cells[1:]:
        lines.append(_clean(row[0]))
        for heading, value in zip(cells[0][1:], row[1:]):
            lines.append(f"  • {_clean(heading)} · {_clean(value)}")
    return "\n".join(lines), tables[0].bbox[3]


def _render(lines: list[_Line], translations: dict[str, str]) -> str:
    parts = []
    notes = []
    previous = None
    for line in lines:
        if previous:
            # Interlínea habitual de 13 puntos, separación de párrafos de 25.
            if line.page == previous.page and line.bottom - previous.bottom < 18:
                parts.append(" ")
            else:
                parts.append("\n" if _ITEM.match(line.text) else "\n\n")
        if re.match(r"^(?:\d+\)|—) ", line.text):
            parts.append("  ")
        parts.append(line.text)
        # Una nota al pie puede aparecer debajo del título del siguiente control.
        for key in _REFERENCE.findall(line.text):
            if key not in translations:
                raise ValueError(f"Nota sin referencia en la página {line.page}.")
            notes.append(f"[{key}] {translations.pop(key)}")
        previous = line
    if notes:
        parts.append("\n\n" + "\n".join(notes))
    return "".join(parts)


def extract(path: Path) -> dict[str, dict]:
    """Devuelve los 93 controles en orden, con páginas físicas numeradas desde 1."""
    guides = {}
    sections = {}
    translations = {}
    code = None
    field = None
    with pdfplumber.open(path) as pdf:
        if len(pdf.pages) != 205:
            raise ValueError("Se esperaba la edición chilena de 27002 de 205 páginas.")
        # El cuerpo comienza en la página 21 y el primer anexo en la 175.
        for page in pdf.pages[20:174]:
            skip_until = 0
            for line in _lines(page):
                if not line.text or line.bottom <= skip_until:
                    continue
                if line.size == 9 and (note := re.fullmatch(r"(\d+) (Del inglés.*)", line.text)):
                    translations[note[1]] = note[2]
                    continue
                if line.size >= 12:
                    code = field = None
                    if title := re.fullmatch(r"([5-8]\.\d+) (.+)", line.text):
                        code = title[1]
                        if code in guides:
                            raise ValueError(f"Control repetido en página {line.page}.")
                        guides[code] = {"guide_title": title[2], "guide_page": line.page}
                        sections[code] = {}
                    continue
                if not code:
                    continue
                if line.size == 11 and line.text in _SECTIONS:
                    field = _SECTIONS[line.text]
                    if field in sections[code]:
                        raise ValueError(f"Sección duplicada en {code}.")
                    sections[code][field] = []
                elif field:
                    if line.size == 10 and code == "5.1" and field == "guidance":
                        table, skip_until = _comparison(page, line)
                        line = line._replace(text=table)
                    sections[code][field].append(line)
                    guides[code]["guide_end_page"] = line.page
            page.close()

    if list(guides) != _CODES or set(translations) != {str(n) for n in range(1, 19)}:
        raise ValueError("La secuencia de controles o de notas de 27002 está incompleta.")
    for key, blocks in sections.items():
        if list(blocks) != ["control", "purpose", "guidance", "additional"] or not all(blocks.values()):
            raise ValueError(f"Faltan secciones o están desordenadas en {key}.")
        for field in ("purpose", "guidance", "additional"):
            text = _render(blocks[field], translations)
            guides[key][field] = None if field == "additional" and text == "Sin información." else text
    if translations:
        raise ValueError("Hay notas de traducción sin asignar.")
    return guides
