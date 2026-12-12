# Tareas: CRUD de casilleros (spec 001)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md)

## Fase 1: Pruebas primero (deben fallar)

- [x] T001 [P] [US2] `tests/LockerRulesTest.php`: normalización, código, ubicación, tamaño, cuota, notas y reglas de mantenimiento y borrado.
- [x] T002 [P] [US5] `tests/CsrfTokenTest.php`: el token se genera una vez, se valida con `hash_equals` y rechaza vacíos, arreglos y tokens ajenos.
- [x] T003 [P] [US5] `tests/RequestGuardTest.php`: 405 para GET, 403 para token inválido, `positiveId`.
- [x] T004 [US1] `tests/DatabaseTestCase.php` y `tests/LockerModelTest.php`: listado con estado, crear, editar, código repetido, mantenimiento condicionado y borrado condicionado.
- [x] T005 Ejecutar PHPUnit y comprobar que las pruebas nuevas fallan porque las clases no existen.

## Fase 2: Implementación

- [x] T006 [P] [US2] `models/LockerRules.php`.
- [x] T007 [P] [US5] `controllers/CsrfToken.php` y `controllers/RequestGuard.php`.
- [x] T008 [US1] `models/Locker.php`.
- [x] T009 [US1] [US2] [US3] [US4] `controllers/LockerController.php`.
- [x] T010 [US1] [US2] Vistas `views/lockers/index.php`, `create.php`, `edit.php` y `form_fields.php`; `views/errors/request_rejected.php`.
- [x] T011 [US1] Controlador `locker` en `public/index.php`, enlace y mensajes en `views/layouts/header.php`, estilos en `style.css`.
- [x] T012 Ejecutar PHPUnit hasta verde.

## Fase 3: Verificación y cierre

- [x] T013 Recorrer [quickstart.md](quickstart.md) en el navegador y con `curl`.
- [x] T014 Chequeos del pipeline en local: `php -l`, PHPCS, PHPStan, búsquedas de seguridad.
- [x] T015 Actualizar el estado en `plan.md` y abrir el PR.
