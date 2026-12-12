# Implementation Plan: Seguridad y pipeline

**Branch**: `feat/004-seguridad-pipeline` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/004-seguridad-pipeline/spec.md`

## Summary

El router pasa a `FrontController`, que solo ejecuta acciones públicas válidas, responde 404 sin repetir lo pedido y 500 genérico ante cualquier error, con el detalle en el log. La conexión a la base lanza un error genérico. Apache y PHP dejan de anunciar versiones y de mostrar errores, y envían cabeceras de seguridad. El informe `docs/INFORME_SEGURIDAD.md` compara el pipeline sobre el `main` del profesor con el módulo completo. Decisiones en [research.md](research.md).

## Technical Context

**Language/Version**: PHP 8.1, Apache 2.4 con `mod_headers`, Nginx 1.27

**Testing**: PHPUnit 9 (`FrontControllerTest`, `DatabaseConnectionTest`); pasos de [quickstart.md](quickstart.md)

**Constraints**: sin comentarios en el código; Miembros, Clases y Pagos sin cambios

## Constitution Check

| Principio | Cómo lo cumple la 004 | Estado |
|---|---|---|
| I. Cliente-Servidor | El cliente recibe solo mensajes genéricos; los detalles quedan en el servidor. | ✅ |
| II. MVC sin framework | `FrontController` es el controlador frontal del mismo MVC; sin dependencias nuevas. | ✅ |
| III. Seguridad | Corrige el XSS reflejado, la fuga de errores y las cabeceras. | ✅ |
| IV. Pruebas primero | 18 pruebas nuevas, en rojo antes de la implementación. | ✅ |
| V. Pipeline | El informe documenta cada job; el PR pasa `ci-cd.yml` y `security.yml`. | ✅ |
| VI. Simplicidad | Una clase y configuración; el pipeline del profesor no se toca. | ✅ |

## Project Structure

```text
controllers/FrontController.php       resolución de rutas y manejo de errores
models/LocksLockerRow.php             bloqueo de la fila del casillero (revisión de código)
views/layouts/header.php              mensajes solo con parámetros de texto
public/index.php                      usa FrontController y muestra la página de error
config/database.php                   error de conexión genérico
views/errors/request_rejected.php     página de error común para 403, 404, 405 y 500
docker/php/vhost.conf                 cabeceras, ServerTokens, TRACE e índices
docker/php/Dockerfile                 a2enmod headers
docker/php/gimnasio.ini               expose_php, display_errors y log_errors
docker/cliente/default.conf.template  nosniff en los archivos estáticos
tests/FrontControllerTest.php
tests/DatabaseConnectionTest.php
tests/LockerConcurrencyTest.php
docs/INFORME_SEGURIDAD.md
```
