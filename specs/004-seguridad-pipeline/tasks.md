# Tareas: Seguridad y pipeline (spec 004)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md)

## Fase 1: Pruebas primero

- [x] T001 [US1] [US2] `tests/FrontControllerTest.php`: acción válida, rutas inválidas, parámetros que no son texto, mensaje 404 fijo, 500 genérico con log en una línea. Rojo: 17 errores (clase inexistente).
- [x] T002 [US2] `tests/DatabaseConnectionTest.php`: error genérico con PDO como causa. Rojo: el `die()` cortó PHPUnit mostrando host y puerto.

## Fase 2: Implementación

- [x] T003 [US1] [US2] `controllers/FrontController.php` y `public/index.php` con `ob_start()` y página de error.
- [x] T004 [US2] `config/database.php`: `RuntimeException` en lugar de `die()`.
- [x] T005 [US3] `docker/php/vhost.conf`, `Dockerfile` y `gimnasio.ini`; nosniff en el nodo cliente.
- [x] T006 `views/errors/request_rejected.php` común a todos los errores.

## Fase 3: Informe y verificación

- [x] T007 [US4] Réplica de los pasos del pipeline sobre `upstream/main` y sobre esta rama.
- [x] T008 [US4] `docs/INFORME_SEGURIDAD.md`.
- [x] T009 Recorrer [quickstart.md](quickstart.md); PHPUnit, PHPCS y PHPStan.
- [x] T010 Estado en `plan.md` y PR.

## Fase 4: Revisión de código

- [x] T011 Revisión independiente del código del módulo: 2 hallazgos medios y 4 bajos, sin críticos ni altos.
- [x] T012 Pruebas en rojo: `LockerConcurrencyTest` (2), textos inválidos, año 0000 y miembro borrado (7 fallas).
- [x] T013 Correcciones: `LocksLockerRow`, `LockerRules::isStorableText`, año mínimo, violación de clave foránea como cambio simultáneo y `header.php` con `is_string`. 124 pruebas en verde.
- [x] T014 Sección 5.1 del informe y recomendación R8.

## Fase 5: Corridas en GitHub

- [x] T015 Leer los logs de las 12 corridas de los PR #7 a #12: PHPStan, TruffleHog y Snyk dan verde sin revisar nada.
- [x] T016 Corregir `phpstan.neon` para PHPStan 2.x y escanear el historial con TruffleHog en local (0 secretos).
- [x] T017 Sección 4.5 y sección 8 del informe con las corridas reales.
