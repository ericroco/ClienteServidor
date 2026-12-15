# Data Model: módulo de casilleros

Contrato de datos entre la 000 y las specs 001 (CRUD de casilleros) y 002 (asignación a
miembros). Está en `database/schema.sql`. Si una spec necesita cambiarlo, lo cambia en su PR
y lo anota aquí.

## Tabla `lockers` (casilleros)

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | `SERIAL` | clave primaria |
| `code` | `VARCHAR(10)` | obligatorio, único; formato visible `A-01` |
| `location` | `VARCHAR(50)` | obligatorio; por ejemplo «Vestidor hombres» |
| `size` | `VARCHAR(10)` | obligatorio, `small`, `medium` o `large`; por defecto `medium` |
| `monthly_fee` | `DECIMAL(10,2)` | obligatorio, `>= 0`; por defecto `0` |
| `under_maintenance` | `BOOLEAN` | obligatorio; por defecto `FALSE` |
| `notes` | `TEXT` | opcional |
| `created_at` | `TIMESTAMP` | por defecto la fecha y hora actuales |

Etiquetas en la interfaz: `small` → Pequeño, `medium` → Mediano, `large` → Grande.

## Tabla `locker_assignments` (asignaciones)

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | `SERIAL` | clave primaria |
| `locker_id` | `INTEGER` | obligatorio; `REFERENCES lockers(id) ON DELETE RESTRICT` |
| `member_id` | `INTEGER` | obligatorio; `REFERENCES members(id) ON DELETE CASCADE` |
| `assigned_on` | `DATE` | obligatorio; por defecto la fecha actual |
| `expires_on` | `DATE` | opcional; `>= assigned_on` |
| `released_on` | `DATE` | opcional; `>= assigned_on`; `NULL` = asignación activa |
| `notes` | `TEXT` | opcional |
| `created_at` | `TIMESTAMP` | por defecto la fecha y hora actuales |

Índices únicos parciales (solo sobre asignaciones activas, `released_on IS NULL`):
- `locker_assignments_one_active_per_locker` sobre `locker_id`;
- `locker_assignments_one_active_per_member` sobre `member_id`.

## Vista `locker_overview`

Una fila por casillero, con su asignación activa si la tiene.

| Columna | Origen |
|---|---|
| `id`, `code`, `location`, `size`, `monthly_fee`, `under_maintenance`, `notes`, `created_at` | `lockers` |
| `assignment_id`, `member_id`, `assigned_on`, `expires_on` | asignación activa (o `NULL`) |
| `member_name` | `members.name` del miembro de la asignación activa (o `NULL`) |
| `state` | `maintenance` si `under_maintenance`; si no, `occupied` si hay asignación activa; si no, `available` |

Etiquetas en la interfaz: `available` → Disponible, `occupied` → Ocupado, `maintenance` → En
mantenimiento.

La vista se crea con `CREATE OR REPLACE VIEW`, que solo permite agregar columnas al final. Si una
spec necesita quitar, renombrar o reordenar columnas, pone `DROP VIEW IF EXISTS locker_overview;`
antes del `CREATE` en `schema.sql`.

## Estados y transiciones del casillero

```text
              asignar (002)                     liberar (002)
 Disponible ───────────────────► Ocupado ───────────────────► Disponible

 Disponible ◄────────────────► En mantenimiento
       marcar / desmarcar mantenimiento (001)
```

## Reglas: dónde se hacen cumplir

| Regla | Base de datos (000) | Aplicación |
|---|---|---|
| Código de casillero único | `UNIQUE` | 001 valida y muestra el error en el campo |
| Tamaño válido y cuota no negativa | `CHECK` | 001 valida |
| Un casillero tiene a lo sumo una asignación activa | índice único parcial | 002 valida antes de asignar |
| Un miembro tiene a lo sumo un casillero activo | índice único parcial | 002 valida antes de asignar |
| Fechas coherentes | `CHECK` | 002 valida |
| No asignar un casillero en mantenimiento | — | 002 |
| No marcar en mantenimiento un casillero ocupado | — | 001 |
| No eliminar un casillero con asignaciones (activas o historial) | `ON DELETE RESTRICT` | 001 avisa antes de intentarlo |
| Al eliminar un miembro, el casillero queda libre | `ON DELETE CASCADE` | — |

## Datos de ejemplo

| Código | Ubicación | Tamaño | Cuota | Estado |
|---|---|---|---|---|
| A-01 | Vestidor hombres | medium | 5.00 | disponible |
| A-02 | Vestidor hombres | medium | 5.00 | ocupado por Juan Pérez |
| A-03 | Vestidor hombres | large | 8.00 | disponible |
| B-01 | Vestidor mujeres | medium | 5.00 | disponible |
| B-02 | Vestidor mujeres | small | 3.00 | en mantenimiento |
| B-03 | Vestidor mujeres | large | 8.00 | disponible |

## Consultas de referencia para 001 y 002

Todas con sentencias preparadas (constitución III):

```sql
SELECT * FROM locker_overview ORDER BY code;
SELECT * FROM locker_overview WHERE id = :id;
SELECT COUNT(*) FROM locker_assignments WHERE locker_id = :locker_id;
INSERT INTO locker_assignments (locker_id, member_id, assigned_on, expires_on, notes)
VALUES (:locker_id, :member_id, :assigned_on, :expires_on, :notes);
UPDATE locker_assignments SET released_on = :released_on WHERE id = :id AND released_on IS NULL;
SELECT a.*, l.code FROM locker_assignments a JOIN lockers l ON l.id = a.locker_id
WHERE a.member_id = :member_id ORDER BY a.assigned_on DESC;
```

## Módulos del taller

Cada módulo nuevo documenta su modelo de datos en su spec:

- Servicios: [`specs/007-servicios/data-model.md`](../007-servicios/data-model.md)
- Rutinas de ejercicios: [`specs/008-rutinas/data-model.md`](../008-rutinas/data-model.md)
- Dieta semanal: [`specs/009-dieta-semanal/data-model.md`](../009-dieta-semanal/data-model.md)
- Accesos: [`specs/010-accesos/data-model.md`](../010-accesos/data-model.md)
- Productos: [`specs/011-productos/data-model.md`](../011-productos/data-model.md)
