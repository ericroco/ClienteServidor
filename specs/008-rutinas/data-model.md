# Data Model: Rutinas de ejercicios

## Tabla `routines`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| name | VARCHAR(60) | obligatorio |
| goal | VARCHAR(20) | `strength`, `hypertrophy`, `endurance`, `weight_loss` o `mobility` (CHECK) |
| level | VARCHAR(20) | `beginner`, `intermediate` o `advanced` (CHECK) |
| days_per_week | INTEGER | de 1 a 7 (CHECK) |
| member_id | INTEGER | opcional; `REFERENCES members ON DELETE SET NULL` |
| created_at | TIMESTAMP | fecha de alta |

## Tabla `routine_exercises`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| routine_id | INTEGER | `REFERENCES routines ON DELETE CASCADE` |
| day_number | INTEGER | de 1 a 7 (CHECK) y no mayor que `days_per_week` de su rutina |
| exercise | VARCHAR(60) | obligatorio |
| sets | INTEGER | de 1 a 10 (CHECK) |
| reps | INTEGER | de 1 a 100 (CHECK) |
| rest_seconds | INTEGER | de 0 a 600 (CHECK) |

Índice `routine_exercises_by_day (routine_id, day_number)` para el detalle y el máximo día.

## Reglas: dónde se hacen cumplir

| Regla | `RoutineRules` | Base de datos |
|---|---|---|
| Ejercicio dentro de los días de la rutina | `validateExercise` | `INSERT … SELECT … WHERE days_per_week >= day_number` |
| No bajar días bajo un ejercicio existente | `validate` con el día más alto | `UPDATE … AND NOT EXISTS (day_number > días nuevos)` |
| Solo miembros activos | `validate` con el miembro leído | — |
| Miembro eliminado | — | `ON DELETE SET NULL`: la rutina queda general |

## Datos de ejemplo

| Rutina | Objetivo | Nivel | Días | Miembro | Ejercicios |
|---|---|---|---|---|---|
| Fuerza básica 3 días | strength | beginner | 3 | Juan Pérez | 6 (2 por día) |
| Cardio y movilidad | endurance | beginner | 2 | general | 4 (2 por día) |
