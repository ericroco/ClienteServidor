# Implementation Plan: Módulo Accesos

**Branch**: `feat/010-accesos` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

## Summary

Recepción del gimnasio: registrar la entrada de un miembro, su salida, ver quién está «Dentro ahora» y
consultar el historial de visitas y rechazos. La decisión de dejar entrar está en
`AccessRules::rejectionReason`, sin base de datos: recibe el miembro, la fecha hasta la que cubre su
último pago, si está dentro y la fecha de hoy. El modelo solo trae esos datos y guarda el resultado.

## Constitution Check

| Principio | Cumple | Cómo |
|---|---|---|
| I. Cliente-Servidor | sí | el servidor decide la entrada, pone la hora y calcula el tiempo dentro |
| II. MVC sin framework | sí | tabla, modelo, controlador, vistas, mapa y menú; Pagos y Miembros solo se leen |
| III. Seguridad | sí | sentencias preparadas, salidas escapadas, POST + token, 422 |
| IV. Pruebas primero | sí | `AccessRulesTest` y `AccessLogModelTest` antes del código |
| VII. ADR verificados | sí | auditoría estática y en vivo en verde |

## Decisiones

- **Membresía vigente sin tocar Pagos:** se lee `payments` con `membership_types`; la cobertura de un
  pago es `payment_date + duration_days - 1`. Los pagos con fecha futura no cuentan.
- **Horas desde PHP:** la base corre en UTC y PHP en `America/Guayaquil` (`docker/php/gimnasio.ini`);
  el controlador pasa la hora como parámetro para que entrada, salida y tiempo dentro usen el mismo
  reloj. Los datos de ejemplo usan `now() AT TIME ZONE 'America/Guayaquil'` por la misma razón.
- **Dos tablas:** `access_visits` (entrada y salida) y `access_rejections` (intentos rechazados). Así
  «Dentro ahora» es una consulta simple y un rechazo nunca ocupa el índice de visitas abiertas.
- **Datos de ejemplo:** tres pagos (dos vigentes y uno vencido) para demostrar los dos caminos.

## Estructura

```text
database/schema.sql                 tablas access_visits y access_rejections, pagos y visitas de ejemplo
models/AccessRules.php              validar, motivo de rechazo, membresía vigente, tiempo dentro, horas
models/AccessLog.php                visitas abiertas, cobertura de pagos, entrada, salida, rechazos
models/MemberDirectory.php          all(): todos los miembros con su estado para la recepción
controllers/AccessController.php    index, store, checkOut, history
views/accesses/                     index (entrada y «Dentro ahora») e history
```

## Modelo de datos: [data-model.md](data-model.md)
