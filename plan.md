# Roadmap de especificaciones (SDD + Spec Kit) · Grupo 2: módulo de casilleros

Hoja de ruta del Grupo 2 (Erick Rodas, Daniel Campoverde y Ricardo Espinosa) para agregar el
**módulo «gestionar casilleros»** al sistema de gimnasio sin romper el estilo Cliente-Servidor. Cada
incremento es una spec de Spec Kit que termina en un Pull Request y pasa por el pipeline DevSecOps
del repositorio.

**Entregables de la consigna:**
1. Este repositorio con el módulo funcionando.
2. Un video de 5 minutos con los dos nodos (cliente y servidor, cada uno con su IP).
3. En el mismo video, los resultados de seguridad del pipeline.

**Alcance acordado (2026-12-12):** CRUD de casilleros más asignación de casilleros a miembros, con
reglas de negocio.

Los principios que manda todo están en la constitución:
[`.specify/memory/constitution.md`](.specify/memory/constitution.md).

---

## 1. Ciclo de trabajo por especificación

| # | Comando | Resultado | Regla |
|---|---|---|---|
| 1 | `/speckit-specify` | `specs/NNN-nombre/spec.md` en la rama `feat/NNN-nombre` | Solo el **qué** y el **por qué**: historias, criterios, casos borde. |
| 2 | `/speckit-clarify` | Dudas resueltas dentro de `spec.md` | Opcional. No puede quedar ninguna marca `[NEEDS CLARIFICATION]`. |
| 3 | `/speckit-plan` | `plan.md`, `research.md`, `data-model.md`, `quickstart.md` | Aquí entra el **cómo**. Debe pasar el «Constitution Check». |
| 4 | `/speckit-checklist` | Checklist de calidad del requisito | Opcional. |
| 5 | `/speckit-tasks` | `tasks.md` con tareas ordenadas; las paralelas llevan `[P]` | Las pruebas van antes de la implementación. |
| 6 | `/speckit-analyze` | Informe de consistencia entre spec, plan y tareas | Opcional. No se implementa con inconsistencias críticas. |
| 7 | `/speckit-implement` | Código, pruebas y PR | El PR pasa el pipeline y anota sus advertencias. |

**Definición de terminado (DoD) de cada spec:**
- los criterios de aceptación están cubiertos por pruebas PHPUnit o por pasos de su
  `quickstart.md`;
- las pruebas pasan en el contenedor;
- el pipeline no tiene checks fallidos por el cambio y sus advertencias quedan anotadas en el PR;
- la sección 9 de este plan está al día;
- otra persona del grupo revisó el PR.

---

## 2. Preparación (una vez por integrante)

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
- **Ramas:** Spec Kit no crea ramas. Cada uno crea `feat/NNN-nombre` a mano antes de
  `/speckit-specify`.
- **Carpeta de la spec:** hay que indicarla en el mensaje, por ejemplo
  `SPECIFY_FEATURE_DIRECTORY=specs/001-crud-casilleros`. Así el número coincide con la ficha
  aunque las specs se hagan en otro orden.
- **Puntero local:** `.specify/feature.json` guarda la spec activa de cada máquina y no se versiona.

---

## 3. Specs, dependencias y orden

| Spec | Nombre | Responsable | Tamaño | Depende de |
|---|---|---|---|---|
| 000 | Base del trabajo | Erick | S | — |
| 001 | CRUD de casilleros | Erick | M | 000 |
| 002 | Asignación de casilleros a miembros | Daniel | M | 000 |
| 003 | Despliegue en dos nodos | Ricardo | M | 000 |
| 004 | Seguridad y pipeline | Ricardo | M | 000 (línea base); 001 y 002 (refuerzo) |
| 005 | Integración, demo y video | Daniel | S | 001, 002, 003 y 004 |

Tamaños: S = 1 punto (hasta 1 día-persona); M = 2 puntos (2 o 3 días-persona).

**Olas de trabajo:**
1. **000**: desbloquea a todos.
2. **001, 002, 003 y la línea base de 004**, en paralelo. 002 no espera a 001 porque usa la vista
   `locker_overview` de la 000, no el modelo PHP de 001.
3. **Refuerzo de 004**, cuando 001 y 002 estén en `main`.
4. **005**: integración, guion y grabación.

**Puntos de choque conocidos:** 001 y 002 tocan las mismas dos líneas compartidas, el mapa de
controladores de `public/index.php` y el menú de `views/layouts/header.php`. Quien fusione segundo
conserva las dos entradas al resolver el conflicto.

---

## 4. Fichas

### 000 · Base del trabajo (S · Erick)

- **Objetivo:** que Daniel y Ricardo puedan empezar el mismo día.
- **Entra:** Spec Kit y constitución; este roadmap; plantilla de PR; entorno Docker (PHP 8.1 +
  Apache y PostgreSQL 14); conexión a la base por variables de entorno; modelo de datos del
  módulo (`lockers`, `locker_assignments`, vista `locker_overview`, datos de ejemplo); PHPUnit con
  la primera prueba.
- **No entra:** pantallas del módulo.
- **Aceptación:** la de [`specs/000-base-del-trabajo/spec.md`](specs/000-base-del-trabajo/spec.md).

### 001 · CRUD de casilleros (M · Erick)

- **Objetivo:** administrar los casilleros desde la aplicación.
- **Entra:**
  - `models/Locker.php`, `controllers/LockerController.php` y
    `views/lockers/index.php`, `create.php` y `edit.php`;
  - controlador `locker` en `public/index.php` y enlace «Casilleros» en el menú;
  - listado desde `locker_overview` con el estado en español y el ocupante;
  - crear y editar con validación: código único con formato `A-01`, ubicación obligatoria,
    tamaño válido y cuota ≥ 0;
  - marcar y desmarcar mantenimiento;
  - eliminar.
- **Reglas:**
  - no se marca en mantenimiento un casillero ocupado;
  - solo se elimina un casillero sin asignaciones; si tiene, se avisa con un mensaje claro y no
    con un error de la base.
- **No entra:** asignar y liberar (002) ni el token CSRF (004).
- **Aceptación:**
  - el listado muestra los 6 casilleros de ejemplo con su estado;
  - un código repetido o una cuota negativa muestran el error en su campo;
  - poner A-02 (ocupado) en mantenimiento muestra un aviso y no cambia nada;
  - eliminar A-02 muestra un aviso y no un error de SQL;
  - crear, editar, eliminar y cambiar mantenimiento van solo por POST;
  - las reglas de validación tienen pruebas PHPUnit escritas antes.
- **Dependencias:** 000.

### 002 · Asignación de casilleros a miembros (M · Daniel)

- **Objetivo:** asignar, liberar y consultar el historial de casilleros.
- **Entra:**
  - `models/LockerAssignment.php`, `controllers/LockerAssignmentController.php` y vistas en
    `views/locker_assignments/`;
  - controlador `locker_assignment` y enlace «Asignaciones» en el menú;
  - formulario de asignación: casillero disponible, miembro activo sin casillero, fecha de
    asignación y vencimiento opcional;
  - listado de asignaciones activas, con las vencidas resaltadas;
  - liberar (fecha de liberación = hoy);
  - historial por casillero.
- **Reglas:**
  - solo se asignan casilleros con estado `available`;
  - solo a miembros con `status = 'active'` que no tengan casillero activo;
  - el vencimiento no puede ser anterior a la asignación;
  - si la base rechaza la asignación (por ejemplo, dos pestañas a la vez), se muestra un mensaje
    amigable.
- **No entra:** cobrar la cuota en Pagos ni el token CSRF (004).
- **Aceptación:**
  - asignar un casillero disponible lo deja ocupado en `locker_overview`;
  - asignar A-02 o asignar a Juan Pérez otro casillero muestra un error claro;
  - liberar deja el casillero disponible y la asignación en el historial;
  - asignar y liberar van solo por POST;
  - las reglas tienen pruebas PHPUnit escritas antes.
- **Dependencias:** 000. No depende de 001.

### 003 · Despliegue en dos nodos (M · Ricardo)

- **Objetivo:** demostrar el estilo Cliente-Servidor con dos nodos, cada uno con su IP.
- **Entra:**
  - elegir y documentar una de estas formas:
    - **(a) dos máquinas en la misma red:** el nodo servidor corre `docker compose up` (app y
      base) y el nodo cliente usa el navegador, o un Nginx que reenvía al servidor como en
      `DESPLIEGUE_DOS_NODOS.md`;
    - **(b) una sola máquina:** dos contenedores en una red de Docker con IP fija, uno cliente
      (Nginx) y otro servidor (app + base);
  - guía `docs/DOS_NODOS.md` con los comandos para mostrar las IPs y la evidencia de la
    comunicación (el log de acceso del servidor muestra la IP del cliente).
- **No entra:** HTTPS ni la nube.
- **Aceptación:**
  - desde el nodo cliente se usan Miembros y Casilleros;
  - se ven en pantalla las IPs de los dos nodos;
  - el log del servidor muestra las peticiones con la IP del cliente;
  - la base solo es accesible desde el nodo servidor.
- **Dependencias:** 000 (conexión por variables de entorno).

### 004 · Seguridad y pipeline (M · Ricardo)

- **Objetivo:** tener los resultados de seguridad para el video y reforzar el módulo.
- **Entra:**
  - **línea base:** corrida del pipeline sobre `main` antes del módulo;
  - **corrida final**, después de 001 y 002;
  - **una tabla por job y paso** con qué revisa, el resultado y si cada advertencia es un riesgo
    real o un falso positivo. Hallazgos ya conocidos:
    - `exec` coincide con `$stmt->execute()`;
    - el paso de prepared statements usa un patrón de `grep` frágil;
    - Snyk no tiene `SNYK_TOKEN`;
    - PHP 8.1 y PostgreSQL 14 ya no tienen soporte;
    - el router del profe muestra el mensaje de las excepciones;
    - Miembros, Clases y Pagos eliminan por GET;
    - los datos de ejemplo de `classes` se duplican cada vez que se ejecuta `schema.sql`
      (`ON CONFLICT DO NOTHING` sin clave única);
  - **token CSRF** en los formularios del módulo (crear, editar, eliminar, asignar y liberar);
  - **informe** `docs/INFORME_SEGURIDAD.md`.
- **No entra:** corregir los módulos del profesor, salvo que el grupo lo acuerde.
- **Aceptación:**
  - el informe cubre cada job de `ci-cd.yml` y `security.yml`;
  - un formulario del módulo sin token o con un token inválido se rechaza (prueba);
  - el PR de la 004 pasa el pipeline.
- **Dependencias:** 000 para la línea base; 001 y 002 para el refuerzo.

### 005 · Integración, demo y video (S · Daniel)

- **Objetivo:** cerrar la entrega.
- **Entra:**
  - enlaces entre casilleros y asignaciones (por ejemplo, «Asignar» desde un casillero
    disponible);
  - datos de demo;
  - el README final;
  - el guion de 5 minutos con quién dice qué (sección 10);
  - la grabación.
- **Aceptación:**
  - el guion dura 5 minutos o menos;
  - el recorrido funciona desde el nodo cliente;
  - el README explica cómo levantar, probar y desplegar.
- **Dependencias:** 001, 002, 003 y 004.

---

## 5. Reparto

| Persona | Specs | Puntos |
|---|---|---|
| Erick Rodas (`ericroco`) | 000 (S), 001 (M) | 3 |
| Daniel Campoverde (`Dacampoverde11`) | 002 (M), 005 (S) | 3 |
| Ricardo Espinosa (`ricardofel`) | 003 (M), 004 (M) | 4 |

Cambio respecto a la propuesta inicial: la 000 pasó a Erick para desbloquear al grupo el mismo
día, y la 004 pasó a Ricardo para equilibrar la carga. Ricardo queda con el bloque de
infraestructura y seguridad (dos nodos y pipeline).

---

## 6. Issues

Cada spec tiene un issue en GitHub asignado a su responsable. Daniel y Ricardo se asignan sus
issues después de aceptar la invitación de colaborador.

| Spec | Responsable | Issue |
|---|---|---|
| 000 | Erick (`ericroco`) | [#1](https://github.com/ericroco/ClienteServidor/issues/1) |
| 001 | Erick (`ericroco`) | [#2](https://github.com/ericroco/ClienteServidor/issues/2) |
| 002 | Daniel (`Dacampoverde11`) | [#3](https://github.com/ericroco/ClienteServidor/issues/3) |
| 003 | Ricardo (`ricardofel`) | [#4](https://github.com/ericroco/ClienteServidor/issues/4) |
| 004 | Ricardo (`ricardofel`) | [#5](https://github.com/ericroco/ClienteServidor/issues/5) |
| 005 | Daniel (`Dacampoverde11`) | [#6](https://github.com/ericroco/ClienteServidor/issues/6) |

---

## 7. Flujo de trabajo

1. **Una rama por spec**, creada desde `main` actualizado: `feat/NNN-descripcion` (por ejemplo
   `feat/002-asignacion-casilleros`).
2. **Commits en español**, en modo imperativo y de un solo tema (por ejemplo
   `Añade la validación del código de casillero`).
3. **Un PR por spec hacia `main`**, con la plantilla `.github/pull_request_template.md`:
   `Closes #N`, los criterios de la ficha marcados y el resumen del pipeline.
4. **Pipeline sin fallos por el cambio** antes de fusionar. Comandos útiles:
   - `gh pr checks <número>`: estado de los checks;
   - `gh run list --branch <rama>`: últimas ejecuciones;
   - `gh run view <id> --log`: el log completo, para copiar las advertencias al PR.
5. **Revisión de otra persona** antes de fusionar. Nadie fusiona su propio PR sin revisión.
6. **A `main` solo por PR.** Nada de push directo.
7. **Si cambia `database/schema.sql`:** el cambio es idempotente, se anota en
   `specs/000-base-del-trabajo/data-model.md` y cada integrante recrea su base con
   `docker compose down -v` y `docker compose up -d`.
8. **Estado al día:** cada PR actualiza la sección 9.

---

## 8. Pipeline DevSecOps: qué mirar en cada PR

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

## 9. Estado de implementación

| Spec | Estado | PR |
|---|---|---|
| 000 | implementada, en revisión | [#7](https://github.com/ericroco/ClienteServidor/pull/7) |
| 001 | por empezar | — |
| 002 | por empezar | — |
| 003 | por empezar | — |
| 004 | por empezar | — |
| 005 | por empezar | — |

---

## 10. Video de 5 minutos: esquema

El guion detallado es parte de la 005.

| Tiempo | Quién | Qué se muestra |
|---|---|---|
| 0:00 – 0:45 | Erick | El estilo Cliente-Servidor y cómo encaja el módulo en el MVC del repositorio |
| 0:45 – 2:15 | Erick y Daniel | Casilleros y asignaciones desde el nodo cliente, con sus reglas |
| 2:15 – 3:15 | Ricardo | Los dos nodos, sus IPs y el log del servidor con la IP del cliente |
| 3:15 – 5:00 | Ricardo | Resultados del pipeline: qué revisa cada job, hallazgos reales, falsos positivos y qué reforzamos |
