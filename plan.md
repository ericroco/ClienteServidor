# Roadmap de especificaciones (SDD + Spec Kit) · Módulo de casilleros

Hoja de ruta del trabajo individual de Erick Rodas (`ericroco`) para agregar el **módulo
«gestionar casilleros»** (módulo del Grupo 2 en la consigna) al sistema de gimnasio sin romper el
estilo Cliente-Servidor. Cada incremento es una spec de Spec Kit que termina en un Pull Request y
pasa por el pipeline DevSecOps del repositorio.

**Entregables de la consigna:**
1. Este repositorio con el módulo funcionando.
2. Un video de 5 minutos con los dos nodos (cliente y servidor, cada uno con su IP).
3. En el mismo video, los resultados de seguridad del pipeline.

**Alcance (2026-12-12):** CRUD de casilleros más asignación de casilleros a miembros, con reglas de
negocio. El proyecto es individual: todas las specs son de Erick.

**Alcance ampliado (2026-12-14):** para completar el taller se agregan los módulos Servicios,
Rutinas de ejercicios, Dieta semanal, Accesos y Productos (specs 007 a 011), y la spec 006 registra
los ADR del estilo Cliente-Servidor (`docs/adr/`) con un proceso de auditoría automática que corre en
cada PR (job «ADR Audit»).

Los principios que manda todo están en la constitución:
[`.specify/memory/constitution.md`](.specify/memory/constitution.md).

---

## 1. Ciclo de trabajo por especificación

| # | Comando | Resultado | Regla |
|---|---|---|---|
| 1 | `/speckit-specify` | `specs/NNN-nombre/spec.md` en la rama `feat/NNN-nombre` | Solo el **qué** y el **por qué**: historias, criterios, casos borde. |
| 2 | `/speckit-clarify` | Dudas resueltas dentro de `spec.md` | Opcional. No puede quedar ninguna marca `[NEEDS CLARIFICATION]`. |
| 3 | `/speckit-plan` | `plan.md` y, si hacen falta, `research.md`, `data-model.md`, `quickstart.md` | Aquí entra el **cómo**. Debe pasar el «Constitution Check». |
| 4 | `/speckit-checklist` | Checklist de calidad del requisito | Opcional. |
| 5 | `/speckit-tasks` | `tasks.md` con tareas ordenadas; las paralelas llevan `[P]` | Las pruebas van antes de la implementación. |
| 6 | `/speckit-analyze` | Informe de consistencia entre spec, plan y tareas | Opcional. No se implementa con inconsistencias críticas. |
| 7 | `/speckit-implement` | Código, pruebas y PR | El PR pasa el pipeline y anota sus advertencias. |

**Definición de terminado (DoD) de cada spec:**
- los criterios de aceptación están cubiertos por pruebas PHPUnit o por pasos de su
  `quickstart.md`;
- las pruebas pasan en el contenedor;
- el pipeline no tiene checks fallidos por el cambio y sus advertencias quedan anotadas en el PR;
- la autorrevisión de la plantilla de PR está completa;
- la sección 8 de este plan está al día.

---

## 2. Preparación

**Entorno local** (detalle en [`specs/000-base-del-trabajo/quickstart.md`](specs/000-base-del-trabajo/quickstart.md)):

```bash
git clone https://github.com/ericroco/ClienteServidor.git
cd ClienteServidor
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app vendor/bin/phpunit
```

La aplicación queda en <http://localhost:8080>. La base de datos no se publica fuera de Docker.
Para consultarla: `docker compose exec db psql`.

**Spec Kit 1.4.8** (ya inicializado en el repositorio; no hay que volver a ejecutar `specify init`):

```bash
python -m pip install --user uv
python -m uv tool install specify-cli --from git+https://github.com/github/spec-kit.git@v1.4.8
specify check
```

Detalles de esta versión:
- **Ramas:** Spec Kit no crea ramas. Se crea `feat/NNN-nombre` a mano antes de `/speckit-specify`.
- **Carpeta de la spec:** hay que indicarla en el mensaje, por ejemplo
  `SPECIFY_FEATURE_DIRECTORY=specs/001-crud-casilleros`.
- **Puntero local:** `.specify/feature.json` guarda la spec activa y no se versiona.

---

## 3. Specs, dependencias y orden

| Spec | Nombre | Tamaño | Depende de |
|---|---|---|---|
| 000 | Base del trabajo | S | — |
| 001 | CRUD de casilleros | M | 000 |
| 002 | Asignación de casilleros a miembros | M | 001 |
| 003 | Despliegue en dos nodos | M | 000 |
| 004 | Seguridad y pipeline | M | 001 y 002 |
| 005 | Integración, demo y video | S | 001 a 004 |
| 006 | ADR del estilo Cliente-Servidor y su auditoría | M | 003 y 004 |
| 007 | Módulo Servicios | S | 006 |
| 008 | Módulo Rutinas de ejercicios | M | 006 |
| 009 | Módulo Dieta semanal | M | 006 |
| 010 | Módulo Accesos | M | 006 |
| 011 | Módulo Productos y cierre del taller | M | 006 |

Tamaños: S = 1 punto (hasta 1 día); M = 2 puntos (2 o 3 días).

**Orden:** 000 → 001 → 002 → 003 → 004 → 005. Al ser una sola persona, cada spec sale de `main`
con la anterior ya fusionada, así que no hay conflictos entre ramas.

---

## 4. Fichas

### 000 · Base del trabajo (S)

- **Objetivo:** dejar el repositorio listo para trabajar por specs.
- **Entra:** Spec Kit y constitución; este roadmap; plantilla de PR; entorno Docker (PHP 8.1 +
  Apache y PostgreSQL 14); conexión a la base por variables de entorno; modelo de datos del
  módulo (`lockers`, `locker_assignments`, vista `locker_overview`, datos de ejemplo); PHPUnit con
  la primera prueba.
- **No entra:** pantallas del módulo.
- **Aceptación:** la de [`specs/000-base-del-trabajo/spec.md`](specs/000-base-del-trabajo/spec.md).

### 001 · CRUD de casilleros (M)

- **Objetivo:** administrar los casilleros desde la aplicación.
- **Entra:**
  - `models/Locker.php`, `models/LockerRules.php`, `controllers/LockerController.php` y
    `views/lockers/`;
  - `controllers/CsrfToken.php` y `controllers/RequestGuard.php`: token CSRF y POST obligatorio
    para todo lo que modifica datos (se reutilizan en la 002);
  - controlador `locker` en `public/index.php` y enlace «Casilleros» en el menú;
  - listado desde `locker_overview` con el estado en español y el ocupante;
  - crear y editar con validación: código único con letras, números y guiones (por ejemplo
    `A-01`), ubicación obligatoria, tamaño válido y cuota entre 0 y 1000;
  - marcar y desmarcar mantenimiento;
  - eliminar.
- **Reglas:**
  - no se marca en mantenimiento un casillero ocupado;
  - solo se elimina un casillero sin asignaciones; si tiene, se avisa con un mensaje claro y no
    con un error de la base.
- **No entra:** asignar y liberar (002).
- **Aceptación:**
  - el listado muestra los 6 casilleros de ejemplo con su estado;
  - un código repetido o una cuota negativa muestran el error en su campo;
  - poner A-02 (ocupado) en mantenimiento muestra un aviso y no cambia nada;
  - eliminar A-02 muestra un aviso y no un error de SQL;
  - crear, editar, eliminar y cambiar mantenimiento van solo por POST y con token CSRF válido;
  - las reglas tienen pruebas PHPUnit escritas antes.

### 002 · Asignación de casilleros a miembros (M)

- **Objetivo:** asignar, liberar y consultar el historial de casilleros.
- **Entra:**
  - `models/LockerAssignment.php`, `models/LockerAssignmentRules.php`,
    `controllers/LockerAssignmentController.php` y `views/locker_assignments/`;
  - controlador `locker_assignment` y enlace «Asignaciones» en el menú;
  - formulario de asignación: casillero disponible, miembro activo sin casillero, fecha de
    asignación (hoy o antes) y vencimiento opcional;
  - listado de asignaciones activas, con las vencidas resaltadas;
  - liberar (fecha de liberación = hoy);
  - historial por casillero.
- **Reglas:**
  - solo se asignan casilleros con estado `available`;
  - solo a miembros con `status = 'active'` que no tengan casillero activo;
  - el vencimiento no puede ser anterior a la asignación;
  - si la base rechaza la asignación (por ejemplo, dos pestañas a la vez), se muestra un mensaje
    amigable.
- **No entra:** cobrar la cuota en Pagos.
- **Aceptación:**
  - asignar un casillero disponible lo deja ocupado en `locker_overview`;
  - asignar A-02 o asignar a Juan Pérez otro casillero muestra un error claro;
  - liberar deja el casillero disponible y la asignación en el historial;
  - asignar y liberar van solo por POST y con token CSRF válido;
  - las reglas tienen pruebas PHPUnit escritas antes.

### 003 · Despliegue en dos nodos (M)

- **Objetivo:** demostrar el estilo Cliente-Servidor con dos nodos, cada uno con su IP.
- **Entra:**
  - `docker-compose.dos-nodos.yml`: nodo **cliente** (Nginx, IP `172.28.0.10`) que sirve los
    archivos estáticos y reenvía las peticiones al nodo **servidor** (PHP + Apache, IP
    `172.28.0.20`); la base vive en una red interna a la que solo llega el servidor;
  - la misma configuración sirve para dos máquinas reales: el cliente apunta a la IP del servidor
    con `SERVIDOR_URL`;
  - el pie de página muestra la IP del nodo servidor y la IP desde la que llegó la petición;
  - guía `docs/DOS_NODOS.md` con los comandos para mostrar las IPs y la evidencia de la
    comunicación.
- **No entra:** HTTPS ni la nube.
- **Aceptación:**
  - desde el nodo cliente se usan Miembros, Casilleros y Asignaciones;
  - se ven las IPs de los dos nodos;
  - el log del servidor muestra las peticiones con la IP del cliente;
  - la base solo es accesible desde el nodo servidor.

### 004 · Seguridad y pipeline (M)

- **Objetivo:** tener los resultados de seguridad para el video y reforzar lo que el pipeline no
  ve.
- **Entra:**
  - **línea base:** los chequeos del pipeline sobre el `main` del profesor;
  - **corrida final:** los mismos chequeos con el módulo completo;
  - **una tabla por job y paso** con qué revisa, el resultado y si cada advertencia es un riesgo
    real o un falso positivo;
  - **refuerzo:** el router no muestra mensajes internos ni refleja la acción pedida (XSS
    reflejado), la conexión a la base no muestra el error de PDO, cabeceras de seguridad en
    Apache y PHP sin `display_errors` ni `expose_php`;
  - **informe** `docs/INFORME_SEGURIDAD.md`.
- **No entra:** corregir Miembros, Clases y Pagos (sus hallazgos quedan como recomendaciones).
- **Aceptación:**
  - el informe cubre cada job de `ci-cd.yml` y `security.yml`;
  - `?action=<script>` ya no se refleja y un error interno devuelve un mensaje genérico (pruebas);
  - el PR de la 004 pasa el pipeline.

### 005 · Integración, demo y video (S)

- **Objetivo:** cerrar la entrega.
- **Entra:**
  - enlaces entre casilleros y asignaciones («Asignar» desde un casillero disponible e
    «Historial» de cada casillero);
  - el README final;
  - el guion de 5 minutos `docs/GUION_VIDEO.md`.
- **Aceptación:**
  - el guion dura 5 minutos o menos;
  - el recorrido funciona desde el nodo cliente;
  - el README explica cómo levantar, probar y desplegar.

### 006 a 011 · Taller completo

Cada módulo sigue el patrón de casilleros: tabla en `schema.sql`, clase `*Rules` sin base de datos
con sus pruebas escritas antes, modelo, controlador, vistas, mapa y menú; todo cambio va por POST con
token y pasa por el job «ADR Audit».

| Spec | Qué entra | Reglas que se demuestran |
|---|---|---|
| 006 | 6 ADR (MADR 4.0.0), `tests/Architecture/`, `scripts/auditar-adr.sh`, job «ADR Audit»; Miembros, Clases y Pagos en regla | la auditoría falla en el código base y pasa al terminar |
| 007 | Servicios: catálogo con categoría, precio y duración; activar y desactivar | nombre único; solo se elimina un servicio inactivo |
| 008 | Rutinas: rutina con objetivo, nivel y días; ejercicios por día | un ejercicio no cae en un día que la rutina no tiene; miembro activo |
| 009 | Dieta semanal: plan por miembro y semana; grilla de 7 días por 5 comidas | un plan por miembro y semana; la semana empieza en lunes; aviso si se pasa la meta |
| 010 | Accesos: entrada, salida, «Dentro ahora» e historial | solo entra un miembro activo con membresía vigente y que no esté dentro; los rechazos quedan registrados |
| 011 | Productos: catálogo, entradas y ventas de stock; cierre del taller | SKU único; una venta no deja stock negativo; no se elimina un producto con movimientos |

---

## 5. Issues

| Spec | Issue |
|---|---|
| 000 | [#1](https://github.com/ericroco/ClienteServidor/issues/1) |
| 001 | [#2](https://github.com/ericroco/ClienteServidor/issues/2) |
| 002 | [#3](https://github.com/ericroco/ClienteServidor/issues/3) |
| 003 | [#4](https://github.com/ericroco/ClienteServidor/issues/4) |
| 004 | [#5](https://github.com/ericroco/ClienteServidor/issues/5) |
| 005 | [#6](https://github.com/ericroco/ClienteServidor/issues/6) |

---

## 6. Flujo de trabajo

1. **Una rama por spec**, creada desde `main` actualizado: `feat/NNN-descripcion`.
2. **Commits en español**, en modo imperativo y de un solo tema.
3. **Un PR por spec hacia `main`**, con la plantilla `.github/pull_request_template.md`:
   `Closes #N`, los criterios de la ficha marcados y el resumen del pipeline.
4. **Pipeline sin fallos por el cambio** antes de fusionar. Comandos útiles:
   - `gh pr checks <número>`: estado de los checks;
   - `gh run list --branch <rama>`: últimas ejecuciones;
   - `gh run view <id> --log`: el log completo, para copiar las advertencias al PR.
5. **Autorrevisión** con la lista de la plantilla antes de fusionar.
6. **A `main` solo por PR.** Nada de push directo.
7. **Si cambia `database/schema.sql`:** el cambio es idempotente, se anota en
   `specs/000-base-del-trabajo/data-model.md` y la base local se recrea con
   `docker compose down -v` y `docker compose up -d`.
8. **Estado al día:** cada PR actualiza la sección 8.

---

## 7. Pipeline DevSecOps: qué mirar en cada PR

El pipeline corre en cada PR hacia `main` (`ci-cd.yml` y `security.yml`). Muchos pasos tienen
`continue-on-error` y no ponen el PR en rojo: hay que **leer el log** y anotar las advertencias en el
PR, porque son el material de la 004 y del video.

| Workflow · job | Qué revisa | ¿Bloquea? |
|---|---|---|
| `ci-cd` · Code Quality & Linting | `php -l` en todo el código; PHPCS (PSR-12); PHPStan nivel 5 | solo la sintaxis |
| `ci-cd` · Security Analysis | `composer audit`; funciones peligrosas; consultas sin prepared statements; salidas sin `htmlspecialchars` | no |
| `ci-cd` · Database Schema Validation | ejecuta `database/schema.sql` en PostgreSQL 14 y cuenta las tablas | sí |
| `ci-cd` · Unit Tests | PHPUnit con cobertura (desde la 000 ya no se salta) | no |
| `ci-cd` · Build & Final Validation | estructura del proyecto y reporte de build | sí |
| `security` · Deep Security Analysis | Snyk (necesita el secreto `SNYK_TOKEN`); secretos con TruffleHog; `composer audit`; credenciales en `config/` | solo el paso de credenciales |

`deploy.yml` corre al fusionar en `main` y deja el paquete de despliegue como artifact.

---

## 8. Estado de implementación

| Spec | Estado | PR |
|---|---|---|
| 000 | fusionada | [#7](https://github.com/ericroco/ClienteServidor/pull/7) |
| 001 | fusionada | [#8](https://github.com/ericroco/ClienteServidor/pull/8) |
| 002 | fusionada | [#9](https://github.com/ericroco/ClienteServidor/pull/9) |
| 003 | fusionada | [#10](https://github.com/ericroco/ClienteServidor/pull/10) |
| 004 | fusionada | [#11](https://github.com/ericroco/ClienteServidor/pull/11) |
| 005 | fusionada | [#12](https://github.com/ericroco/ClienteServidor/pull/12) |
| 006 | fusionada | [#13](https://github.com/ericroco/ClienteServidor/pull/13) |
| 007 | fusionada | [#14](https://github.com/ericroco/ClienteServidor/pull/14) |
| 008 | fusionada | [#15](https://github.com/ericroco/ClienteServidor/pull/15) |
| 009 | fusionada | [#16](https://github.com/ericroco/ClienteServidor/pull/16) |
| 010 | fusionada | [#17](https://github.com/ericroco/ClienteServidor/pull/17) |
| 011 | fusionada (cierre del taller) | [#18](https://github.com/ericroco/ClienteServidor/pull/18) |

---

## 9. Video de 5 minutos: esquema

El guion detallado está en [`docs/GUION_VIDEO.md`](docs/GUION_VIDEO.md).

| Tiempo | Qué se muestra |
|---|---|
| 0:00 – 0:45 | El estilo Cliente-Servidor y cómo encaja el módulo en el MVC del repositorio |
| 0:45 – 2:15 | Casilleros y asignaciones desde el nodo cliente, con sus reglas |
| 2:15 – 3:15 | Los dos nodos, sus IPs y el log del servidor con la IP del cliente |
| 3:15 – 5:00 | Resultados del pipeline: qué revisa cada job, hallazgos reales, falsos positivos y qué se reforzó |
