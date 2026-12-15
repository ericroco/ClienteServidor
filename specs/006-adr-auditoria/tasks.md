# Tasks: ADR del estilo Cliente-Servidor y su auditoría

- [x] T001 Leer la batería CS (página 34 de la guía de ADR) y elegir las decisiones del gimnasio
- [x] T002 [P] Escribir ADR-0001 a ADR-0006 y el decision log `docs/adr/README.md`
- [x] T003 Escribir `tests/Architecture/` (una prueba por ADR) y comprobar que falla en el código base
- [x] T004 [P] Miembros: POST + CSRF en `store`, `update` y `delete`; 422; vistas escapadas
- [x] T005 [P] Clases: igual que T004
- [x] T006 [P] Pagos: POST + CSRF en `store`; 422; vistas escapadas
- [x] T007 [P] Modelos base: `query()` → `prepare()` + `execute()`
- [x] T008 `scripts/rutas.php` y `scripts/auditar-adr.sh` contra `docker-compose.dos-nodos.yml`
- [x] T009 Job bloqueante `adr-audit` en `ci-cd.yml`
- [x] T010 Constitución 1.2.0, `plan.md`, `CLAUDE.md` y `docs/AUDITORIA_ADR.md`
- [x] T011 Suite completa, PHPStan y auditoría en vivo en verde
