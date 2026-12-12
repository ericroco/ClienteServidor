# Research: Base del trabajo del Grupo 2

Decisiones técnicas de la spec 000, con su razón y las alternativas descartadas.

## R1. Entorno local con Docker Compose

- **Decision:** Docker Compose con las imágenes oficiales `php:8.1-apache` y `postgres:14`.
- **Rationale:** son las mismas versiones que usa el pipeline (`setup-php` 8.1 y el servicio
  `postgres:14`), así que lo que funciona en local funciona en el PR. Los tres integrantes trabajan
  igual en Windows, macOS o Linux sin instalar PHP ni PostgreSQL.
- **Alternatives considered:**
  - XAMPP (`INSTALACION_WINDOWS.md`): versiones distintas a las del pipeline y solo cómodo en
    Windows.
  - Instalación nativa: tres sistemas operativos, tres formas de instalar.

## R2. Apache con la raíz web en `public/`

- **Decision:** `DocumentRoot` en `/var/www/html/public`, con `AllowOverride All` para que se
  aplique `public/.htaccess` y con `mod_rewrite` activo.
- **Rationale:** se comporta igual que la instalación de la guía. `config/`, `models/`,
  `controllers/` y `views/` quedan fuera de la raíz web y no se pueden pedir desde el navegador.
- **Alternatives considered:** servidor embebido `php -S`: no aplica `.htaccess` y atiende una
  petición a la vez.

## R3. Credenciales por variables de entorno

- **Decision:**
  - `Database::connectionSettings()` lee `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` con
    `getenv()`. Si una variable falta o está vacía, usa la constante actual del repositorio.
  - En local, las variables salen de `.env` (no versionado). `docker-compose.yml` exige `DB_USER` y
    `DB_PASS` y, si faltan, se detiene con un mensaje que pide copiar `.env.example`.
- **Rationale:**
  - La 003 necesita apuntar el nodo servidor a su base sin editar código.
  - La instalación original del profesor sigue funcionando porque sin variables se usan los mismos
    valores de antes.
  - El paso de credenciales de `security.yml` busca líneas `password ... = '...'` en `config/`, y
    el código nuevo no tiene ninguna.
- **Alternatives considered:**
  - Un `config/database.local.php` ignorado por git: no sirve para contenedores ni para dos nodos.
  - Una librería tipo dotenv: dependencia nueva sin necesidad (constitución II).

## R4. Base de datos sin puerto publicado

- **Decision:** el servicio `db` no publica el puerto 5432 en la máquina. Solo `app` lo alcanza
  por la red interna de Compose. Para consultas manuales se usa
  `docker compose exec db psql`.
- **Rationale:** FR-003. Además es lo que pide `DESPLIEGUE_DOS_NODOS.md` (PostgreSQL solo
  accesible desde el servidor) y un punto más para el informe de seguridad.
- **Alternatives considered:** publicar 5432: expone la base a la red local sin necesidad.

## R5. Estado del casillero derivado, no guardado

- **Decision:**
  - `lockers` guarda solo `under_maintenance` (booleano).
  - El estado visible se calcula: «en mantenimiento» si la marca está activa; si no, «ocupado» si
    tiene una asignación activa (`released_on IS NULL`); si no, «disponible».
- **Rationale:**
  - Hay una sola fuente de verdad, así que 001 y 002 no pueden dejar el estado desincronizado.
  - Al eliminar un miembro, el `ON DELETE CASCADE` borra su asignación y el casillero queda
    disponible solo, sin código extra en el módulo de Miembros.
- **Alternatives considered:** columna `status` con tres valores: obliga a que 002 la actualice en
  cada asignación y liberación, y queda mal al borrar un miembro.

## R6. Vista `locker_overview`

- **Decision:** una vista que une casillero, asignación activa y miembro, y entrega la columna
  `state` (`available`, `occupied`, `maintenance`).
- **Rationale:** 001 y 002 se hacen en paralelo y los dos muestran el estado. Con la vista, la
  regla vive en un solo lugar y ninguno depende del modelo PHP del otro.
- **Alternatives considered:** un `JOIN` en cada modelo: lógica duplicada con dos responsables.

## R7. Integridad en la base de datos

- **Decision:**
  - Índices únicos parciales: una asignación activa por casillero y una por miembro.
  - `ON DELETE RESTRICT` desde la asignación hacia el casillero y `ON DELETE CASCADE` hacia el
    miembro, igual que `payments`.
  - `CHECK` de fechas.
- **Rationale:** la validación de la aplicación (001 y 002) da los mensajes al usuario, y la base
  es la última línea, también ante dos pestañas abiertas a la vez. La integridad es parte del
  relato de seguridad.
- **Alternatives considered:** validar solo en PHP: dos peticiones simultáneas pueden saltarse la
  regla.

## R8. Pruebas con PHPUnit

- **Decision:**
  - PHPUnit 9 (ya en `require-dev`) con `phpunit.xml.dist`, porque `phpunit.xml` está en
    `.gitignore` y el job «Unit Tests» acepta cualquiera de los dos nombres.
  - Composer viene dentro de la imagen `app` para instalar y ejecutar las herramientas de
    desarrollo en el contenedor.
- **Rationale:** hasta ahora el pipeline saltaba las pruebas («No se encontró configuración de
  PHPUnit»). Con este archivo las ejecuta en cada PR.
- **Alternatives considered:** Pest u otro framework: dependencia nueva sin necesidad.

## R9. Versiones sin soporte de seguridad

- **Decision:** se mantienen PHP 8.1 y PostgreSQL 14 para igualar el pipeline.
- **Rationale:** cambiar de versión es cambiar el pipeline del profesor y queda fuera del alcance de
  la 000.
- **Riesgo documentado para la 004:** PHP 8.1 dejó de recibir parches de seguridad el 2025-12-31 y
  PostgreSQL 14 llegó al final de su soporte en noviembre de 2026. Es un hallazgo para el informe
  de seguridad del video.
