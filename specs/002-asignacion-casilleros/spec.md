# Feature Specification: Asignación de casilleros a miembros

**Feature Branch**: `feat/002-asignacion-casilleros`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "Spec 002: asignar un casillero disponible a un miembro activo que no tenga otro, liberar el casillero cuando lo devuelve, ver las asignaciones activas con las vencidas resaltadas y consultar el historial de cada casillero."

## Clarifications

### Session 2026-12-12

- Q: ¿Se puede registrar una asignación con fecha futura? → A: no. La fecha de asignación es hoy o una fecha pasada (para registrar algo que ya ocurrió). Así la liberación, que es hoy, nunca queda antes de la asignación.
- Q: ¿Qué zona horaria define «hoy»? → A: la de Ecuador (`America/Guayaquil`), configurada en PHP. La fecha de liberación la envía la aplicación, no la base.
- Q: ¿Una asignación vencida se libera sola? → A: no. Se resalta como «Vencida» para que recepción la gestione.
- Q: ¿Cuántos casilleros activos puede tener un miembro? → A: uno (decidido en la spec 000).

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Asignar un casillero (Priority: P1)

Recepción entrega un casillero a un miembro: elige un casillero disponible y un miembro activo sin
casillero, la fecha de asignación (hoy por defecto) y, si quiere, un vencimiento.

**Why this priority**: es la razón de ser del módulo.

**Independent Test**: asignar `A-01` a María y ver que `A-01` queda ocupado.

**Acceptance Scenarios**:

1. **Given** `A-01` disponible y un miembro activo sin casillero, **When** se asigna, **Then** `A-01`
   aparece «Ocupado» por ese miembro en Casilleros y en la lista de asignaciones.
2. **Given** el formulario, **When** se abre, **Then** solo ofrece casilleros disponibles y miembros
   activos sin casillero.
3. **Given** un vencimiento anterior a la fecha de asignación, **When** se envía, **Then** el campo
   vencimiento muestra el error y no se guarda nada.

---

### User Story 2 - Reglas de negocio aunque se manipule el formulario (Priority: P1)

Aunque alguien envíe a mano un casillero ocupado, uno en mantenimiento o un miembro que ya tiene
casillero, el servidor lo rechaza con un mensaje claro.

**Why this priority**: el cliente no es confiable (principio III de la constitución).

**Independent Test**: pruebas PHPUnit de las reglas y envíos manuales con `curl`.

**Acceptance Scenarios**:

1. **Given** `A-02` ocupado, **When** se envía su asignación, **Then** se muestra «El casillero A-02
   ya está ocupado».
2. **Given** Juan Pérez con `A-02`, **When** se le asigna otro casillero, **Then** se muestra «Este
   miembro ya tiene un casillero asignado».
3. **Given** `B-02` en mantenimiento, **When** se envía su asignación, **Then** se muestra «El
   casillero B-02 está en mantenimiento».
4. **Given** dos pestañas que asignan el mismo casillero a la vez, **When** llega la segunda,
   **Then** la base la rechaza y se muestra un mensaje amigable, no un error de SQL.

---

### User Story 3 - Liberar un casillero (Priority: P1)

Cuando el miembro devuelve el casillero, recepción lo libera: la asignación se cierra con la fecha de
hoy y el casillero vuelve a estar disponible.

**Why this priority**: sin liberar, los casilleros se agotan.

**Independent Test**: liberar `A-02` y ver que queda disponible y que la asignación está en su
historial.

**Acceptance Scenarios**:

1. **Given** la asignación activa de `A-02`, **When** se libera, **Then** `A-02` queda «Disponible»
   y su historial muestra la asignación con la fecha de liberación.
2. **Given** una asignación ya liberada, **When** se intenta liberar otra vez, **Then** se muestra
   «La asignación ya estaba liberada» y nada cambia.

---

### User Story 4 - Ver asignaciones activas e historial (Priority: P2)

Recepción ve las asignaciones activas con el casillero, el miembro y las fechas, con las vencidas
resaltadas, y puede abrir el historial de cada casillero.

**Why this priority**: ayuda a gestionar, pero las acciones principales son asignar y liberar.

**Independent Test**: con un vencimiento pasado, la fila aparece resaltada como «Vencida».

**Acceptance Scenarios**:

1. **Given** una asignación con vencimiento anterior a hoy, **When** se abre la lista, **Then** la
   fila aparece resaltada con «Vencida».
2. **Given** un casillero con asignaciones pasadas, **When** se abre su historial, **Then** se ven
   todas, de la más reciente a la más antigua, con su estado.

---

### Edge Cases

- No hay casilleros disponibles o no hay miembros sin casillero: el formulario lo avisa en lugar de
  mostrar una lista vacía.
- Fecha imposible (`2026-02-30`) o con otro formato: «Escriba una fecha válida».
- Un miembro inactivo o suspendido: «Solo se asignan casilleros a miembros activos».
- Un `id` inválido o inexistente en liberar o en el historial: «Registro no encontrado».
- Se elimina un miembro con casillero (módulo del profesor): la base borra sus asignaciones y el
  casillero queda disponible (regla de la 000).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El menú MUST tener el enlace «Asignaciones».
- **FR-002**: El formulario MUST ofrecer solo casilleros disponibles y miembros activos sin
  casillero activo, con la fecha de asignación de hoy por defecto.
- **FR-003**: El servidor MUST rechazar un casillero ocupado, en mantenimiento o inexistente.
- **FR-004**: El servidor MUST rechazar un miembro inexistente, no activo o con casillero activo.
- **FR-005**: La fecha de asignación MUST ser válida y no futura; el vencimiento, si se indica,
  MUST ser válido y no anterior a la asignación; las notas MUST tener hasta 500 caracteres.
- **FR-006**: Si la base rechaza la asignación por la regla de una asignación activa, el sistema
  MUST mostrar un mensaje amigable.
- **FR-007**: Liberar MUST cerrar la asignación con la fecha de hoy y dejar el casillero
  disponible; liberar dos veces MUST rechazarse.
- **FR-008**: La lista MUST mostrar las asignaciones activas con casillero, miembro y fechas, y
  resaltar las vencidas.
- **FR-009**: El historial de un casillero MUST mostrar todas sus asignaciones, de la más reciente
  a la más antigua.
- **FR-010**: Asignar y liberar MUST aceptar solo POST con token CSRF válido (componentes de la
  001).
- **FR-011**: Toda consulta MUST usar sentencias preparadas y toda salida `htmlspecialchars`.

### Key Entities

- **Asignación** (`locker_assignments`): casillero, miembro, fecha de asignación, vencimiento
  opcional, fecha de liberación y notas. Activa mientras no tiene fecha de liberación.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Asignar un casillero disponible lo deja ocupado al instante en Casilleros.
- **SC-002**: El 100 % de las asignaciones inválidas de las pruebas son rechazadas con su mensaje.
- **SC-003**: Liberar deja el casillero disponible y conserva la asignación en el historial.
- **SC-004**: Ningún rechazo muestra un error de SQL.

## Assumptions

- La cuota del casillero no se cobra en Pagos en esta spec.
- Cualquiera que use la aplicación puede asignar y liberar (la aplicación no tiene usuarios).
