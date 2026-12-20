"""Prepara un lote completo y canónico por stdout, sin escribir los textos en disco."""

import argparse
from hashlib import sha256
import json
from pathlib import Path
import re
import sys

import extract_27001
import extract_27002


SHA27001 = "3416610c48efef7eca3887231edaedc9dbc98d2abe118def8ddbb2d042f69d99"
SHA27002 = "2ccf4643be9963671c94e8579d230e0e95348f6e3bdad576cb51cfade4f619df"
GUIDE = ("guide_title", "purpose", "guidance", "additional", "guide_page", "guide_end_page")


def package(requirements: Path, guidance: Path) -> bytes:
    for path, expected in ((requirements, SHA27001), (guidance, SHA27002)):
        if sha256(path.read_bytes()).hexdigest() != expected:
            raise ValueError("La huella del documento no coincide con la edición autorizada.")
    entries = extract_27001.extract(requirements)
    guides = extract_27002.extract(guidance)
    if len(entries) != 123 or len(guides) != 93:
        raise ValueError("Cantidad de requisitos o controles inesperada.")
    for entry in entries:
        annex = entry["framework"] == "annex"
        if annex:
            guide = guides.pop(entry["code"].removeprefix("A."), None)
            if not guide or set(guide) != set(GUIDE):
                raise ValueError(f"Guía ausente o incompleta en {entry['code']}.")
            entry.update(guide)
        else:
            entry.update(dict.fromkeys(GUIDE))
        for key, value in entry.items():
            if value is None and (key == "additional" or (not annex and key in GUIDE)):
                continue
            if not value or (isinstance(value, str) and re.search(r"©|\ufffd|\(cid:\d+\)|[\x00-\x09\x0b-\x1f]", value)):
                raise ValueError(f"Campo incorrecto en {entry['code']}, {key}.")
    if guides:
        raise ValueError("Hay guías sin correspondencia en el Anexo A.")
    entries.sort(key=lambda entry: entry["code"])
    payload = dict(schema=1, sha27001=SHA27001, sha27002=SHA27002, entries=entries)
    return json.dumps(payload, ensure_ascii=False, sort_keys=True, separators=(",", ":")).encode("utf-8")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("iso27001", type=Path)
    parser.add_argument("iso27002", type=Path)
    args = parser.parse_args()
    if sys.stdout.isatty():
        parser.error("Envía la salida al comando de importación para proteger los textos.")
    try:
        data = package(args.iso27001, args.iso27002)
    except (ValueError, OSError) as error:
        parser.error(str(error))
    print("30 requisitos y 93 controles con guía. SHA-256", sha256(data).hexdigest(), file=sys.stderr)
    sys.stdout.buffer.write(data)
