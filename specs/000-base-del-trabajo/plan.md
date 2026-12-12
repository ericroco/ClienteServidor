# Implementation Plan: Base del trabajo del Grupo 2

**Branch**: `feat/000-base-del-trabajo` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/000-base-del-trabajo/spec.md`

## Summary

Dejar el repositorio listo para que Daniel (002) y Ricardo (003) arranquen hoy mismo:

- Spec Kit 1.4.8 con la constitución, el roadmap del grupo (`plan.md` en la raíz) y la plantilla de
  PR.
- Un entorno local con Docker Compose: servicio `app` (PHP 8.1 con Apache, raíz web en `public/`)
  y servicio `db` (PostgreSQL 14) en una red interna, sin publicar el puerto de la base.
- `Database` lee la conexión de variables de entorno y, si faltan, usa los valores actuales del
  repositorio.
- Modelo de datos del módulo en `database/schema.sql`: tablas `lockers` y `locker_assignments`,
  índices parciales para «una asignación activa por casillero y por miembro», y la vista
  `locker_overview`, que calcula el estado visible en un solo lugar.
- PHPUnit configurado con `phpunit.xml.dist` y la primera prueba (configuración por entorno).

## Technical Context

**Language/Version**: PHP 8.1 y SQL de PostgreSQL 14, las versiones del pipeline del profesor.

**Primary Dependencies**: ninguna nueva de producción. En desarrollo, PHPUnit 9, que ya estaba en
`require-dev` de `composer.json`.

**Storage**: PostgreSQL 14.

**Testing**: PHPUnit 9 dentro del contenedor `app` y en el job «Unit Tests» de `ci-cd.yml`.

**Target Platform**: Docker Desktop en Windows, macOS o Linux; GitHub Actions (`ubuntu-latest`).

**Project Type**: aplicación web MVC renderizada en el servidor, sin framework.

**Performance Goals**: no aplica (entorno de desarrollo). Arranque completo en menos de 10 minutos,
contando la descarga de imágenes.

**Constraints**:
- Mismas versiones que el pipeline.
- `database/schema.sql` idempotente, porque el job «Database Schema Validation» lo ejecuta entero.
- Sin credenciales en el código. El paso «Verificar configuración de seguridad» de `security.yml`
  falla (sin `continue-on-error`) si encuentra en `config/` una línea con `password ... = '...'`.
- Sin comentarios en el código nuevo. Las explicaciones van en estos documentos.

**Scale/Scope**: 3 integrantes; 6 casilleros y 1 asignación de ejemplo.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Cómo lo cumple la 000 | Estado |
|---|---|---|
| I. Cliente-Servidor | No cambia el flujo navegador → `public/index.php` → controlador → modelo → BD. La configuración por entorno permite el despliegue en dos nodos de la 003 sin tocar código. | ✅ |
| II. MVC sin framework | No hay dependencias de producción nuevas. De los módulos existentes solo cambia `config/database.php` (conexión). El esquema se amplía al final de `schema.sql`. | ✅ |
| III. Seguridad | Credenciales fuera del código (`.env` no versionado), base de datos sin puerto publicado, consultas de ejemplo con parámetros en `data-model.md`. | ✅ |
| IV. Pruebas primero | La prueba de `Database::connectionSettings()` se escribe y falla antes de cambiar `config/database.php`. | ✅ |
| V. Pipeline | La 000 llega a `main` por PR y pasa `ci-cd.yml` y `security.yml`. Desde este PR, el job de pruebas ejecuta PHPUnit en vez de saltarlo. | ✅ |
| VI. Simplicidad | Nombres en inglés en la base, textos en español en los documentos. | ✅ |

Re-check tras el diseño (Phase 1): sin cambios. La vista `locker_overview` se justifica en la tabla
de complejidad.

## Project Structure

### Documentation (this feature)

```text
specs/000-base-del-trabajo/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/requirements.md
└── tasks.md
```

No hay carpeta `contracts/`: la 000 no expone pantallas ni rutas. El contrato con 001 y 002 es el
esquema de la base de datos y la vista `locker_overview`, descritos en `data-model.md`.

### Source Code (repository root)

```text
.specify/                         Spec Kit 1.4.8 y constitución
.claude/skills/speckit-*/         comandos /speckit-* para Claude Code
plan.md                           roadmap del grupo: fichas, reparto, flujo y estado
CLAUDE.md                         contexto del repositorio para agentes
.github/pull_request_template.md  plantilla de PR
docker-compose.yml                servicios app y db
docker/php/Dockerfile             PHP 8.1 + Apache + pdo_pgsql + Composer
docker/php/vhost.conf             raíz web en public/ con .htaccess
.env.example                      variables locales de ejemplo
.gitignore                        añade .env
config/database.php               conexión por variables de entorno
database/schema.sql               lockers, locker_assignments, locker_overview y datos
phpunit.xml.dist                  configuración de PHPUnit
tests/DatabaseSettingsTest.php    primera prueba
README.md                         sección del entorno local
```

**Structure Decision**: se mantiene la estructura MVC del repositorio (`config/`, `models/`,
`controllers/`, `views/`, `public/`). Solo se añaden `docker/`, `tests/`, `specs/` y los archivos de
Spec Kit.

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
|-----------|------------|-------------------------------------|
| Vista SQL `locker_overview` (objeto nuevo en la base) | 001 y 002 muestran el estado del casillero y se desarrollan en paralelo; la regla del estado tiene que vivir en un solo lugar | Que cada modelo escriba su propio `JOIN` duplica la regla en dos specs con dos responsables, y se desincronizan |
