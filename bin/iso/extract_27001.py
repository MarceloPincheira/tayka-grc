"""Lee la estructura y las tablas de la edición chilena de 2023."""

from pathlib import Path
import re
from unicodedata import normalize

import pdfplumber


_PARENTS = {"6.1", "7.5", "9.2", "9.3"}
_CLAUSES = (
    "4.1 4.2 4.3 4.4 5.1 5.2 5.3 6.1.1 6.1.2 6.1.3 6.2 6.3 7.1 7.2 7.3 7.4 "
    "7.5.1 7.5.2 7.5.3 8.1 8.2 8.3 9.1 9.2.1 9.2.2 9.3.1 9.3.2 9.3.3 10.1 10.2"
).split()


def _clean(text: str) -> str:
    # El espacio superpuesto en la fuente puede partir las palabras con ligadura.
    text = normalize("NFKC", re.sub(r"([ﬁﬂ]) ", r"\1", text))
    return re.sub(r"\s+([.,;:)])", r"\1", " ".join(text.split()))


def _clauses(pages: list) -> list[dict]:
    entries = []
    parents = {}
    section = None
    current = None
    previous_bottom = 0
    for page in pages:
        # Excluir cabeceras, pies y márgenes de la copia.
        body = page.crop((40, 75, 554, 786))
        for line in body.extract_text_lines(expand_ligatures=False):
            text = _clean(line["text"])
            if "Bold" in line["chars"][0]["fontname"]:
                code, name = text.split(" ", 1)
                current = None
                if code.isdigit():
                    section = f"{code} · {name}"
                    continue
                if code in _PARENTS:
                    parents[code] = name
                    continue
                if code.count(".") == 2:
                    name = parents[code.rsplit(".", 1)[0]] + " · " + name
                if not section or not section.startswith(code.split(".")[0] + " · "):
                    raise ValueError(f"Sección inesperada en la página {page.page_number}.")
                current = dict(code=code, name=name, section=section, framework="requirement",
                               page=page.page_number, statement="")
                entries.append(current)
                continue
            if current is None:
                raise ValueError(f"Párrafo sin cláusula en la página {page.page_number}.")
            if current["statement"]:
                new_page = current["end_page"] != page.page_number
                paragraph = (new_page and current["statement"].endswith((".", ":", ";"))) or (
                    not new_page and line["top"] - previous_bottom > 8)
                if re.match(r"^(?:[a-z]\)|\d+\)|—) ", text):
                    current["statement"] += "\n"
                    if text[0].isdigit():
                        current["statement"] += "  "
                else:
                    current["statement"] += "\n\n" if paragraph else " "
            current["statement"] += text
            current["end_page"] = page.page_number
            previous_bottom = line["bottom"]
        page.close()
    if [entry["code"] for entry in entries] != _CLAUSES or set(parents) != _PARENTS:
        raise ValueError("Secuencia de requisitos incompleta.")
    return entries


def _annex(pages: list) -> list[dict]:
    entries = []
    group = None
    section = None
    for page in pages:
        table, = page.extract_tables(table_settings={"text_expand_ligatures": False})
        for code, name, body in table:
            if body is None:
                group = code
                section = f"{code} · {_clean(name)}"
                continue
            label, _, statement = body.partition("\n")
            if label != "Control" or group != code.split(".")[0]:
                raise ValueError(f"Tabla inesperada en la página {page.page_number}.")
            entries.append(dict(code="A." + code, name=_clean(name), section=section, framework="annex",
                                statement=_clean(statement), page=page.page_number, end_page=page.page_number))
        page.close()
    return entries


def extract(path: Path) -> list[dict]:
    with pdfplumber.open(path) as pdf:
        if len(pdf.pages) != 30:
            raise ValueError("Se esperaba la edición chilena de 27001 de 30 páginas.")
        return _clauses(pdf.pages[7:18]) + _annex(pdf.pages[18:28])
