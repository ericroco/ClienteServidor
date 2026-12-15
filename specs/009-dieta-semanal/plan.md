# Implementation Plan: Módulo Dieta semanal

**Branch**: `feat/009-dieta` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

## Summary

Plan semanal por miembro con una grilla de 7 días por 5 comidas, totales diarios y aviso de meta
superada. Los cálculos (totales, grilla, rango de la semana, lunes de una fecha) están en `DietRules`,
sin base de datos, así que las vistas no crean objetos (ADR-0001).

## Constitution Check

| Principio | Cumple | Cómo |
|---|---|---|
| I. Cliente-Servidor | sí | la grilla y los totales se calculan en el servidor |
| III. Seguridad | sí | sentencias preparadas, salidas escapadas, POST + token, 422 |
| IV. Pruebas primero | sí | `DietRulesTest` y `DietPlanModelTest` antes del código |
| VII. ADR verificados | sí | auditoría estática y en vivo en verde |

## Estructura

```text
database/schema.sql                 tablas diet_plans y diet_meals, una semana de ejemplo
models/DietRules.php                validar plan y comida, totales, grilla, lunes y rango de la semana
models/DietPlan.php                 acceso a datos; saveMeal con ON CONFLICT DO UPDATE
controllers/DietController.php      index, create, store, show, saveMeal, removeMeal, delete
views/diets/                        index, create, show
```

## Modelo de datos: [data-model.md](data-model.md)
