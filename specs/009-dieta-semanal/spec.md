# Feature Specification: Módulo Alimentación · Dieta semanal

**Feature Branch**: `feat/009-dieta`

**Created**: 2026-12-14

**Status**: Implemented

**Input**: User description: "Módulo gestionar alimentación - dieta semanal del taller, sin romper el
estilo Cliente-Servidor y pasando por el pipeline DevSecOps y la auditoría de ADR."

## Clarifications

### Session 2026-12-14

- Q: ¿Qué es una dieta semanal? → A: un plan de un miembro activo para una semana (de lunes a domingo)
  con una meta diaria de calorías y hasta 5 comidas por día.
- Q: ¿Puede un miembro tener dos dietas la misma semana? → A: no; la base lo impide con una restricción
  única y el servidor lo avisa en el formulario.
- Q: ¿Cómo se cambia una comida? → A: guardando otra vez el mismo día y tipo: se reemplaza.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Armar la semana (Priority: P1)

El nutricionista crea la dieta del miembro y llena la grilla de 7 días por 5 comidas.

**Acceptance Scenarios**:

1. **Given** el formulario, **When** elige una fecha que no es lunes, **Then** responde 422 con «La
   semana empieza en lunes».
2. **Given** un miembro con dieta para esa semana, **When** crea otra, **Then** responde 422 con «El
   miembro ya tiene una dieta para esa semana».
3. **Given** una comida guardada el miércoles al almuerzo, **When** guarda otra en el mismo lugar,
   **Then** la reemplaza.

### User Story 2 - Controlar las calorías (Priority: P1)

**Acceptance Scenarios**:

1. **Given** una semana cargada, **When** abre el detalle, **Then** ve el total de cada día.
2. **Given** un día que supera la meta, **When** abre el detalle, **Then** ve el total en rojo y el aviso
   «Superan la meta diaria: Lunes».

## Requirements *(mandatory)*

- **FR-001**: plan con miembro activo, semana que empieza en lunes (regla y `CHECK ISODOW = 1`) y meta
  de 1000 a 5000 kcal.
- **FR-002**: un plan por miembro y semana (regla y `UNIQUE (member_id, week_start)`).
- **FR-003**: comida con día 1 a 7, tipo (desayuno, media mañana, almuerzo, media tarde, cena),
  descripción de hasta 200 caracteres y 0 a 3000 kcal; una por día y tipo (`UNIQUE`, upsert).
- **FR-004**: `store`, `saveMeal`, `removeMeal` y `delete` solo por POST con token.

## Success Criteria *(mandatory)*

- **SC-001**: `DietRulesTest` y `DietPlanModelTest` pasan.
- **SC-002**: la auditoría de ADR sigue en «CUMPLE» con las rutas nuevas.
