# Tareas: Base del trabajo del Grupo 2 (spec 000)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md),
[data-model.md](data-model.md) · **Pruebas primero** (constitución, principio IV).

## Fase 1: Spec Kit y documentos del grupo (US4)

- [x] T001 Instalar Spec Kit 1.4.8 en la rama `feat/000-base-del-trabajo` con `specify init --here --force --non-interactive --integration claude --script py`.
- [x] T002 Ratificar la constitución 1.0.0 en `.specify/memory/constitution.md`.
- [x] T003 [P] [US4] Escribir el roadmap del grupo en `plan.md`: ciclo por spec, preparación, fichas 000 a 005, reparto, dependencias, olas, flujo de trabajo, pipeline y estado de implementación.
- [x] T004 [P] [US4] Crear `.github/pull_request_template.md`.
- [x] T005 [P] [US4] Crear `CLAUDE.md` con el contexto del repositorio para agentes.

## Fase 2: Entorno local (US1)

- [x] T006 [US1] Crear `docker/php/Dockerfile` (PHP 8.1 + Apache, `pdo_pgsql`, `mod_rewrite`, Composer) y `docker/php/vhost.conf` (raíz web en `public/`, `AllowOverride All`).
- [x] T007 [US1] Crear `docker-compose.yml` (servicios `app` y `db`, base sin puerto publicado, `DB_USER` y `DB_PASS` obligatorios, esquema cargado al crear el volumen), `.env.example` y añadir `.env` a `.gitignore`.

## Fase 3: Pruebas y configuración por entorno (US5, US3)

- [x] T008 [US5] Crear `phpunit.xml.dist` con la suite `tests/`.
- [x] T009 [US3] Escribir `tests/DatabaseSettingsTest.php` (usa las variables presentes; usa los valores del repositorio si faltan o están vacías) y comprobar que falla.
- [x] T010 [US3] Añadir `Database::connectionSettings()` a `config/database.php` y usarla en el constructor hasta pasar T009.

## Fase 4: Modelo de datos (US2)

- [x] T011 [US2] Añadir al final de `database/schema.sql` las tablas `lockers` y `locker_assignments`, los índices parciales, la vista `locker_overview` y los datos de ejemplo, de forma idempotente.
- [x] T012 [US2] Verificar estados, integridad e idempotencia con las secciones 2 y 5 de `quickstart.md`.

## Fase 5: Verificación y cierre

- [x] T013 Verificar Miembros, Clases y Pagos en el navegador (SC-002) y los chequeos locales del pipeline: sintaxis, credenciales en `config/`, prepared statements y salidas sin sanitizar.
- [x] T014 Añadir la sección del entorno local a `README.md`.
- [x] T015 Actualizar el estado de implementación en `plan.md`, marcar estas tareas y preparar el PR.
