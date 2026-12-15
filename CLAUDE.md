# CLAUDE.md

Contexto del repositorio para agentes.

## Qué es

Fork individual de Erick Rodas del sistema de gimnasio del profesor: PHP 8.1 sin framework,
patrón MVC y PostgreSQL 14, con estilo Cliente-Servidor. Agrega el módulo de casilleros con specs de
Spec Kit, una por Pull Request, y cada PR pasa por el pipeline DevSecOps (`.github/workflows/`).

## Antes de tocar nada

- Constitución (manda sobre todo): `.specify/memory/constitution.md`.
- Roadmap, fichas, flujo de trabajo y estado: `plan.md`.
- Modelo de datos del módulo: `specs/000-base-del-trabajo/data-model.md`.
- Patrón para un módulo nuevo: `GUIA_ESTUDIANTE.md`.

## Comandos

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app vendor/bin/phpunit
docker compose exec app vendor/bin/phpcs --standard=PSR12 config/ models/ controllers/
docker compose exec app vendor/bin/phpstan analyse --level=5 --memory-limit=1G config/ models/ controllers/
docker compose exec db psql
docker compose down -v
```

En Git Bash sobre Windows, las rutas del contenedor pasadas como argumento necesitan
`MSYS_NO_PATHCONV=1` delante del comando.

## Reglas que más se olvidan

- Un módulo nuevo lleva tabla en `database/schema.sql`, modelo en `models/`, controlador en
  `controllers/`, vistas en `views/<modulo>/`, entrada en el mapa `$controllers` de
  `public/index.php` y enlace en `views/layouts/header.php`.
- Sentencias preparadas con parámetros, `htmlspecialchars` en toda salida, validación en el
  servidor y solo POST para lo que modifica datos.
- Un modelo que usa `Database` hace `require_once __DIR__ . '/../config/database.php'`: el autoload
  del router busca `config/Database.php` (con mayúscula) y en Linux no lo encuentra; en el volumen
  de Docker sobre Windows lo encuentra y carga la clase dos veces.
- Los ADR del estilo están en `docs/adr/` y los audita el job bloqueante «ADR Audit»
  (`vendor/bin/phpunit --testsuite Arquitectura` y `scripts/auditar-adr.sh` sobre los dos nodos).
- Una acción de lectura se llama `index`, `create`, `edit`, `show` o `history`; cualquier otra acción
  pública modifica datos y su primera línea es `RequestGuard::requirePostWithValidToken(...)`.
- Las rutas pasan por `controllers/FrontController.php`: una acción es un método público de instancia
  con nombre `^[a-z][A-Za-z]*$`. PHP no muestra errores (`display_errors=Off`): se leen con
  `docker compose logs app`.
- Sin credenciales en el código: la conexión sale de `Database::connectionSettings()`, que lee
  variables de entorno.
- `database/schema.sql` es idempotente. Después de cambiarlo: `docker compose down -v` y
  `docker compose up -d`.
- El estado del casillero no se guarda: se lee de la vista `locker_overview`.
- Miembros, Clases y Pagos no se modifican salvo que la spec lo pida.
- Spec Kit 1.4.8 no crea ramas: crear `feat/NNN-nombre` a mano e indicar
  `SPECIFY_FEATURE_DIRECTORY=specs/NNN-nombre` en `/speckit-specify`.
