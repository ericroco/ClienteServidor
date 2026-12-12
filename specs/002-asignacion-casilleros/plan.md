# Implementation Plan: Asignación de casilleros a miembros

**Branch**: `feat/002-asignacion-casilleros` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/002-asignacion-casilleros/spec.md`

## Summary

Pantallas para asignar, liberar, listar asignaciones activas y ver el historial de un casillero.
Las reglas viven en `LockerAssignmentRules` (sin base de datos, probadas con PHPUnit). El modelo
`LockerAssignment` escribe con sentencias condicionadas: la inserción solo ocurre si el casillero no
está en mantenimiento y los índices únicos parciales de la 000 impiden una segunda asignación
activa; ambos casos se traducen en mensajes. El controlador reutiliza `Locker` (001) para leer el
estado del casillero, `Member` (profesor) para leer el miembro, y `CsrfToken` y `RequestGuard`
(001) para proteger los formularios.

## Technical Context

**Language/Version**: PHP 8.1 (sin framework)

**Primary Dependencies**: PDO con `pdo_pgsql`; PHPUnit 9 solo en desarrollo

**Storage**: PostgreSQL 14, `locker_assignments`, `lockers`, `members` y `locker_overview`

**Testing**: unitarias de reglas (fecha de hoy inyectada) y de integración del modelo dentro de
una transacción

**Target Platform**: Apache con PHP 8.1; zona horaria `America/Guayaquil` en
`docker/php/gimnasio.ini`

**Project Type**: aplicación web MVC del lado del servidor

**Constraints**: sin comentarios en el código; PSR-12; PHPStan nivel 5; salidas escapadas en la
misma línea del `echo`

**Scale/Scope**: 1 tabla, 5 acciones, 3 vistas

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Cómo lo cumple la 002 | Estado |
|---|---|---|
| I. Cliente-Servidor | El cliente solo envía ids y fechas; el servidor vuelve a leer casillero y miembro y decide. | ✅ |
| II. MVC sin framework | Modelo, reglas, controlador y vistas en las carpetas del repositorio; reutiliza `Member` sin modificarlo. | ✅ |
| III. Seguridad | POST + CSRF, ids validados, sentencias preparadas con tipos explícitos, salidas escapadas, errores de la base traducidos. | ✅ |
| IV. Pruebas primero | `LockerAssignmentRulesTest` y `LockerAssignmentModelTest` fallan antes de crear las clases. | ✅ |
| V. Pipeline | El PR de la 002 pasa `ci-cd.yml` y `security.yml`. | ✅ |
| VI. Simplicidad | La fecha de hoy se pasa como parámetro en lugar de leer el reloj dentro de las reglas. | ✅ |

## Project Structure

### Documentation (this feature)

```text
specs/002-asignacion-casilleros/
├── spec.md
├── plan.md
├── quickstart.md
├── tasks.md
└── checklists/requirements.md
```

### Source Code (repository root)

```text
models/LockerAssignmentRules.php             validación, regla de liberación y vencimiento
models/LockerAssignment.php                  acceso a datos de asignaciones
controllers/LockerAssignmentController.php   index, create, store, release, history
views/locker_assignments/                    index, create, history
views/layouts/header.php                     enlace «Asignaciones» y mensajes
public/index.php                             controlador `locker_assignment`
docker/php/gimnasio.ini                      zona horaria de PHP
tests/                                       pruebas unitarias y de integración
```

## Complexity Tracking

| Decisión | Por qué | Alternativa más simple descartada |
|---|---|---|
| `INSERT ... SELECT ... WHERE` con conversiones explícitas | la asignación no entra si el casillero pasó a mantenimiento entre la validación y la escritura | validar y escribir en dos pasos: deja una carrera |
| Fecha de liberación enviada por PHP | «hoy» es el mismo para la validación y para la base, sin depender de la zona horaria de PostgreSQL | `CURRENT_DATE` de la base: en UTC cambia de día a las 19:00 de Ecuador |
