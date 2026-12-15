# Feature Specification: Módulo Rutinas de ejercicios

**Feature Branch**: `feat/008-rutinas`

**Created**: 2026-12-14

**Status**: Implemented

**Input**: User description: "Módulo gestionar rutinas de ejercicios del taller, sin romper el estilo
Cliente-Servidor y pasando por el pipeline DevSecOps y la auditoría de ADR."

## Clarifications

### Session 2026-12-14

- Q: ¿Una rutina es de un miembro? → A: puede serlo o ser general (plantilla para cualquiera). Solo se
  asigna a un miembro activo; si el miembro se elimina, la rutina queda como general.
- Q: ¿Cómo se organizan los ejercicios? → A: por día de la rutina (1 a días por semana), con series,
  repeticiones y descanso.
- Q: ¿Qué pasa si se bajan los días por semana? → A: no se permite mientras haya ejercicios en un día
  que desaparecería; primero se quitan.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Armar una rutina (Priority: P1)

El entrenador crea la rutina (objetivo, nivel, días por semana y, si quiere, el miembro) y luego le
agrega ejercicios día por día.

**Acceptance Scenarios**:

1. **Given** el formulario, **When** guarda una rutina válida, **Then** va a su detalle con un bloque
   por día.
2. **Given** una rutina de 2 días, **When** alguien envía un ejercicio para el día 3, **Then** el
   servidor responde 422 y no lo guarda.
3. **Given** un miembro inactivo, **When** se elige para una rutina, **Then** responde 422 con «Solo se
   asignan rutinas a miembros activos».

### User Story 2 - Cambiar una rutina (Priority: P1)

**Acceptance Scenarios**:

1. **Given** una rutina con ejercicios en el día 2, **When** se intenta bajar a 1 día, **Then** responde
   422 con «La rutina tiene ejercicios hasta el día 2: quítelos antes de bajar los días».
2. **Given** una rutina, **When** se elimina, **Then** desaparecen también sus ejercicios.

## Requirements *(mandatory)*

- **FR-001**: rutina con nombre (hasta 60), objetivo, nivel, días por semana de 1 a 7 y miembro opcional.
- **FR-002**: ejercicio con día de 1 a los días de la rutina, nombre (hasta 60), series de 1 a 10,
  repeticiones de 1 a 100 y descanso de 0 a 600 segundos.
- **FR-003**: el día del ejercicio se comprueba en la regla y en la base (`INSERT … SELECT` que exige
  `days_per_week >= day_number`).
- **FR-004**: bajar los días se comprueba en la regla y en la base (`UPDATE … AND NOT EXISTS` ejercicio
  en un día mayor).
- **FR-005**: `store`, `update`, `delete`, `addExercise` y `removeExercise` solo por POST con token.

## Success Criteria *(mandatory)*

- **SC-001**: `RoutineRulesTest`, `RoutineModelTest` y `MemberDirectoryTest` pasan.
- **SC-002**: la auditoría de ADR sigue en «CUMPLE» con las rutas nuevas.
