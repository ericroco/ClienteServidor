# Tareas: Despliegue en dos nodos (spec 003)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md)

## Fase 1: Despliegue

- [x] T001 [US1] `docker-compose.dos-nodos.yml` con `cliente`, `servidor` y `db`, redes `gimnasio-red-nodos` y `gimnasio-red-datos` (interna) e IPs fijas.
- [x] T002 [US1] `docker/cliente/default.conf.template`: estáticos locales, proxy al servidor y cabecera `X-Nodo-Cliente`.
- [x] T003 [US2] Pie del layout con las IPs cuando `SHOW_NODE_INFO=true`; variable en `docker-compose.yml` y `.env.example`.
- [x] T004 [P] `.gitattributes` con LF para `*.sh`, `*.template` y `docker/**`.

## Fase 2: Guía y verificación

- [x] T005 [US2] [US3] `docs/DOS_NODOS.md` con arquitectura, opción A, opción B y las cinco evidencias.
- [x] T006 Recorrer [quickstart.md](quickstart.md) en PowerShell y en Git Bash.
- [x] T007 Chequeos del pipeline en local y PHPUnit sin cambios.
- [x] T008 Actualizar el estado en `plan.md` y abrir el PR.
