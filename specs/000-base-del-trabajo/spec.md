# Feature Specification: Base del trabajo del Grupo 2

**Feature Branch**: `feat/000-base-del-trabajo`

**Created**: 2026-12-12

**Status**: Draft

**Input**: User description: "Spec 000 (Erick): dejar listo lo que desbloquea a Daniel y Ricardo. Spec Kit y constitución, roadmap con fichas y reparto, plantilla de PR, entorno local igual para los tres, configuración de la base de datos sin credenciales en el código, modelo de datos de casilleros y asignaciones acordado y cargado, y pruebas automáticas listas para usarse."

## Clarifications

### Session 2026-12-12

- Q: ¿Qué alcance tiene el módulo de casilleros? → A: CRUD de casilleros más asignación de casilleros a miembros, con reglas de negocio.
- Q: ¿Dónde vive el repositorio del grupo? → A: fork en la cuenta de Erick (`ericroco/ClienteServidor`), con Daniel y Ricardo como colaboradores.
- Q: ¿Cómo se trabaja? → A: con Spec Kit, como en el proyecto PMBOK: una spec por incremento, una rama y un PR por spec.
- Q: ¿Quién hace la 000? → A: Erick, para desbloquear a Daniel y a Ricardo el mismo día.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Levantar la aplicación igual en las tres máquinas (Priority: P1)

Cada integrante levanta la aplicación del gimnasio con su base de datos en su propia máquina, con
un solo comando, sin instalar el lenguaje ni el motor de base de datos, y la usa desde su navegador.

**Why this priority**: sin un entorno común nadie puede empezar 001, 002 ni 003, y cada uno
perdería tiempo instalando versiones distintas a las del pipeline.

**Independent Test**: en una máquina con el repositorio recién clonado, seguir `quickstart.md` y
abrir Miembros, Clases y Pagos en el navegador.

**Acceptance Scenarios**:

1. **Given** el repositorio clonado y el archivo de variables locales creado desde el ejemplo,
   **When** el integrante ejecuta el comando de arranque, **Then** la aplicación responde en el
   navegador y muestra los miembros de ejemplo.
2. **Given** el entorno en marcha por primera vez, **When** se consulta la base de datos, **Then**
   tiene todas las tablas del esquema y los datos de ejemplo, sin pasos manuales.
3. **Given** que falta el archivo de variables locales, **When** se ejecuta el comando de arranque,
   **Then** el entorno no arranca y el mensaje indica qué archivo crear.

---

### User Story 2 - Modelo de datos de casilleros acordado y cargado (Priority: P1)

Los responsables de 001 (CRUD de casilleros) y 002 (asignación a miembros) encuentran en la base de
datos las tablas de casilleros y de asignaciones, las reglas de integridad y una consulta de estado
compartida, con datos de ejemplo, para trabajar en paralelo sin esperar uno al otro.

**Why this priority**: es lo que permite que 001 y 002 avancen a la vez; sin esto, 002 depende de
que 001 esté fusionada.

**Independent Test**: con el entorno en marcha, consultar la base y comprobar los tres estados con
los datos de ejemplo y que la base rechaza una segunda asignación activa.

**Acceptance Scenarios**:

1. **Given** los datos de ejemplo, **When** se consulta el estado de los casilleros, **Then** hay al
   menos uno disponible, uno ocupado (con el nombre del miembro) y uno en mantenimiento.
2. **Given** un casillero ocupado, **When** se intenta registrar otra asignación activa para él,
   **Then** la base de datos la rechaza.
3. **Given** un miembro con un casillero activo, **When** se intenta asignarle otro casillero
   activo, **Then** la base de datos la rechaza.
4. **Given** un miembro con un casillero activo, **When** se elimina el miembro, **Then** su
   asignación desaparece y el casillero queda disponible.
5. **Given** un casillero con asignaciones registradas, **When** se intenta eliminarlo, **Then** la
   base de datos lo impide.

---

### User Story 3 - Conexión a la base de datos sin tocar el código (Priority: P2)

El responsable de 003 (despliegue en dos nodos) indica la dirección, el puerto, el nombre, el
usuario y la contraseña de la base de datos del nodo servidor mediante variables de entorno, sin
editar el código ni dejar credenciales en el repositorio.

**Why this priority**: 003 lo necesita para el video, y quitar credenciales del código es un punto
del análisis de seguridad; pero 003 puede empezar con el entorno local mientras tanto.

**Independent Test**: una prueba automática comprueba que la configuración usa las variables
presentes y que, si faltan, usa los valores actuales del repositorio.

**Acceptance Scenarios**:

1. **Given** variables de entorno con los datos de conexión, **When** la aplicación se conecta,
   **Then** usa esos datos.
2. **Given** que no hay variables de entorno, **When** la aplicación se conecta, **Then** usa los
   valores que ya tenía el repositorio, así que la instalación original del profesor sigue
   funcionando.

---

### User Story 4 - Saber qué hace cada uno y cómo se entrega (Priority: P2)

Cada integrante encuentra en el repositorio la constitución, el roadmap con las fichas de las specs
000 a 005, el reparto, las dependencias, el orden de trabajo, el flujo de ramas y PR, y la
plantilla de PR.

**Why this priority**: evita trabajo duplicado y conflictos, pero no bloquea a nadie que ya sepa su
spec.

**Independent Test**: leer `plan.md` y responder, para cada integrante, qué specs tiene, de qué
dependen y cómo se entregan.

**Acceptance Scenarios**:

1. **Given** el roadmap, **When** un integrante busca su nombre, **Then** encuentra sus specs con
   objetivo, alcance, criterios de aceptación, dependencias y tamaño.
2. **Given** un PR nuevo, **When** se abre en GitHub, **Then** aparece la plantilla con el enlace al
   issue, los criterios y las comprobaciones del pipeline.

---

### User Story 5 - Pruebas automáticas listas (Priority: P3)

Cada integrante escribe pruebas de las reglas del servidor y las ejecuta en el entorno local, y el
pipeline las ejecuta en cada PR.

**Why this priority**: la constitución pide pruebas primero en 001 y 002; aquí solo se deja la base
y una primera prueba.

**Independent Test**: ejecutar el conjunto de pruebas en el entorno local y ver la primera prueba
en verde.

**Acceptance Scenarios**:

1. **Given** el entorno en marcha, **When** se ejecutan las pruebas, **Then** se ejecuta al menos
   la prueba de la configuración por entorno y pasa.
2. **Given** un PR, **When** corre el job de pruebas del pipeline, **Then** encuentra la
   configuración de pruebas y las ejecuta en lugar de saltarlas.

### Edge Cases

- El esquema se ejecuta dos veces sobre la misma base (como hace el pipeline): no falla ni duplica
  datos de ejemplo.
- Un integrante ya tiene la base local creada con un esquema anterior: el esquema no se recarga
  solo; `quickstart.md` indica cómo recrearla.
- El puerto local de la aplicación está ocupado: se puede cambiar con una variable, sin editar
  archivos versionados.
- Se marca en mantenimiento un casillero ocupado, o se asigna uno en mantenimiento: la base no lo
  impide por sí sola; lo impiden las reglas de 001 y 002, y la consulta de estado muestra
  «en mantenimiento» si llegara a pasar.
- Fechas de vencimiento o liberación anteriores a la fecha de asignación: la base las rechaza.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El entorno local MUST levantar la aplicación y su base de datos con un solo comando y
  dejar la aplicación accesible desde el navegador de la máquina.
- **FR-002**: Al crear la base por primera vez, el entorno MUST cargar el esquema completo y los
  datos de ejemplo sin pasos manuales.
- **FR-003**: La base de datos del entorno local MUST NOT ser accesible desde fuera del entorno;
  solo la aplicación se conecta a ella.
- **FR-004**: La conexión a la base de datos MUST configurarse con variables de entorno (dirección,
  puerto, nombre, usuario y contraseña) y, si alguna falta, MUST usar el valor actual del
  repositorio.
- **FR-005**: Las credenciales del entorno local MUST leerse de un archivo local que no se versiona;
  el repositorio MUST incluir solo un archivo de ejemplo.
- **FR-006**: El sistema MUST registrar casilleros con código único, ubicación, tamaño (pequeño,
  mediano o grande), cuota mensual no negativa, marca de mantenimiento y notas.
- **FR-007**: El sistema MUST registrar asignaciones con casillero, miembro, fecha de asignación,
  fecha de vencimiento opcional, fecha de liberación y notas. Una asignación está activa mientras
  no tiene fecha de liberación.
- **FR-008**: La base de datos MUST impedir más de una asignación activa por casillero y más de un
  casillero activo por miembro.
- **FR-009**: El sistema MUST ofrecer una consulta única de estado que devuelva cada casillero con
  su estado visible (disponible, ocupado o en mantenimiento) y, si está ocupado, el miembro y las
  fechas de la asignación activa.
- **FR-010**: La base de datos MUST impedir eliminar un casillero con asignaciones registradas, y
  MUST eliminar las asignaciones de un miembro cuando se elimina el miembro.
- **FR-011**: La base de datos MUST rechazar fechas de vencimiento o de liberación anteriores a la
  fecha de asignación.
- **FR-012**: Los datos de ejemplo MUST incluir al menos 6 casilleros en 2 ubicaciones, con al menos
  uno ocupado, uno en mantenimiento y el resto disponibles.
- **FR-013**: El esquema MUST poder ejecutarse varias veces sobre la misma base sin errores ni datos
  duplicados.
- **FR-014**: El repositorio MUST incluir un conjunto de pruebas automáticas ejecutable en el
  entorno local y por el pipeline, con al menos una prueba de la configuración por entorno.
- **FR-015**: El repositorio MUST incluir la constitución, el roadmap (`plan.md`) con fichas,
  reparto, dependencias, orden y flujo de trabajo, y la plantilla de PR.
- **FR-016**: Los módulos existentes (Miembros, Clases y Pagos) MUST seguir funcionando igual.

### Key Entities

- **Casillero**: espacio de guardado del gimnasio. Tiene un código único visible (por ejemplo
  `A-01`), una ubicación (por ejemplo «Vestidor hombres»), un tamaño, una cuota mensual, una marca
  de mantenimiento y notas. Su estado visible no se guarda: se deduce de la marca de mantenimiento
  y de si tiene una asignación activa.
- **Asignación de casillero**: relación entre un casillero y un miembro durante un periodo. Guarda
  la fecha de asignación, la fecha de vencimiento prevista, la fecha de liberación y notas. Las
  asignaciones liberadas forman el historial del casillero.
- **Miembro**: entidad existente del sistema. Puede tener como máximo un casillero activo.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un integrante con el repositorio clonado tiene la aplicación funcionando en menos de
  10 minutos siguiendo `quickstart.md`, sin instalar nada aparte de Docker.
- **SC-002**: Las tres pantallas existentes (Miembros, Clases y Pagos) cargan sin errores en el
  entorno local.
- **SC-003**: La consulta de estado devuelve los tres estados con los datos de ejemplo.
- **SC-004**: El 100 % de los intentos de una segunda asignación activa, para el mismo casillero o
  para el mismo miembro, son rechazados.
- **SC-005**: El PR de la 000 termina el pipeline sin checks fallidos atribuibles al cambio.
- **SC-006**: 001, 002 y 003 pueden empezar el mismo día en que se fusiona la 000, sin depender
  unas de otras.

## Assumptions

- Los tres integrantes tienen Docker Desktop instalado.
- Se usan las versiones del pipeline del profesor aunque ya no tengan soporte de seguridad. El
  riesgo se documenta para el informe de la spec 004 y no se actualiza en esta spec.
- Un miembro tiene como máximo un casillero activo. Es un supuesto razonable para un gimnasio y la
  spec 002 puede cambiarlo.
- La aplicación no tiene inicio de sesión ni roles, y esta spec no los añade.
- La cuota mensual usa la misma moneda que los pagos existentes. La relación entre casilleros y
  pagos queda fuera de alcance.
- La protección CSRF de los formularios del módulo es parte de la spec 004 (refuerzo de seguridad),
  no de esta.
