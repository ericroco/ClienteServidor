# Data Model: Accesos

## Tabla `access_visits`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| member_id | INTEGER | obligatorio; `REFERENCES members ON DELETE CASCADE` |
| checked_in_at | TIMESTAMP(0) | hora de entrada, la pone el servidor |
| checked_out_at | TIMESTAMP(0) | `NULL` mientras está dentro; no puede ser anterior a la entrada (CHECK) |

Índices:
- `access_visits_one_open_per_member UNIQUE (member_id) WHERE checked_out_at IS NULL`: un miembro no
  puede estar dentro dos veces.
- `access_visits_by_entry (checked_in_at DESC)`: historial reciente.

## Tabla `access_rejections`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| member_id | INTEGER | obligatorio; `REFERENCES members ON DELETE CASCADE` |
| attempted_at | TIMESTAMP(0) | hora del intento, la pone el servidor |
| reason | VARCHAR(20) | `inactive_member`, `no_membership` o `already_inside` (CHECK) |

## Tablas que se leen sin cambiarlas

- `members.status`: solo entra `active`.
- `payments` + `membership_types`: la membresía está vigente si algún pago con fecha de hoy o anterior
  cubre hoy (`payment_date + duration_days - 1 >= hoy`).

## Reglas: dónde se hacen cumplir

| Regla | `AccessRules` | Base de datos |
|---|---|---|
| Solo miembros activos | `rejectionReason` → `inactive_member` | — |
| Membresía vigente | `membershipIsValid` → `no_membership` | — |
| No estar dentro | `rejectionReason` → `already_inside` | índice único parcial; el 23505 se registra como rechazo |
| El rechazo queda registrado | — | `access_rejections` con CHECK de motivos |
| La salida no reabre ni cambia una visita cerrada | — | `UPDATE … WHERE checked_out_at IS NULL` |

## Datos de ejemplo

Se insertan solo si el miembro no tiene pagos (y si no hay visitas registradas), así que el script se
puede correr dos veces:

- Pagos: Juan Pérez, Mensual hace 10 días (vigente); María García, Trimestral hace 20 días (vigente);
  Carlos López, Mensual hace 45 días (vencido).
- Visitas: María y Juan ayer, cerradas; Juan dentro desde hace 40 minutos.
- Rechazo: Carlos ayer, sin membresía vigente.
