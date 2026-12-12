# Quickstart: verificar la spec 004

Con el entorno reconstruido (`docker compose up -d --build`). En PowerShell usar `curl.exe`.

1. XSS reflejado: `curl -i "http://localhost:8080/index.php?controller=member&action=%3Cscript%3Ealert(1)%3C/script%3E"` → `404` y «La página que busca no existe.», sin el script.
2. Parámetro como arreglo: `curl -i "http://localhost:8080/index.php?controller[]=1"` → `404`, sin «Fatal error» ni `/var/www`.
3. Constructor: `curl -i "http://localhost:8080/index.php?controller=member&action=__construct"` → `404`.
4. Error interno: `docker compose stop db`, abrir Casilleros → `500` y «Ocurrió un error en el servidor…»; `docker compose logs app` muestra la línea `Error en LockerController::index | RuntimeException… | causado por PDOException…`; `docker compose start db`.
5. Cabeceras: `curl -I http://localhost:8080/` → `Server: Apache`, sin `X-Powered-By`, con `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` y `Content-Security-Policy`.
6. `curl -i -X TRACE http://localhost:8080/` → `405`.
7. Las páginas de Miembros, Clases, Pagos, Casilleros y Asignaciones responden 200, y eliminar o liberar sigue pidiendo confirmación.
8. Nodo cliente: `curl -I http://localhost:8081/assets/css/style.css` → `X-Content-Type-Options: nosniff`.

Resultado de la verificación del 2026-12-12: los ocho pasos dieron lo esperado.
