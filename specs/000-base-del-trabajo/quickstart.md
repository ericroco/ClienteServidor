# Quickstart: entorno local y verificación de la spec 000

## Requisitos

- Docker Desktop en marcha.
- Git.
- Para trabajar con Spec Kit: Python 3.11 o superior, `uv` y el CLI de Spec Kit 1.4.8 (sección 2 de
  `plan.md`).

## 1. Levantar el entorno

```bash
git clone https://github.com/ericroco/ClienteServidor.git
cd ClienteServidor
cp .env.example .env
docker compose up -d --build
```

Abrir <http://localhost:8080>. Debe mostrar la lista de Miembros con los tres de ejemplo. Probar
también Clases y Pagos desde el menú.

Si el puerto 8080 está ocupado, cambiar `APP_PORT` en `.env` y repetir `docker compose up -d`.

Si falta `.env`, `docker compose up` se detiene y pide copiar `.env.example` (FR-005).

## 2. Comprobar el modelo de datos

El contenedor `db` ya trae el usuario y la base por defecto (`PGUSER` y `PGDATABASE`), así que basta
con `docker compose exec db psql`. Los comandos de abajo funcionan igual en PowerShell y en Git Bash.

```bash
docker compose exec db psql -c "SELECT code, location, state, member_name FROM locker_overview ORDER BY code"
```

Resultado esperado: 6 filas. A-02 `occupied` con Juan Pérez, B-02 `maintenance` y el resto
`available`.

Integridad (cada comando debe fallar con un error de la base):

```bash
docker compose exec db psql -c "INSERT INTO locker_assignments (locker_id, member_id) SELECT l.id, m.id FROM lockers l JOIN members m ON m.email = 'maria.garcia@email.com' WHERE l.code = 'A-02'"
docker compose exec db psql -c "INSERT INTO locker_assignments (locker_id, member_id) SELECT l.id, m.id FROM lockers l JOIN members m ON m.email = 'juan.perez@email.com' WHERE l.code = 'A-01'"
docker compose exec db psql -c "DELETE FROM lockers WHERE code = 'A-02'"
docker compose exec db psql -c "INSERT INTO locker_assignments (locker_id, member_id, assigned_on, expires_on) SELECT l.id, m.id, DATE '2026-12-10', DATE '2026-12-01' FROM lockers l JOIN members m ON m.email = 'maria.garcia@email.com' WHERE l.code = 'A-01'"
```

1. El casillero A-02 ya está ocupado: viola `locker_assignments_one_active_per_locker`.
2. Juan Pérez ya tiene casillero: viola `locker_assignments_one_active_per_member`.
3. A-02 tiene asignaciones: viola la clave foránea (`ON DELETE RESTRICT`).
4. El vencimiento es anterior a la asignación: viola `locker_assignments_expiry_after_start`.

Al eliminar un miembro, su casillero queda libre (dentro de una transacción que se deshace):

```bash
docker compose exec db psql -c "BEGIN" -c "DELETE FROM members WHERE email = 'juan.perez@email.com'" -c "SELECT code, state FROM locker_overview WHERE code = 'A-02'" -c "ROLLBACK"
```

Resultado esperado: `A-02 | available`. Después del `ROLLBACK`, Juan Pérez y su asignación siguen
ahí.

## 3. Ejecutar las pruebas

```bash
docker compose exec app composer install
docker compose exec app vendor/bin/phpunit
```

Resultado esperado: `OK`, con las pruebas de `tests/DatabaseSettingsTest.php`.

## 4. Recrear la base cuando cambie `schema.sql`

El esquema solo se carga cuando se crea el volumen de la base. Si una spec cambia
`database/schema.sql`:

```bash
docker compose down -v
docker compose up -d
```

`-v` borra los datos locales y vuelve a cargar el esquema y los datos de ejemplo.

## 5. Comprobar que el esquema es idempotente (como en el pipeline)

```bash
docker compose exec db psql -v ON_ERROR_STOP=1 -q -f /docker-entrypoint-initdb.d/01-schema.sql
```

En Git Bash sobre Windows, poner `MSYS_NO_PATHCONV=1` delante del comando para que no convierta la
ruta del contenedor en una ruta de Windows. Los avisos `already exists, skipping` son normales.

Las tablas del módulo no duplican filas. Las clases de ejemplo del profesor sí se duplican, porque
su `INSERT` usa `ON CONFLICT DO NOTHING` sin clave única. Queda como hallazgo para la 004.

Debe terminar sin errores y sin duplicar filas (sigue habiendo 6 casilleros y 1 asignación).
