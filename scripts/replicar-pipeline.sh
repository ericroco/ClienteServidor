#!/usr/bin/env bash
set -u
cd "${1:-.}"
PATRON_PELIGROSAS="eval\|exec\|system\|shell_exec\|passthru"

echo "== code-quality · php -l: archivos con error: $(find . -name '*.php' -not -path './vendor/*' -exec php -l {} \; 2>&1 | grep -vc 'No syntax errors')"
composer install --no-interaction --prefer-dist --quiet 2>/dev/null
echo "== code-quality · PHPCS: $(./vendor/bin/phpcs --standard=PSR12 --extensions=php --ignore='*/vendor/*,*/node_modules/*' --report=summary config/ models/ controllers/ public/index.php | grep -o 'A TOTAL.*')"
./vendor/bin/phpcs --standard=PSR12 --extensions=php --ignore='*/vendor/*' --report=source config/ models/ controllers/ public/index.php | grep -E '^\s*\[' | sed 's/  */ /g'
echo "== code-quality · PHPStan nivel 5: $(./vendor/bin/phpstan analyse --level=5 --memory-limit=1G --no-progress config/ models/ controllers/ 2>&1 | grep -oE '\[OK\] No errors|Found [0-9]+ errors?')"

echo "== security-scan · composer audit: $(composer audit 2>&1 | tail -1)"
echo "== security-scan · funciones peligrosas: total $(grep -r "$PATRON_PELIGROSAS" --include='*.php' . | wc -l), fuera de vendor $(grep -r "$PATRON_PELIGROSAS" --include='*.php' . | grep -vc '^./vendor/'), fuera de vendor y sin execute( $(grep -r "$PATRON_PELIGROSAS" --include='*.php' . | grep -v '^./vendor/' | grep -vc 'execute(')"
grep -r "->query(" --include="*.php" models/ controllers/ >/dev/null 2>&1
echo "== security-scan · prepared statements con el comando del pipeline: grep termina con código $? (2 = error de opciones, no revisa nada)"
echo "== security-scan · prepared statements con -e: $(grep -rn --include='*.php' -e '->query(' models/ controllers/ | grep -vc prepare)"
grep -rn --include='*.php' -e '->query(' models/ controllers/
echo "== security-scan · salidas sin htmlspecialchars: $(grep -r "echo.*$" --include='*.php' views/ | grep -vc htmlspecialchars)"
grep -r "echo.*$" --include='*.php' views/ | grep -v htmlspecialchars | cut -d: -f1 | sort | uniq -c

if [ -f phpunit.xml ] || [ -f phpunit.xml.dist ]; then
    echo "== unit-tests · PHPUnit: $(./vendor/bin/phpunit 2>&1 | grep -E '^(OK|Tests:|FAILURES|ERRORS)' | tr '\n' ' ')"
else
    echo "== unit-tests · PHPUnit: No se encontró configuración de PHPUnit, saltando pruebas"
fi

echo "== build · estructura: $(for carpeta in config models controllers views public; do [ -d "$carpeta" ] && printf '%s ' "$carpeta"; done)public/index.php=$([ -f public/index.php ] && echo sí || echo no)"
echo "== build · archivos PHP fuera de vendor: $(find . -type f -name '*.php' -not -path './vendor/*' | wc -l)"
echo "== security · credenciales en config/: $(grep -r "password.*=.*['\"].*['\"]" --include='*.php' config/ | grep -vc '//\|#')"
