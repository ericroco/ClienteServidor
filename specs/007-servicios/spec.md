# Feature Specification: Módulo Servicios

**Feature Branch**: `feat/007-servicios`

**Created**: 2026-12-14

**Status**: Implemented

**Input**: User description: "Módulo Servicios del taller, sin romper el estilo Cliente-Servidor y pasando
por el pipeline DevSecOps y la auditoría de ADR."

## Clarifications

### Session 2026-12-14

- Q: ¿Qué es un servicio? → A: algo que el gimnasio ofrece aparte de la membresía y las clases:
  entrenamiento personal, evaluación física, asesoría nutricional, sauna, masaje.
- Q: ¿Se borra un servicio que se dejó de ofrecer? → A: primero se desactiva; solo un servicio inactivo
  se puede eliminar, para que no desaparezca por un clic uno que se está ofreciendo.
- Q: ¿El nombre distingue mayúsculas? → A: no: «Sauna» y «SAUNA» son el mismo servicio.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Catálogo de servicios (Priority: P1)

El recepcionista ve los servicios con categoría, precio por sesión, duración y estado; los activos
primero.

**Acceptance Scenarios**:

1. **Given** los datos de ejemplo, **When** abre «Servicios», **Then** ve 4 activos y «Masaje deportivo»
   inactivo al final.
2. **Given** el formulario, **When** guarda un servicio válido (precio con coma o punto), **Then** queda
   activo y aparece en el listado.
3. **Given** un servicio «Sauna», **When** intenta crear «SAUNA», **Then** el servidor responde 422 con
   «Ya existe un servicio con ese nombre».

### User Story 2 - Activar, desactivar y eliminar (Priority: P1)

**Acceptance Scenarios**:

1. **Given** un servicio activo, **When** pulsa «Desactivar», **Then** queda inactivo y se ofrece
   «Eliminar».
2. **Given** un servicio activo, **When** alguien envía el POST de eliminar sin pasar por la pantalla,
   **Then** el servidor no lo borra y avisa «Solo se puede eliminar un servicio inactivo».

## Requirements *(mandatory)*

- **FR-001**: nombre obligatorio, hasta 60 caracteres, único sin distinguir mayúsculas (regla y
  `UNIQUE INDEX` sobre `LOWER(name)`).
- **FR-002**: categoría `training`, `wellness`, `nutrition` o `evaluation`.
- **FR-003**: precio de 0 a 1000 con hasta dos decimales; duración entera de 5 a 480 minutos.
- **FR-004**: descripción opcional de hasta 500 caracteres.
- **FR-005**: solo se elimina un servicio inactivo (regla y `DELETE … AND active = FALSE`).
- **FR-006**: `store`, `update`, `toggle` y `delete` solo por POST con token (ADR-0004).

## Success Criteria *(mandatory)*

- **SC-001**: `ServiceRulesTest`, `FieldRulesTest` y `ServiceModelTest` pasan.
- **SC-002**: la auditoría de ADR sigue en «CUMPLE» con las rutas nuevas.
