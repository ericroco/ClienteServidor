#!/usr/bin/env bash
set -u

BASE_URL="${1:-http://localhost:8080}"
APP="$BASE_URL/index.php"
COOKIES="$(mktemp)"
PAGE="$(mktemp)"
trap 'rm -f "$COOKIES" "$PAGE"' EXIT

TEST_CODE="E2E-$(date +%H%M%S)"
PASSED=0
FAILED=0
TOKEN=""

check() {
    local description="$1" expected="$2" actual="$3"
    if [ "$expected" = "$actual" ]; then
        PASSED=$((PASSED + 1))
        echo "ok     $description"
    else
        FAILED=$((FAILED + 1))
        echo "FALLA  $description: se esperaba «$expected» y llegó «$actual»"
    fi
}

fetch() {
    curl -s -o "$PAGE" -w '%{http_code}' -b "$COOKIES" -c "$COOKIES" "$APP?$1"
}

submit() {
    local query="$1"
    shift
    curl -s -o "$PAGE" -w '%{http_code} %{redirect_url}' -b "$COOKIES" -c "$COOKIES" \
        -X POST "$APP?$query" --data-urlencode "csrf_token=$TOKEN" "$@"
}

outcome() {
    local status="${1%% *}" location="${1#* }"
    if [ "$status" = "302" ]; then
        echo "$location" | grep -oE '(success|error)=[a-z_]+' | head -1
    else
        echo "$status"
    fi
}

page_has() {
    grep -qF -- "$1" "$PAGE" && echo sí || echo no
}

locker_row() {
    awk -v code="<strong>$1</strong>" 'index($0, code) {inside = 1} inside {print} inside && /<\/tr>/ {exit}' "$PAGE"
}

first_number_after() {
    grep -oE "$1[0-9]+" | head -1 | grep -oE '[0-9]+$'
}

echo "Recorrido del módulo de casilleros contra $BASE_URL"

check "lista de casilleros responde" "200" "$(fetch 'controller=locker&action=index')"
TOKEN="$(grep -oE 'name="csrf_token" value="[0-9a-f]{64}"' "$PAGE" | head -1 | grep -oE '[0-9a-f]{64}')"
check "la página trae un token CSRF de 64 caracteres" "64" "${#TOKEN}"
tr '\n' ' ' < "$PAGE" | grep -oE 'Nodo servidor:[^<]*' | tr -s ' ' | sed 's/^/info   /'

check "GET a eliminar se rechaza" "405" "$(fetch 'controller=locker&action=delete')"
check "POST sin token se rechaza" "403" "$(curl -s -o /dev/null -w '%{http_code}' -b "$COOKIES" -X POST -d 'id=1' "$APP?controller=locker&action=delete")"
check "una acción con script responde 404" "404" "$(fetch 'controller=member&action=%3Cscript%3Ealert(1)%3C/script%3E')"
check "el script no se refleja" "no" "$(page_has '<script>alert(1)')"
check "un mensaje pedido como arreglo no rompe la página" "200" "$(fetch 'controller=locker&action=index&success[]=x')"
check "la página con el arreglo termina completa" "sí" "$(page_has '</html>')"

check "crear $TEST_CODE" "success=created" "$(outcome "$(submit 'controller=locker&action=store' \
    --data-urlencode "code=$TEST_CODE" --data-urlencode 'location=Pasillo de pruebas' \
    -d 'size=small' --data-urlencode 'monthly_fee=3,50' -d 'notes=')")"
check "crear un código repetido devuelve el formulario" "422" "$(outcome "$(submit 'controller=locker&action=store' \
    --data-urlencode "code=$TEST_CODE" --data-urlencode 'location=Otro' -d 'size=small' -d 'monthly_fee=1')")"
check "el formulario explica el error" "sí" "$(page_has 'Ya existe un casillero con ese código')"

fetch 'controller=locker&action=index' > /dev/null
TEST_LOCKER_ID="$(locker_row "$TEST_CODE" | first_number_after 'action=edit&(amp;)?id=')"
check "$TEST_CODE aparece disponible" "sí" "$(locker_row "$TEST_CODE" | grep -qF 'Disponible' && echo sí || echo no)"
check "$TEST_CODE tiene el enlace Asignar" "sí" "$(locker_row "$TEST_CODE" | grep -qF 'Asignar' && echo sí || echo no)"

check "editar $TEST_CODE" "success=updated" "$(outcome "$(submit 'controller=locker&action=update' \
    -d "id=$TEST_LOCKER_ID" --data-urlencode "code=$TEST_CODE" --data-urlencode 'location=Pasillo editado' \
    -d 'size=medium' -d 'monthly_fee=4')")"
check "poner $TEST_CODE en mantenimiento" "success=maintenance_on" "$(outcome "$(submit 'controller=locker&action=maintenance' -d "id=$TEST_LOCKER_ID" -d 'under_maintenance=1')")"
fetch 'controller=locker&action=index' > /dev/null
check "en mantenimiento no se puede asignar" "no" "$(locker_row "$TEST_CODE" | grep -qF 'Asignar' && echo sí || echo no)"
check "quitar el mantenimiento" "success=maintenance_off" "$(outcome "$(submit 'controller=locker&action=maintenance' -d "id=$TEST_LOCKER_ID" -d 'under_maintenance=0')")"
check "eliminar $TEST_CODE, que no tiene historial" "success=deleted" "$(outcome "$(submit 'controller=locker&action=delete' -d "id=$TEST_LOCKER_ID")")"

fetch 'controller=locker&action=index' > /dev/null
LOCKER_ID="$(first_number_after 'controller=locker_assignment&(amp;)?action=create&(amp;)?locker_id=' < "$PAGE")"
LOCKER_CODE="$(grep -B30 -E "action=create&(amp;)?locker_id=$LOCKER_ID\"" "$PAGE" | grep -oE '<strong>[^<]+</strong>' | tail -1 | sed -E 's/<\/?strong>//g')"
echo "info   se asigna el casillero disponible $LOCKER_CODE (id $LOCKER_ID)"

check "abrir Asignar desde el casillero" "200" "$(fetch "controller=locker_assignment&action=create&locker_id=$LOCKER_ID")"
check "el casillero viene elegido" "sí" "$(grep -qE "value=\"$LOCKER_ID\" selected" "$PAGE" && echo sí || echo no)"
TODAY="$(grep -oE 'max="[0-9]{4}-[0-9]{2}-[0-9]{2}"' "$PAGE" | head -1 | grep -oE '[0-9-]{10}')"
MEMBER_ID="$(awk '/<select id="member_id"/,/<\/select>/' "$PAGE" | first_number_after 'value="')"
check "hay un miembro activo sin casillero" "sí" "$([ -n "$MEMBER_ID" ] && echo sí || echo no)"

check "una fecha futura se rechaza" "422" "$(outcome "$(submit 'controller=locker_assignment&action=store' \
    -d "locker_id=$LOCKER_ID" -d "member_id=$MEMBER_ID" -d 'assigned_on=2999-01-01')")"
check "asignar $LOCKER_CODE" "success=assigned" "$(outcome "$(submit 'controller=locker_assignment&action=store' \
    -d "locker_id=$LOCKER_ID" -d "member_id=$MEMBER_ID" -d "assigned_on=$TODAY")")"
fetch 'controller=locker&action=index' > /dev/null
check "$LOCKER_CODE queda ocupado" "sí" "$(locker_row "$LOCKER_CODE" | grep -qF 'Ocupado' && echo sí || echo no)"
check "asignar otra vez el mismo casillero se rechaza" "422" "$(outcome "$(submit 'controller=locker_assignment&action=store' \
    -d "locker_id=$LOCKER_ID" -d "member_id=$MEMBER_ID" -d "assigned_on=$TODAY")")"
check "el formulario explica que está ocupado" "sí" "$(page_has 'ya está ocupado')"

fetch 'controller=locker_assignment&action=index' > /dev/null
ASSIGNMENT_ID="$(locker_row "$LOCKER_CODE" | first_number_after 'name="id" value="')"
check "liberar $LOCKER_CODE" "success=released" "$(outcome "$(submit 'controller=locker_assignment&action=release' -d "id=$ASSIGNMENT_ID")")"
check "liberar otra vez se rechaza" "error=assignment_already_released" "$(outcome "$(submit 'controller=locker_assignment&action=release' -d "id=$ASSIGNMENT_ID")")"
check "el historial responde" "200" "$(fetch "controller=locker_assignment&action=history&locker_id=$LOCKER_ID")"
check "el historial muestra la asignación liberada" "sí" "$(page_has 'Liberada')"
check "un casillero con historial no se elimina" "error=locker_has_history" "$(outcome "$(submit 'controller=locker&action=delete' -d "id=$LOCKER_ID")")"

echo "Resultado: $PASSED correctas, $FAILED fallidas"
[ "$FAILED" -eq 0 ]
