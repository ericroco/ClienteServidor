# Feature Specification: Integración, demo y video

**Feature Branch**: `feat/005-integracion-video`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "Spec 005: cerrar la entrega. Enlazar casilleros y asignaciones, dejar el README final con cómo levantar, probar y desplegar, y el guion del video de 5 minutos que muestra el módulo, los dos nodos con sus IPs y los resultados de seguridad del pipeline."

## Clarifications

### Session 2026-12-12

- Q: ¿Quién presenta el video? → A: Erick Rodas; el trabajo es individual.
- Q: ¿Cómo se comprueba que el recorrido del video funciona desde el nodo cliente? → A: con un recorrido automático por HTTP que recibe la URL del nodo y que sirve también de ensayo antes de grabar.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Ir de un casillero a su asignación y a su historial (Priority: P1)

**Why this priority**: el video muestra el flujo completo sin volver al menú.

**Independent Test**: en Casilleros, usar «Asignar» en un casillero disponible e «Historial» en cualquiera.

**Acceptance Scenarios**:

1. **Given** un casillero disponible, **When** se pulsa «Asignar», **Then** se abre el formulario de asignación con ese casillero elegido.
2. **Given** un casillero ocupado o en mantenimiento, **When** se mira su fila, **Then** no tiene «Asignar».
3. **Given** cualquier casillero, **When** se pulsa «Historial», **Then** se abre su historial.

---

### User Story 2 - Levantar, probar y desplegar con el README (Priority: P1)

**Independent Test**: seguir el README en una máquina con Docker.

**Acceptance Scenarios**:

1. **Given** el repositorio clonado, **When** se sigue el README, **Then** se levanta el entorno, se corren las pruebas y el recorrido, y se despliegan los dos nodos.

---

### User Story 3 - Grabar el video con un guion de 5 minutos (Priority: P1)

**Independent Test**: leer `docs/GUION_VIDEO.md` y ensayar con el recorrido automático contra el nodo cliente.

**Acceptance Scenarios**:

1. **Given** el guion, **When** se sigue, **Then** dura 5 minutos o menos y cubre el módulo, los dos nodos con sus IPs y los resultados de seguridad.
2. **Given** los dos nodos encendidos, **When** se corre el recorrido contra `localhost:8081`, **Then** todas las comprobaciones pasan.

### Edge Cases

- El recorrido se corre varias veces: usa un código de casillero distinto cada vez, borra el casillero que crea y libera la asignación que hace.
- No queda ningún miembro activo sin casillero: el recorrido lo informa como falla en lugar de seguir.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: La lista de casilleros MUST tener «Asignar» solo en los disponibles, que abre el formulario con ese casillero elegido.
- **FR-002**: La lista de casilleros MUST tener «Historial» en cada casillero.
- **FR-003**: El README MUST explicar qué hace el módulo, cómo levantarlo, cómo probarlo, cómo desplegarlo y dónde están los documentos.
- **FR-004**: El repositorio MUST incluir `docs/GUION_VIDEO.md` con tiempos, pantallas, comandos y narración, de 5 minutos o menos.
- **FR-005**: El repositorio MUST incluir un recorrido automático por HTTP que recibe la URL del nodo y comprueba casilleros, asignaciones, historial y los rechazos de seguridad.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El recorrido automático pasa completo contra `localhost:8080` y contra el nodo cliente `localhost:8081`.
- **SC-002**: La narración del guion entra en 5 minutos con los clics y comandos.
- **SC-003**: Las cinco secciones del módulo en el README se pueden seguir sin otra documentación.

## Assumptions

- La grabación y la entrega del video las hace el autor; esta spec deja el guion y el ensayo.
