# Implementation Plan: Módulo Servicios

**Branch**: `feat/007-servicios` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

## Summary

CRUD de servicios con activar y desactivar, siguiendo el patrón de casilleros. Se agrega
`FieldRules`, con las validaciones de campo comunes que también usan los módulos 008 a 011.

## Constitution Check

| Principio | Cumple | Cómo |
|---|---|---|
| I. Cliente-Servidor | sí | HTML generado en el servidor; ruta en el mapa |
| III. Seguridad | sí | sentencias preparadas, salidas escapadas, POST + token, 422 |
| IV. Pruebas primero | sí | `FieldRulesTest`, `ServiceRulesTest` y `ServiceModelTest` antes del código |
| VII. ADR verificados | sí | la suite Arquitectura y la auditoría en vivo cubren las rutas nuevas |

## Estructura

```text
database/schema.sql                  tabla services, índice único LOWER(name), 5 servicios de ejemplo
models/FieldRules.php                validaciones de campo comunes
models/ServiceRules.php              normalizar, validar y regla de eliminación
models/Service.php                   acceso a datos
controllers/ServiceController.php    index, create, store, edit, update, toggle, delete
views/services/                      index, create, edit, form_fields
public/index.php, views/layouts/header.php
```

## Modelo de datos: [data-model.md](data-model.md)
