#!/usr/bin/env bash
# Copia el simulador de la pulsera a backend/public/mando/ para que Laravel lo sirva en /mando/
# (y el botón de zona de los testigos en /mando/zona.html).
#
#   bash scripts/build-mando.sh
#
# - Solo copia lo que necesita el navegador: index.html, zona.html, css/, js/ y assets/ (ni dev/ ni test/).
# - Añade <base href="/mando/"> para que funcione tanto en /mando como en /mando/.
# - La API queda en la misma web (/api/v1): sin CORS y sin configurar nada en el simulador.
# - backend/public/mando/ no se sube al repo (.gitignore): se genera en cada despliegue.
#
# Ejecutarlo después de cada `git pull` en el servidor, antes de arrancar o reconstruir el backend.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SRC="$ROOT/simulator"
DEST="$ROOT/backend/public/mando"
PAGES=(index.html zona.html)

for page in "${PAGES[@]}"; do
  if [ ! -f "$SRC/$page" ]; then
    echo "No encuentro $SRC/$page" >&2
    exit 1
  fi
done

rm -rf "$DEST"
mkdir -p "$DEST"
for page in "${PAGES[@]}"; do
  cp "$SRC/$page" "$DEST/"
done
cp -R "$SRC/css" "$SRC/js" "$SRC/assets" "$DEST/"

# La copia servida directamente por Laravel no pasa por el proxy del simulador.
sed -i "s#export const DEFAULT_API_BASE = './api/v1';#export const DEFAULT_API_BASE = '/api/v1';#" "$DEST/js/config.js"
if ! grep -Fq "export const DEFAULT_API_BASE = '/api/v1';" "$DEST/js/config.js"; then
  echo "No se ha podido configurar la API de la copia del simulador." >&2
  exit 1
fi

# <base> justo después de <head>: las rutas relativas (css/, js/, assets/) cuelgan de /mando/.
for page in "${PAGES[@]}"; do
  sed -i.bak 's#<head>#<head>\n  <base href="/mando/">#' "$DEST/$page"
  rm -f "$DEST/$page.bak"
  if ! grep -q '<base href="/mando/">' "$DEST/$page"; then
    echo "No se ha podido añadir <base href=\"/mando/\"> a $page" >&2
    exit 1
  fi
done

echo "Simulador copiado en backend/public/mando/ ($(find "$DEST" -type f | wc -l | tr -d ' ') ficheros)."
echo "Pulsera: <servidor>/mando/ · Botón de zona: <servidor>/mando/zona.html · API: <servidor>/api/v1"
