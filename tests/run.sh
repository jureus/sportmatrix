#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
find site tests -name '*.php' -print0 | xargs -0 -n1 php -l
node --check site/local/templates/sportmatrix/js/catalog22.js
php tests/basket.php
php tests/services.php
php tests/template.php
python3 tests/basket_http.py
python3 tests/endpoint_http.py
