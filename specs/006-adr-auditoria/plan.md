# Implementation Plan: ADR del estilo Cliente-Servidor y su auditoría

**Branch**: `feat/006-adr-auditoria` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

## Summary

Registrar las decisiones del estilo en `docs/adr/` (MADR 4.0.0, batería CS de la asignatura) y
automatizar su «Confirmación» con fitness functions estáticas (PHPUnit) y en vivo (Bash sobre los dos
nodos), ambas en un job bloqueante del pipeline. Poner en regla Miembros, Clases y Pagos.

## Technical Context

PHP 8.1, PHPUnit 9 (sin dependencias nuevas: las pruebas usan `token_get_all` y reflexión), Bash con
`curl` y `docker compose`, GitHub Actions.

## Constitution Check

| Principio | Cumple | Cómo |
|---|---|---|
| I. Cliente-Servidor | sí | ADR-0001, ADR-0002 y ADR-0006 lo formalizan y se auditan |
| II. MVC sin framework | sí | sin dependencias nuevas; los módulos base se tocan porque la spec lo pide |
| III. Seguridad | sí | POST + CSRF y salidas escapadas en los módulos base |
| IV. Pruebas primero | sí | la suite se escribió antes y falló en el código base |
| V. Pipeline | sí | se agrega un check bloqueante; ninguno se debilita |
| VI. Simplicidad | sí | un archivo de prueba por ADR |
| VII. ADR verificados | sí | principio nuevo de la constitución 1.2.0 |

## Estructura

```text
docs/adr/README.md, 0001…0006-*.md
tests/Architecture/ProjectSources.php, Adr0001…Adr0006*Test.php
scripts/rutas.php, scripts/auditar-adr.sh
.github/workflows/ci-cd.yml        (job adr-audit)
controllers/{Member,Class,Payment}Controller.php, models/{Member,Class,Payment,Instructor}.php
views/{members,classes,payments}/*.php
```

## Decisiones

- **Vocabulario de acciones de lectura** (`index`, `create`, `edit`, `show`, `history`): permite
  auditar sin anotaciones si una acción debe exigir POST.
- **`InstructorController`** queda fuera de la auditoría de rutas: es el ejemplo de la guía, sin
  tabla, vistas ni entrada en el mapa, así que el `FrontController` nunca lo despacha. Su modelo sí se
  corrige porque la suite revisa todos los modelos.
