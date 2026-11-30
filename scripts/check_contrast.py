#!/usr/bin/env python3
"""Comprueba que los colores de docs/design.md cumplen WCAG 2.2 nivel AAA.

Lee las tablas de tokens de color de docs/design.md (§2.1 y los del mando en §8.1: filas con
`token` y `#RRGGBB`) y calcula el
contraste de cada par que usa la interfaz con la fórmula de WCAG 2.2.

Mínimos (ver docs/design.md, §2.1):
- Texto: 7:1 (1.4.6 Contraste mejorado, AAA). Lo pedimos también al texto grande.
- Bordes, iconos, forma de los botones y foco: 3:1 (1.4.11 y 2.4.13).

Uso:  python3 scripts/check_contrast.py   (sale con código 1 si algún par no cumple)
"""

import re
import sys
from pathlib import Path

DESIGN = Path(__file__).resolve().parent.parent / "docs" / "design.md"

TEXT = 7.0
NON_TEXT = 3.0

# Fondos claros sobre los que puede ir texto en la app y en la web
LIGHT_BACKGROUNDS = ["bg", "surface", "soft-help", "soft-ok", "pause", "attn-watch", "attn-priority"]

# (primer plano, fondo, mínimo, dónde se usa)
PAIRS = (
    [("text", b, TEXT, "texto principal") for b in LIGHT_BACKGROUNDS]
    + [("text-muted", b, TEXT, "texto secundario") for b in LIGHT_BACKGROUNDS]
    + [
        ("on-action", "primary", TEXT, "texto de \"Necesito ayuda\" y botones principales"),
        ("on-action", "secondary", TEXT, "texto de \"¿Cómo estoy?\""),
        ("on-action", "urgent", TEXT, "texto de \"Necesito ayuda ya\""),
        ("primary", "bg", TEXT, "enlaces y menú activo (web)"),
        ("primary", "surface", TEXT, "enlaces sobre tarjetas (web)"),
        ("primary", "soft-help", TEXT, "menú activo y estado de la petición"),
        ("secondary", "surface", TEXT, "etiqueta \"Ya está\" (web)"),
        ("secondary", "soft-ok", TEXT, "etiqueta \"Ya está\" sobre fondo suave"),
        ("urgent", "surface", TEXT, "texto de nivel urgente sobre blanco"),
        ("border", "bg", NON_TEXT, "borde de botones y campos"),
        ("border", "surface", NON_TEXT, "borde de tarjetas neutras"),
        ("focus", "bg", NON_TEXT, "anillo de foco"),
        ("focus", "surface", NON_TEXT, "anillo de foco sobre blanco"),
        ("primary", "bg", NON_TEXT, "forma del botón principal"),
        ("secondary", "bg", NON_TEXT, "forma del botón \"¿Cómo estoy?\""),
        ("urgent", "bg", NON_TEXT, "forma y borde del botón urgente"),
        ("primary", "surface", NON_TEXT, "pictograma o icono primario sobre blanco"),
        # Mando (pulsera), §8.1
        ("text", "mando-good", TEXT, "mando: texto de \"Bien\" (celeste)"),
        ("text", "mando-okay", TEXT, "mando: texto de \"Regular\" (amarillo)"),
        ("on-action", "mando-bad", TEXT, "mando: texto de \"Mal\""),
        ("on-action", "mando-help", TEXT, "mando: texto de \"Necesito ayuda\""),
        ("mando-edge", "bg", NON_TEXT, "mando: borde de los botones sobre el fondo"),
        ("mando-edge", "mando-good", NON_TEXT, "mando: borde sobre el celeste"),
        ("mando-edge", "mando-okay", NON_TEXT, "mando: borde sobre el amarillo"),
        ("mando-bad", "bg", NON_TEXT, "mando: forma del botón \"Mal\""),
        ("mando-help", "bg", NON_TEXT, "mando: forma del botón \"Necesito ayuda\""),
        ("secondary", "surface", NON_TEXT, "botón de zona: luz encendida"),
        # Tema oscuro automático (§2.1)
        ("dark-text", "dark-bg", TEXT, "oscuro: texto"),
        ("dark-text", "dark-surface", TEXT, "oscuro: texto sobre tarjetas"),
        ("dark-text", "dark-soft-help", TEXT, "oscuro: texto de la petición de ayuda"),
        ("dark-text", "dark-soft-ok", TEXT, "oscuro: texto de \"Gracias\" y \"Ya está\""),
        ("dark-text-muted", "dark-bg", TEXT, "oscuro: texto secundario"),
        ("dark-text-muted", "dark-surface", TEXT, "oscuro: texto secundario sobre tarjetas"),
        ("dark-link", "dark-bg", TEXT, "oscuro: enlaces"),
        ("dark-link", "dark-surface", TEXT, "oscuro: enlaces sobre tarjetas"),
        ("dark-border", "dark-bg", NON_TEXT, "oscuro: bordes"),
        ("dark-edge", "dark-bg", NON_TEXT, "oscuro: borde de los botones del mando"),
        ("dark-edge", "mando-bad", NON_TEXT, "oscuro: borde sobre el naranja"),
        ("dark-edge", "mando-help", NON_TEXT, "oscuro: borde sobre el azul"),
        ("dark-focus", "dark-bg", NON_TEXT, "oscuro: anillo de foco"),
        ("dark-focus", "dark-surface", NON_TEXT, "oscuro: anillo de foco sobre tarjetas"),
        ("dark-light-on", "dark-surface", NON_TEXT, "oscuro: luz encendida del botón de zona"),
    ]
)


def luminance(hex_color: str) -> float:
    channels = [int(hex_color[i : i + 2], 16) / 255 for i in (1, 3, 5)]
    linear = [c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4 for c in channels]
    return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2]


def contrast(a: str, b: str) -> float:
    high, low = sorted((luminance(a), luminance(b)), reverse=True)
    return (high + 0.05) / (low + 0.05)


def read_tokens() -> dict[str, str]:
    row = re.compile(r"^\|\s*`([a-z-]+)`\s*\|\s*`?(#[0-9A-Fa-f]{6})`?\s*\|", re.MULTILINE)
    return {name: value.upper() for name, value in row.findall(DESIGN.read_text(encoding="utf-8"))}


def main() -> int:
    tokens = read_tokens()
    failures = 0
    for fg, bg, minimum, use in PAIRS:
        missing = [t for t in (fg, bg) if t not in tokens]
        if missing:
            print(f"FALTA   {', '.join(missing)}: no está en la tabla de docs/design.md")
            failures += 1
            continue
        ratio = contrast(tokens[fg], tokens[bg])
        ok = ratio >= minimum
        failures += not ok
        mark = "OK    " if ok else "FALLA "
        print(f"{mark} {ratio:5.2f}:1 (mín. {minimum:g}:1)  {fg} sobre {bg}  · {use}")
    print()
    if failures:
        print(f"{failures} par(es) no cumplen WCAG 2.2 AAA. Cambia el token en docs/design.md.")
        return 1
    print(f"Los {len(PAIRS)} pares cumplen WCAG 2.2 AAA.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
