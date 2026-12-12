# Tareas: Asignación de casilleros a miembros (spec 002)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md)

## Fase 1: Pruebas primero (deben fallar)

- [x] T001 [P] [US2] `tests/LockerAssignmentRulesTest.php`: casillero, miembro, fechas, notas, liberación y vencimiento.
- [x] T002 [P] [US1] [US3] `tests/LockerAssignmentModelTest.php`: opciones del formulario, asignar, rechazos de la base, liberar, historial.
- [x] T003 Ejecutar PHPUnit y comprobar que las pruebas nuevas fallan.

## Fase 2: Implementación

- [x] T004 [P] [US2] `models/LockerAssignmentRules.php`.
- [x] T005 [P] [US1] `models/LockerAssignment.php`.
- [x] T006 [US1] [US3] [US4] `controllers/LockerAssignmentController.php`.
- [x] T007 [US1] [US4] Vistas `views/locker_assignments/index.php`, `create.php` e `history.php`.
- [x] T008 Controlador `locker_assignment` en `public/index.php`; enlace y mensajes en `header.php`; resaltado de vencidas en `style.css`.
- [x] T009 Zona horaria `America/Guayaquil` en `docker/php/gimnasio.ini` y en el `Dockerfile`.
- [x] T010 Ejecutar PHPUnit hasta verde.

## Fase 3: Verificación y cierre

- [x] T011 Recorrer [quickstart.md](quickstart.md).
- [x] T012 Chequeos del pipeline en local.
- [x] T013 Actualizar el estado en `plan.md` y abrir el PR.
