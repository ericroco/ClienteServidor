# Implementation Plan: Módulo Rutinas de ejercicios

**Branch**: `feat/008-rutinas` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

## Summary

Rutinas con ejercicios por día. La pantalla de detalle (`show`) muestra un bloque por día y el
formulario para agregar ejercicios. `MemberDirectory` lee los miembros activos sin modificar el módulo
Miembros; también la usarán Dieta y Accesos.

## Constitution Check

| Principio | Cumple | Cómo |
|---|---|---|
| I. Cliente-Servidor | sí | todo HTML sale del servidor; `addExercise` y `removeExercise` son formularios POST |
| II. MVC | sí | Miembros no se modifica: la lectura de miembros activos está en `MemberDirectory` |
| III. Seguridad | sí | sentencias preparadas, salidas escapadas, POST + token, 422 |
| IV. Pruebas primero | sí | `RoutineRulesTest`, `RoutineModelTest` y `MemberDirectoryTest` antes del código |
| VII. ADR verificados | sí | auditoría estática y en vivo en verde |

## Estructura

```text
database/schema.sql                  tablas routines y routine_exercises, 2 rutinas de ejemplo
models/RoutineRules.php              normalizar y validar rutina y ejercicio
models/Routine.php                   acceso a datos con escrituras condicionadas
models/MemberDirectory.php           miembros activos (solo lectura)
controllers/RoutineController.php    index, create, store, show, edit, update, delete, addExercise, removeExercise
views/routines/                      index, create, edit, form_fields, show
```

## Modelo de datos: [data-model.md](data-model.md)
