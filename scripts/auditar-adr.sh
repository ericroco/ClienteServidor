#!/usr/bin/env bash
set -u

CLIENTE_URL="${1:-http://localhost:8081}"
APP="$CLIENTE_URL/index.php"
COMPOSE=(env MSYS_NO_PATHCONV=1 docker compose -f docker-compose.dos-nodos.yml)
IP_CLIENTE="172.28.0.10"
IP_SERVIDOR="172.28.0.20"
IP_BASE="172.29.0.30"
ADRS=(ADR-0001 ADR-0002 ADR-0004 ADR-0005 ADR-0006)

COOKIES="$(mktemp)"
PAGE="$(mktemp)"
trap 'rm -f "$COOKIES" "$PAGE"' EXIT

declare -A APROBADAS FALLIDAS
TOTAL_FALLAS=0
TOKEN=""

registrar() {
    local adr="$1" descripcion="$2" esperado="$3" obtenido="$4"
    if [ "$esperado" = "$obtenido" ]; then
        APROBADAS[$adr]=$(( ${APROBADAS[$adr]:-0} + 1 ))
        printf 'ok     %s  %s\n' "$adr" "$descripcion"
    else
        FALLIDAS[$adr]=$(( ${FALLIDAS[$adr]:-0} + 1 ))
        TOTAL_FALLAS=$((TOTAL_FALLAS + 1))
        printf 'FALLA  %s  %s: se esperaba «%s» y llegó «%s»\n' "$adr" "$descripcion" "$esperado" "$obtenido"
    fi
}

pedir() {
    curl -s -o "$PAGE" -w '%{http_code}' -b "$COOKIES" -c "$COOKIES" "$APP?$1"
}

enviar() {
    local query="$1"
    shift
    curl -s -o "$PAGE" -w '%{http_code}' -b "$COOKIES" -c "$COOKIES" -X POST "$APP?$query" "$@"
}

pagina_tiene() {
    grep -qF -- "$1" "$PAGE" && echo sí || echo no
}

se_cumple() {
    "$@" > /dev/null 2>&1 && echo sí || echo no
}

ips_de() {
    docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}} {{end}}' "$("${COMPOSE[@]}" ps -q "$1")"
}

puertos_publicados() {
    docker port "$("${COMPOSE[@]}" ps -q "$1")" | wc -l | tr -d ' '
}

esperar_al_cliente() {
    for _ in $(seq 1 40); do
        if [ "$(curl -s -o /dev/null -w '%{http_code}' "$APP?controller=member&action=index")" = "200" ]; then
            return 0
        fi
        sleep 2
    done
    return 1
}

auditoria_estatica() {
    echo "== Auditoría estática: fitness functions de tests/Architecture"
    if ! "${COMPOSE[@]}" exec -T servidor test -x vendor/bin/phpunit; then
        registrar "ADR-*" "vendor/ instalado en el nodo servidor" sí no
        return
    fi
    "${COMPOSE[@]}" exec -T servidor vendor/bin/phpunit --testsuite Arquitectura --testdox --colors=never > "$PAGE" 2>&1
    grep -E '✔|✘' "$PAGE" | sed 's/^ */       /'
    registrar "ADR-*" "fitness functions sin fallas" 0 "$(grep -c '✘' "$PAGE")"
}

auditoria_dos_nodos() {
    echo "== ADR-0006: dos nodos con IP propia y base solo desde el servidor"
    local ips_cliente ips_servidor
    ips_cliente=" $(ips_de cliente)"
    ips_servidor=" $(ips_de servidor)"
    echo "info   nodo cliente:${ips_cliente}| nodo servidor:${ips_servidor}"

    registrar ADR-0006 "el nodo cliente tiene la IP $IP_CLIENTE" sí "$(se_cumple grep -qF " $IP_CLIENTE " <<< "$ips_cliente")"
    registrar ADR-0006 "el nodo servidor tiene la IP $IP_SERVIDOR" sí "$(se_cumple grep -qF " $IP_SERVIDOR " <<< "$ips_servidor")"
    registrar ADR-0006 "el nodo cliente no tiene IP en la red de datos" no "$(se_cumple grep -qF " 172.29." <<< "$ips_cliente")"
    registrar ADR-0006 "el nodo cliente llega al servidor por HTTP" sí \
        "$(se_cumple "${COMPOSE[@]}" exec -T cliente wget -q -T 3 -O /dev/null "http://$IP_SERVIDOR/index.php")"
    registrar ADR-0006 "el nodo cliente tiene nc para probar la base" sí "$(se_cumple "${COMPOSE[@]}" exec -T cliente which nc)"
    registrar ADR-0006 "el nodo cliente NO llega a la base ($IP_BASE:5432)" no \
        "$(se_cumple "${COMPOSE[@]}" exec -T cliente nc -z -w 2 "$IP_BASE" 5432)"
    registrar ADR-0006 "el nodo servidor sí llega a la base" sí \
        "$(se_cumple "${COMPOSE[@]}" exec -T servidor bash -c "exec 3<>/dev/tcp/$IP_BASE/5432")"
    registrar ADR-0006 "el nodo servidor no publica puertos" 0 "$(puertos_publicados servidor)"
    registrar ADR-0006 "la base no publica puertos" 0 "$(puertos_publicados db)"

    pedir 'controller=member&action=index' > /dev/null
    registrar ADR-0006 "el pie muestra la IP del nodo servidor" sí "$(pagina_tiene "Nodo servidor: $IP_SERVIDOR")"
    registrar ADR-0006 "el servidor recibe la petición desde el nodo cliente" sí "$(pagina_tiene "Petición recibida desde: $IP_CLIENTE")"
    registrar ADR-0006 "la respuesta pasa por el nodo cliente (X-Nodo-Cliente)" sí \
        "$(se_cumple grep -qi '^X-Nodo-Cliente' <<< "$(curl -s -D - -o /dev/null "$APP?controller=member&action=index")")"
    registrar ADR-0006 "el registro del servidor tiene la IP del cliente" sí \
        "$(se_cumple grep -qF "$IP_CLIENTE" <<< "$("${COMPOSE[@]}" logs --tail 300 servidor 2>&1)")"
}

auditoria_cliente_delgado() {
    echo "== ADR-0001 y ADR-0002: el servidor genera cada página y solo atiende rutas del mapa"
    local controlador
    for controlador in $(awk '$3 == "index" {print $2}' <<< "$RUTAS"); do
        registrar ADR-0002 "el listado de «$controlador» responde" 200 "$(pedir "controller=$controlador&action=index")"
        registrar ADR-0001 "«$controlador» llega como página HTML completa" sí "$(pagina_tiene '</html>')"
        registrar ADR-0001 "«$controlador» trae una sola etiqueta <script>" 1 "$(grep -o '<script' "$PAGE" | wc -l | tr -d ' ')"
    done
    registrar ADR-0002 "un controlador fuera del mapa responde 404" 404 "$(pedir 'controller=instructor&action=index')"
    registrar ADR-0002 "una acción con script responde 404" 404 "$(pedir 'controller=member&action=%3Cscript%3Ealert(1)%3C/script%3E')"
    registrar ADR-0002 "el script pedido no se refleja" no "$(pagina_tiene '<script>alert(1)')"
    registrar ADR-0002 "un método interno no se puede pedir" 404 "$(pedir 'controller=member&action=__construct')"
}

auditoria_post_y_token() {
    echo "== ADR-0004: todo cambio va por POST con token CSRF"
    pedir 'controller=locker&action=index' > /dev/null
    TOKEN="$(grep -oE 'name="csrf_token" value="[0-9a-f]{64}"' "$PAGE" | head -1 | grep -oE '[0-9a-f]{64}')"
    registrar ADR-0004 "las páginas entregan un token CSRF de 64 caracteres" 64 "${#TOKEN}"

    local controlador accion
    while read -r _ controlador accion; do
        registrar ADR-0004 "GET a $controlador/$accion se rechaza" 405 "$(pedir "controller=$controlador&action=$accion")"
        registrar ADR-0004 "POST sin token a $controlador/$accion se rechaza" 403 \
            "$(curl -s -o /dev/null -w '%{http_code}' -X POST -d 'id=1' "$APP?controller=$controlador&action=$accion")"
    done < <(grep '^POST ' <<< "$RUTAS")
}

auditoria_servidor_autoridad() {
    echo "== ADR-0005: el servidor valida aunque el cliente se salte el formulario"
    local controlador
    for controlador in $(awk '$1 == "POST" && $3 == "store" {print $2}' <<< "$RUTAS"); do
        registrar ADR-0005 "un $controlador/store vacío con token válido devuelve 422" 422 \
            "$(enviar "controller=$controlador&action=store" --data-urlencode "csrf_token=$TOKEN")"
    done
}

resumen() {
    echo
    echo "== Resumen por ADR"
    printf '%-9s %9s %8s\n' "ADR" "aprobadas" "fallas"
    local adr
    for adr in "ADR-*" "${ADRS[@]}"; do
        printf '%-9s %9s %8s\n' "$adr" "${APROBADAS[$adr]:-0}" "${FALLIDAS[$adr]:-0}"
    done
    echo "ADR-0003  reemplazado por ADR-0004: se audita con las pruebas de ADR-0004"
    if [ "$TOTAL_FALLAS" -eq 0 ]; then
        echo "Veredicto: la solución CUMPLE los ADR del estilo Cliente-Servidor."
        return 0
    fi
    echo "Veredicto: la solución NO cumple: $TOTAL_FALLAS comprobaciones fallaron."
    return 1
}

echo "Auditoría de ADR del estilo Cliente-Servidor contra $CLIENTE_URL ($(date '+%Y-%m-%d %H:%M'))"
if ! esperar_al_cliente; then
    echo "El nodo cliente no responde en $CLIENTE_URL. Levante docker-compose.dos-nodos.yml."
    exit 2
fi
RUTAS="$("${COMPOSE[@]}" exec -T servidor php scripts/rutas.php)"
echo "info   rutas del mapa: $(wc -l <<< "$RUTAS" | tr -d ' ') ($(grep -c '^POST ' <<< "$RUTAS") modifican datos)"

auditoria_estatica
auditoria_dos_nodos
auditoria_cliente_delgado
auditoria_post_y_token
auditoria_servidor_autoridad
resumen
