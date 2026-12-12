# Feature Specification: CRUD de casilleros

**Feature Branch**: `feat/001-crud-casilleros`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "Spec 001: administrar los casilleros del gimnasio desde la aplicación. Ver cada casillero con su estado y su ocupante, crearlo y editarlo con validación, ponerlo y quitarlo de mantenimiento y eliminarlo cuando no tiene historial. Todo lo que modifica datos va por POST y con token CSRF."

## Clarifications

### Session 2026-12-12

- Q: ¿Qué formato tiene el código del casillero? → A: letras y números en grupos separados por guiones, hasta 10 caracteres (por ejemplo `A-01`). Se guarda en mayúsculas.
- Q: ¿Hay un tope para la cuota mensual? → A: sí, entre 0 y 1000, con hasta dos decimales. Acepta coma o punto decimal.
- Q: ¿Qué pasa con un casillero ocupado que se quiere poner en mantenimiento? → A: se rechaza con un aviso; primero hay que liberarlo (spec 002).
- Q: ¿Se puede eliminar un casillero que tuvo asignaciones ya liberadas? → A: no. El historial se conserva; si ya no se usa, se pone en mantenimiento.
- Q: ¿El token CSRF entra aquí o en la 004? → A: aquí. Al ser un trabajo individual, el módulo nace con POST obligatorio y token CSRF, y la 002 los reutiliza.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Ver los casilleros con su estado (Priority: P1)

El recepcionista abre «Casilleros» en el menú y ve todos los casilleros con su código, ubicación,
tamaño, cuota, estado (disponible, ocupado o en mantenimiento) y, si está ocupado, quién lo usa.

**Why this priority**: es la vista de la que parten todas las demás acciones del módulo.

**Independent Test**: con los datos de ejemplo, abrir el listado y comprobar los tres estados.

**Acceptance Scenarios**:

1. **Given** los datos de ejemplo, **When** se abre el listado, **Then** aparecen los 6 casilleros
   ordenados por código, A-02 «Ocupado» por Juan Pérez y B-02 «En mantenimiento».
2. **Given** un casillero sin ocupante, **When** se muestra, **Then** la columna del ocupante
   muestra un guion.

---

### User Story 2 - Registrar y editar casilleros (Priority: P1)

El administrador registra un casillero nuevo o corrige uno existente. Si un dato no es válido, el
formulario vuelve con lo que escribió y el error junto a cada campo.

**Why this priority**: sin casilleros registrados no hay nada que asignar en la 002.

**Independent Test**: crear `C-01`, editarlo y comprobar los errores de validación.

**Acceptance Scenarios**:

1. **Given** el formulario vacío, **When** se envía `c-01`, «Vestidor mixto», mediano y `4,50`,
   **Then** el casillero `C-01` aparece disponible con cuota 4.50.
2. **Given** el formulario, **When** se envía el código `A-01`, **Then** el campo código muestra
   «Ya existe un casillero con ese código» y no se guarda nada.
3. **Given** el formulario, **When** se envía la cuota `-3`, **Then** el campo cuota muestra «La
   cuota no puede ser negativa».
4. **Given** la edición de `A-03`, **When** se cambia la ubicación, **Then** el listado muestra la
   ubicación nueva y el mismo código no cuenta como repetido.

---

### User Story 3 - Poner y quitar un casillero de mantenimiento (Priority: P2)

El administrador marca un casillero dañado como «en mantenimiento» para que no se asigne, y lo
desmarca cuando está reparado.

**Why this priority**: protege la regla de negocio de la 002 (solo se asignan casilleros
disponibles).

**Independent Test**: poner `A-01` en mantenimiento, quitarlo, e intentarlo con `A-02`.

**Acceptance Scenarios**:

1. **Given** `A-01` disponible, **When** se pone en mantenimiento, **Then** su estado pasa a «En
   mantenimiento».
2. **Given** `A-02` ocupado, **When** se intenta ponerlo en mantenimiento, **Then** se muestra «El
   casillero está ocupado: libérelo antes de ponerlo en mantenimiento» y no cambia nada.
3. **Given** `B-02` en mantenimiento, **When** se quita el mantenimiento, **Then** queda
   disponible.

---

### User Story 4 - Eliminar un casillero sin historial (Priority: P2)

El administrador elimina un casillero registrado por error. Si el casillero ya tuvo asignaciones,
el sistema lo impide con un mensaje claro para no perder el historial.

**Why this priority**: es parte del CRUD, pero el caso común es ponerlo en mantenimiento.

**Independent Test**: eliminar un casillero recién creado e intentar eliminar `A-02`.

**Acceptance Scenarios**:

1. **Given** un casillero sin asignaciones, **When** se elimina y se confirma, **Then** desaparece
   del listado.
2. **Given** `A-02` con una asignación, **When** se intenta eliminar, **Then** se muestra «El
   casillero tiene asignaciones registradas y no se puede eliminar» y no un error de la base.

---

### User Story 5 - Formularios protegidos (Priority: P1)

Nadie puede crear, cambiar ni eliminar casilleros con un enlace o desde otra página: las acciones
que modifican datos solo aceptan formularios enviados por POST desde la propia aplicación.

**Why this priority**: es el principio III de la constitución (NO NEGOCIABLE).

**Independent Test**: pruebas PHPUnit del token y de la guarda de peticiones, y peticiones manuales
con `curl`.

**Acceptance Scenarios**:

1. **Given** cualquier acción que modifica datos, **When** se pide por GET, **Then** responde 405 y
   no cambia nada.
2. **Given** un POST sin token o con un token distinto al de la sesión, **When** llega al
   servidor, **Then** responde 403 y no cambia nada.

---

### Edge Cases

- Un `id` que no es un entero positivo o que no existe: se vuelve al listado con «Registro no
  encontrado».
- Dos pestañas crean el mismo código a la vez: la restricción única de la base rechaza la segunda y
  el formulario muestra el error del código.
- Un campo llega como arreglo (`code[]=x`): se trata como vacío y se muestra el error.
- Alguien asigna el casillero entre la comprobación y la puesta en mantenimiento: la actualización
  solo se aplica si no hay asignación activa; si no se aplica, se muestra el mismo aviso.
- Texto con HTML en ubicación o notas: se guarda tal cual y se muestra escapado.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El menú MUST tener el enlace «Casilleros».
- **FR-002**: El listado MUST mostrar código, ubicación, tamaño, cuota, estado en español y
  ocupante, leídos de la vista `locker_overview`, ordenados por código.
- **FR-003**: El sistema MUST permitir crear un casillero con código, ubicación, tamaño, cuota y
  notas opcionales.
- **FR-004**: El código MUST ser obligatorio, único, de hasta 10 caracteres, con letras y números
  en grupos separados por guiones, y se MUST guardar en mayúsculas.
- **FR-005**: La ubicación MUST ser obligatoria y de hasta 50 caracteres.
- **FR-006**: El tamaño MUST ser pequeño, mediano o grande.
- **FR-007**: La cuota MUST estar entre 0 y 1000 con hasta dos decimales; se acepta coma decimal.
- **FR-008**: Las notas MUST tener hasta 500 caracteres.
- **FR-009**: Un formulario con errores MUST volver con los datos escritos y el error junto a cada
  campo.
- **FR-010**: El sistema MUST permitir editar un casillero con las mismas reglas; su propio código
  no cuenta como repetido.
- **FR-011**: El sistema MUST permitir poner y quitar el mantenimiento, y MUST rechazar ponerlo a
  un casillero ocupado.
- **FR-012**: El sistema MUST permitir eliminar un casillero sin asignaciones y MUST rechazar con
  un mensaje claro eliminar uno que las tenga.
- **FR-013**: Crear, editar, cambiar mantenimiento y eliminar MUST aceptar solo POST (405 en otro
  caso) con un token CSRF válido de la sesión (403 en otro caso).
- **FR-014**: Toda consulta MUST usar sentencias preparadas y toda salida `htmlspecialchars`.

### Key Entities

- **Casillero** (`lockers`): código, ubicación, tamaño, cuota mensual, marca de mantenimiento y
  notas. Su estado se deriva en `locker_overview` (spec 000).
- **Token CSRF**: valor aleatorio de 64 caracteres hexadecimales guardado en la sesión.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El listado muestra los 6 casilleros de ejemplo con el estado correcto.
- **SC-002**: El 100 % de los datos inválidos de las pruebas son rechazados con su mensaje.
- **SC-003**: El 100 % de las peticiones GET o sin token a acciones que modifican datos son
  rechazadas sin cambios en la base.
- **SC-004**: Ningún intento de eliminar un casillero con historial muestra un error de SQL.
- **SC-005**: Miembros, Clases y Pagos siguen funcionando igual.

## Assumptions

- No hay inicio de sesión de usuarios en la aplicación del profesor; el módulo no lo agrega.
- La sesión de PHP solo se usa para el token CSRF.
- Las vistas siguen el estilo de las del profesor (mismo layout y clases CSS).
