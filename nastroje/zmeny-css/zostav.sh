#!/usr/bin/env bash
# Zostaví includes/zmeny.css pre stránku Správa → Zmeny (Tailwind CSS 3).
# Treba len vtedy, keď sa v admin/zmeny.php, includes/zmeny.php alebo includes/zmeny.js
# použije trieda, ktorá v CSS ešte nie je. Potrebuje Node.js (npx).
#   bash nastroje/zmeny-css/zostav.sh
set -euo pipefail
cd "$(dirname "$0")"
npx --yes -p tailwindcss@3.4.19 \
    tailwindcss -c tailwind.config.js -i input.css -o ../../includes/zmeny.css --minify
echo "Hotovo: includes/zmeny.css"
