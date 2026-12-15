# Data Model: Servicios

## Tabla `services`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| name | VARCHAR(60) | obligatorio; único sin distinguir mayúsculas (`services_unique_name` sobre `LOWER(name)`) |
| category | VARCHAR(20) | `training`, `wellness`, `nutrition` o `evaluation` (CHECK) |
| description | TEXT | opcional; vacío se guarda como NULL |
| price | DECIMAL(10,2) | de 0 a 1000 (CHECK) |
| duration_minutes | INTEGER | de 5 a 480 (CHECK) |
| active | BOOLEAN | TRUE al crear |
| created_at | TIMESTAMP | fecha de alta |

## Reglas: dónde se hacen cumplir

| Regla | `ServiceRules` | Base de datos |
|---|---|---|
| Nombre único | `nameExists` antes de guardar | índice único; el 23505 vuelve como error del campo |
| Rangos de precio y duración | `validate` | CHECK |
| Solo se elimina un servicio inactivo | `deletionBlocker` | `DELETE … WHERE active = FALSE` |

## Datos de ejemplo

| Servicio | Categoría | Precio | Minutos | Estado |
|---|---|---|---|---|
| Entrenamiento personal | training | 15.00 | 60 | activo |
| Evaluación física | evaluation | 10.00 | 30 | activo |
| Asesoría nutricional | nutrition | 20.00 | 45 | activo |
| Sauna | wellness | 5.00 | 30 | activo |
| Masaje deportivo | wellness | 25.00 | 50 | inactivo |
