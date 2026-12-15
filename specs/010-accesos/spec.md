# Feature Specification: Módulo Accesos · Entrada y salida del gimnasio

**Feature Branch**: `feat/010-accesos`

**Created**: 2026-12-14

**Status**: Implemented

**Input**: User description: "Módulo gestionar accesos: entrada, salida, «Dentro ahora» e historial,
sin romper el estilo Cliente-Servidor y pasando por el pipeline DevSecOps y la auditoría de ADR."

## Clarifications

### Session 2026-12-14

- Q: ¿Qué es una membresía vigente? → A: la que cubre el día de hoy. Cada pago de `payments` cubre
  desde su fecha durante los días de su tipo de membresía (`membership_types.duration_days`); un pago
  del 1 de diciembre de tipo Mensual (30 días) cubre hasta el 30 de diciembre inclusive.
- Q: ¿Qué se registra cuando se rechaza una entrada? → A: el miembro, la hora y el motivo (miembro no
  activo, sin membresía vigente o ya está dentro). Un miembro que no existe no se registra: es un
  error del formulario.
- Q: ¿Quién registra la hora? → A: el servidor, nunca el formulario.
- Q: ¿Por qué el formulario lista también a los miembros no activos? → A: en la recepción se elige a
  la persona que llega; el servidor decide si entra y deja registrado el rechazo.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Registrar la entrada (Priority: P1)

La recepción elige al miembro que llega y registra su entrada.

**Acceptance Scenarios**:

1. **Given** un miembro activo con membresía vigente que no está dentro, **When** registra su entrada,
   **Then** aparece en «Dentro ahora» con la hora de entrada.
2. **Given** un miembro sin membresía vigente, **When** registra su entrada, **Then** responde 422 con
   «Entrada rechazada para … (Sin membresía vigente)» y el rechazo queda en el historial.
3. **Given** un miembro suspendido o inactivo, **When** registra su entrada, **Then** se rechaza con
   «Miembro no activo» y queda registrado.
4. **Given** un miembro que ya está dentro, **When** registra otra entrada, **Then** se rechaza con
   «Ya está dentro» y queda registrado.

### User Story 2 - Registrar la salida y ver quién está dentro (Priority: P1)

**Acceptance Scenarios**:

1. **Given** la lista «Dentro ahora», **When** registra la salida de un miembro, **Then** deja la
   lista y su visita queda cerrada con la hora de salida.
2. **Given** una visita ya cerrada, **When** se envía otra vez su salida, **Then** avisa «El miembro
   ya había salido».

### User Story 3 - Consultar el historial (Priority: P2)

**Acceptance Scenarios**:

1. **Given** visitas y rechazos registrados, **When** abre el historial, **Then** ve las últimas 100
   visitas con entrada, salida y tiempo dentro, y los últimos 100 rechazos con su motivo.

## Edge Cases

- Dos entradas simultáneas del mismo miembro: el índice único parcial deja pasar una sola; la otra se
  registra como rechazo «Ya está dentro».
- Una salida con hora anterior a la entrada (reloj cambiado) se guarda con la hora de entrada.
- Un id de miembro vacío, no numérico o que no existe responde 422 sin registrar rechazo.

## Requirements *(mandatory)*

- **FR-001**: solo entra un miembro activo, con membresía vigente y que no esté dentro (regla
  `AccessRules::rejectionReason`; la base lo respalda con el índice único parcial
  `access_visits_one_open_per_member`).
- **FR-002**: cada rechazo se guarda en `access_rejections` con miembro, hora y motivo (`CHECK` de
  motivos).
- **FR-003**: la salida cierra la visita abierta (`checked_out_at IS NULL`) y no reabre ni cambia una
  cerrada.
- **FR-004**: `store` y `checkOut` solo por POST con token; `index` y `history` son de lectura.
- **FR-005**: las horas las pone el servidor y se muestran como `dd/mm/aaaa hh:mm`.

## Success Criteria *(mandatory)*

- **SC-001**: `AccessRulesTest`, `AccessLogModelTest` y `MemberDirectoryTest` pasan.
- **SC-002**: la auditoría de ADR sigue en «CUMPLE» con las rutas nuevas.
