# Implementation Plan: Integración, demo y video

**Branch**: `feat/005-integracion-video` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/005-integracion-video/spec.md`

## Summary

Dos enlaces en `views/lockers/index.php` («Asignar» para los disponibles e «Historial» para todos)
reutilizan las acciones de la 002, que ya aceptan `locker_id`. El README gana la sección completa del
módulo. `docs/GUION_VIDEO.md` sigue el esquema de la sección 9 de `plan.md`.
`tests/e2e/recorrido_casilleros.sh` recorre por HTTP lo mismo que muestra el video y cubre los
controladores, que PHPUnit no alcanza porque escriben la página y terminan con `exit`.

## Technical Context

**Language/Version**: PHP 8.1 (vista), Bash y curl (recorrido)

**Testing**: el recorrido contra `localhost:8080` y `localhost:8081`; PHPUnit sin cambios

**Constraints**: sin comentarios en el código; el recorrido deja los datos como estaban, salvo una
asignación liberada en el historial

## Constitution Check

| Principio | Cómo lo cumple la 005 | Estado |
|---|---|---|
| I. Cliente-Servidor | El recorrido usa solo HTTP, como el navegador, contra cualquiera de los dos nodos. | ✅ |
| II. MVC sin framework | Solo cambia una vista; las acciones son las de la 002. | ✅ |
| III. Seguridad | Los enlaces son GET a páginas que no modifican datos; los valores van con `htmlspecialchars`. El recorrido comprueba 405, 403 y 404. | ✅ |
| IV. Pruebas primero | El recorrido se escribió antes de dar la spec por cerrada y falló hasta corregir sus patrones de búsqueda. | ✅ |
| V. Pipeline | El PR pasa `ci-cd.yml` y `security.yml`. | ✅ |
| VI. Simplicidad | Bash y curl, sin dependencias nuevas. | ✅ |

## Project Structure

```text
views/lockers/index.php               enlaces Asignar e Historial
tests/e2e/recorrido_casilleros.sh     recorrido por HTTP con 29 comprobaciones
README.md                             sección del módulo: qué hace, levantar, probar, desplegar
docs/GUION_VIDEO.md                   guion de 5 minutos
plan.md                               estado de las specs
```
