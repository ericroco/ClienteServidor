# Data Model: Dieta semanal

## Tabla `diet_plans`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| member_id | INTEGER | obligatorio; `REFERENCES members ON DELETE CASCADE` |
| week_start | DATE | lunes (`CHECK EXTRACT(ISODOW FROM week_start) = 1`) |
| daily_calorie_target | INTEGER | de 1000 a 5000 (CHECK) |
| created_at | TIMESTAMP | fecha de alta |

Restricción `diet_plans_one_per_member_and_week UNIQUE (member_id, week_start)`.

## Tabla `diet_meals`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| plan_id | INTEGER | `REFERENCES diet_plans ON DELETE CASCADE` |
| day_number | INTEGER | de 1 (lunes) a 7 (domingo) (CHECK) |
| meal_type | VARCHAR(20) | `breakfast`, `morning_snack`, `lunch`, `afternoon_snack` o `dinner` (CHECK) |
| description | VARCHAR(200) | obligatorio |
| calories | INTEGER | de 0 a 3000 (CHECK) |

Restricción `diet_meals_one_per_slot UNIQUE (plan_id, day_number, meal_type)`: guardar el mismo lugar
hace `ON CONFLICT DO UPDATE`.

## Reglas: dónde se hacen cumplir

| Regla | `DietRules` | Base de datos |
|---|---|---|
| La semana empieza en lunes | `validate` | CHECK ISODOW |
| Un plan por miembro y semana | `planExists` antes de guardar | UNIQUE; el 23505 vuelve como error del campo |
| Solo miembros activos | `validate` con el miembro leído | — |
| Una comida por día y tipo | — | UNIQUE + upsert |
| Meta superada | `dailyTotals` e `isOverTarget` | — |

## Datos de ejemplo

Juan Pérez, semana del 14/12/2026, meta 2200 kcal. El lunes tiene 5 comidas (2350 kcal, supera la meta)
y el martes 3 (1550 kcal).
