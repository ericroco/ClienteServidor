# Constitución del Sistema de Gestión de Gimnasio

Principios no negociables que cumplen todas las specs del taller (trabajo individual de Erick
Rodas): casilleros, servicios, rutinas de ejercicios, dieta semanal, accesos y productos, sus planes
y su código. Fuente: la consigna del profesor (módulos sin romper el estilo Cliente-Servidor, cada
incremento por el pipeline DevSecOps y una auditoría que valide los ADR del estilo),
`GUIA_ESTUDIANTE.md`, `DESPLIEGUE_DOS_NODOS.md`, `DEVSECOPS.md`, la guía de ADR de la asignatura,
los ADR de `docs/adr/` y el roadmap de `plan.md`.

## Core Principles

### I. Estilo Cliente-Servidor (NO NEGOCIABLE)

- El **cliente** es el navegador: pide páginas, envía formularios por HTTP y muestra el HTML que
  recibe. No contiene reglas de negocio ni accede a la base de datos.
- El **servidor** es la aplicación PHP con PostgreSQL. Toda petición entra por `public/index.php`,
  que la delega al controlador. La validación, las reglas de negocio y el acceso a datos ocurren
  solo en el servidor.
- La aplicación se despliega en dos nodos con IP propia (cliente y servidor), como describe
  `DESPLIEGUE_DOS_NODOS.md`, sin cambiar el código: lo que cambia entre entornos se configura con
  variables de entorno.

Razón: es el estilo arquitectónico que se evalúa y la consigna pide no romperlo.

### II. MVC del repositorio, sin framework

- Cada módulo sigue los pasos de `GUIA_ESTUDIANTE.md`: tabla en `database/schema.sql`, modelo en
  `models/`, controlador en `controllers/`, vistas en `views/<modulo>/`, registro en el mapa de
  controladores de `public/index.php` y enlace en `views/layouts/header.php`.
- Los modelos acceden a los datos con la conexión única `Database`; los controladores reciben la
  petición, validan y coordinan; las vistas solo presentan.
- No se añaden frameworks, dependencias de producción ni capas nuevas sin justificarlas en el plan
  de la spec.
- Los módulos existentes (Miembros, Clases, Pagos) solo se tocan donde la spec lo pide.

Razón: el módulo nuevo tiene que verse como parte de la misma aplicación y ser fácil de explicar.

### III. Seguridad desde el diseño (NO NEGOCIABLE)

- Toda consulta con datos variables usa sentencias preparadas con parámetros. Nunca se concatena
  entrada del usuario en SQL.
- Toda salida de datos en las vistas pasa por `htmlspecialchars`.
- Toda entrada se valida en el servidor antes de usarla, y los errores se muestran por campo.
- Las acciones que modifican datos (crear, editar, eliminar, asignar, liberar) se hacen solo por
  POST.
- No hay credenciales ni secretos en el código: la conexión a la base de datos se configura con
  variables de entorno y los archivos `.env` no se versionan.
- No se usan `eval`, `exec`, `system`, `shell_exec` ni `passthru`.
- El código nuevo no muestra al usuario detalles internos (SQL, rutas o trazas).

Razón: es lo que revisa el pipeline DevSecOps y lo que se explica en el video.

### IV. Pruebas primero en la lógica del servidor

- Las validaciones y las reglas de negocio del código nuevo se prueban con PHPUnit antes de
  implementarlas, y esas pruebas fallan antes de que exista el código.
- Las reglas de negocio se escriben, cuando se puede, en métodos que no dependen de la base de
  datos, para probarlas sin ella.
- Las pruebas corren en el contenedor de la aplicación y en el job «Unit Tests» del pipeline.
- Cada criterio de aceptación de una spec se comprueba con una prueba o con un paso de su
  `quickstart.md`.

Razón: las reglas del módulo (por ejemplo, no asignar un casillero ocupado) son lo que más se
rompe y lo que se demuestra en el video.

### V. Cada incremento pasa por el pipeline

- Cada spec llega a `main` en un solo Pull Request, que dispara `ci-cd.yml` y `security.yml`.
- Un PR no se fusiona si un check falla por su cambio.
- Las advertencias de los pasos que no bloquean (`continue-on-error`) se revisan y se anotan en el
  PR como riesgo real o falso positivo, porque son la materia del informe de seguridad.
- Los checks del pipeline no se debilitan para que un cambio pase. Un cambio al pipeline se
  justifica en su PR; si solo agrega un check que refuerza (como el job «ADR Audit»), puede ir en el
  PR de la spec que lo necesita.

Razón: la consigna exige que cada incremento pase por el pipeline y que se expliquen sus
resultados.

### VI. Simplicidad y consistencia

- La interfaz está en español y usa los estilos de `public/assets/css/style.css` y los mensajes de
  éxito y error del layout.
- Tablas, columnas y clases se nombran en inglés, como en el código existente (`members`,
  `Member`). Los textos visibles van en español.
- Specs pequeñas: cada una entrega algo que se puede demostrar con los datos de ejemplo.

Razón: menos piezas que explicar en cinco minutos de video.

### VII. Decisiones registradas en ADR y verificadas (NO NEGOCIABLE)

- Las decisiones del estilo Cliente-Servidor están en `docs/adr/`, en formato MADR 4.0.0, con su
  decision log y sus Y-statements. Un ADR aceptado no se edita: se reemplaza con otro.
- Cada ADR tiene una «Confirmación» automatizada: fitness functions en `tests/Architecture/` y la
  auditoría en vivo `scripts/auditar-adr.sh` sobre los dos nodos. Ambas corren en el job bloqueante
  «ADR Audit» del pipeline.
- Las acciones de lectura de un controlador se llaman `index`, `create`, `edit`, `show` o `history`;
  cualquier otra acción pública modifica datos y empieza con
  `RequestGuard::requirePostWithValidToken()` (ADR-0004).
- Un PR que hace fallar la auditoría no se fusiona; si una decisión debe cambiar, primero se escribe
  el ADR que la reemplaza.

Razón: la consigna pide un proceso de auditoría que valide estrictamente los ADR del estilo.

## Restricciones técnicas

- **Stack:** PHP 8.1 con Apache, PostgreSQL 14, PHPUnit 9, PHP_CodeSniffer con PSR-12 y PHPStan
  nivel 5. Son las versiones y herramientas del pipeline del profesor.
- **Entorno local:** Docker Compose (spec 000), para trabajar igual en cualquier máquina sin
  instalar PHP ni PostgreSQL.
- **Calidad del código nuevo:** cumple PSR-12 (`.phpcs.xml`) y pasa PHPStan nivel 5
  (`phpstan.neon`).
- **Base de datos:** los cambios de esquema van en `database/schema.sql` y son idempotentes
  (`IF NOT EXISTS`, `ON CONFLICT DO NOTHING`), porque el job de base de datos del pipeline lo
  ejecuta completo.

## Flujo de desarrollo

- Cada spec recorre el ciclo de Spec Kit de la sección 1 de `plan.md`.
- Una rama `feat/NNN-descripcion` por spec, commits en español, un PR por spec con la plantilla
  `.github/pull_request_template.md`, autorrevisión con esa plantilla y a `main` solo por PR
  (sección 6 de `plan.md`).
- Cada PR actualiza el estado de implementación de `plan.md`.

## Governance

- Esta constitución manda sobre `plan.md`, las specs y sus planes. Si hay conflicto, gana la
  constitución.
- Se enmienda solo con un PR de documentación, con versión
  semántica: MAYOR si se quita o redefine un principio, MENOR si se añade uno o se amplía una
  sección, PARCHE si solo se aclara la redacción.
- La autorrevisión de cada PR comprueba que el cambio cumple los principios I a VI.
- Historial: 1.0.0 (2026-12-12) trabajo en grupo con revisión cruzada; 1.1.0 (2026-12-12) el
  trabajo pasa a ser individual y la revisión cruzada se reemplaza por la autorrevisión con la
  plantilla de PR; 1.2.0 (2026-12-14) el alcance pasa a todos los módulos del taller, se añade el
  principio VII (ADR verificados) y el pipeline puede reforzarse en el PR de la spec que lo necesita.

**Version**: 1.2.0 | **Ratified**: 2026-12-12 | **Last Amended**: 2026-12-14
