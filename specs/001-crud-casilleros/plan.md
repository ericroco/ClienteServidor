# Implementation Plan: CRUD de casilleros

**Branch**: `feat/001-crud-casilleros` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/001-crud-casilleros/spec.md`

## Summary

Pantallas para listar, crear, editar, poner en mantenimiento y eliminar casilleros, con el mismo
patrón MVC de Miembros. Las reglas de validación viven en una clase sin base de datos
(`LockerRules`) para probarlas con PHPUnit sin contenedor. El acceso a datos (`Locker`) recibe la
conexión PDO por constructor para que las pruebas de integración trabajen dentro de una
transacción. Las acciones que modifican datos pasan por `RequestGuard` (solo POST) y `CsrfToken`
(token de la sesión), que la 002 reutiliza.

## Technical Context

**Language/Version**: PHP 8.1 (sin framework)

**Primary Dependencies**: PDO con `pdo_pgsql`; PHPUnit 9 solo en desarrollo

**Storage**: PostgreSQL 14, tablas `lockers` y `locker_assignments` y vista `locker_overview`
(spec 000)

**Testing**: PHPUnit. Pruebas unitarias de reglas, token y guarda (corren también en el pipeline,
que no tiene base de datos). Pruebas de integración del modelo contra la base local, dentro de una
transacción que se revierte; se saltan si no hay base.

**Target Platform**: Apache con PHP 8.1 (contenedor `app`)

**Project Type**: aplicación web MVC del lado del servidor

**Performance Goals**: listado de decenas de casilleros en una sola consulta a la vista

**Constraints**: sin comentarios en el código; PSR-12 en clases nuevas; PHPStan nivel 5 sin
errores; toda salida de las vistas con `htmlspecialchars` en la misma línea del `echo` (así lo
revisa el pipeline)

**Scale/Scope**: 1 tabla, 7 acciones, 4 vistas

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Cómo lo cumple la 001 | Estado |
|---|---|---|
| I. Cliente-Servidor | El navegador pide `index.php?controller=locker&action=...`; el servidor valida, consulta la base y responde HTML. El estado no viaja desde el cliente: se relee de `locker_overview`. | ✅ |
| II. MVC sin framework | Modelo `Locker`, reglas `LockerRules`, controlador `LockerController` y vistas en `views/lockers/`, cargados por el router y el `require_once` del repositorio. | ✅ |
| III. Seguridad | Sentencias preparadas, `htmlspecialchars` en toda salida, validación en el servidor, POST + token CSRF en cada acción que modifica datos, `id` validado como entero positivo, errores de la base traducidos a mensajes. | ✅ |
| IV. Pruebas primero | `LockerRulesTest`, `CsrfTokenTest`, `RequestGuardTest` y `LockerModelTest` se escriben y fallan antes de crear las clases. | ✅ |
| V. Pipeline | El PR de la 001 pasa `ci-cd.yml` y `security.yml`. | ✅ |
| VI. Simplicidad | Sin capas nuevas: dos clases de apoyo pequeñas en `controllers/` y una de reglas en `models/`. | ✅ |

Re-check tras el diseño: sin cambios.

## Project Structure

### Documentation (this feature)

```text
specs/001-crud-casilleros/
├── spec.md
├── plan.md
├── quickstart.md
├── tasks.md
└── checklists/requirements.md
```

### Source Code (repository root)

```text
controllers/CsrfToken.php          token CSRF guardado en la sesión
controllers/RequestGuard.php       solo POST con token válido; id como entero positivo
controllers/LockerController.php   acciones index, create, store, edit, update, maintenance, delete
models/LockerRules.php             normalización, validación y reglas de mantenimiento y borrado
models/Locker.php                  acceso a datos con sentencias preparadas
views/lockers/                     index, create, edit y los campos compartidos del formulario
views/errors/request_rejected.php  página de 403 y 405
views/layouts/header.php           enlace «Casilleros» y mensajes nuevos
public/index.php                   controlador `locker` en el mapa
public/assets/css/style.css        badges de estado y formularios en línea
tests/                             pruebas unitarias y de integración
```

**Structure Decision**: se sigue la estructura del repositorio. Las clases nuevas no usan espacio
de nombres para que el autoload de `public/index.php` las encuentre igual que a las del profesor.

## Complexity Tracking

| Decisión | Por qué | Alternativa más simple descartada |
|---|---|---|
| Actualización y borrado condicionados (`NOT EXISTS`) | evita poner en mantenimiento o borrar un casillero que se asignó entre la comprobación y la escritura | comprobar y escribir en dos pasos: deja una carrera |
| Conexión PDO inyectable en `Locker` | las pruebas de integración usan una transacción que se revierte | usar el singleton: las pruebas dejarían datos en la base |
