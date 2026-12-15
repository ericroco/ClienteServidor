# Feature Specification: ADR del estilo Cliente-Servidor y su auditoría

**Feature Branch**: `feat/006-adr-auditoria`

**Created**: 2026-12-14

**Status**: Implemented

**Input**: User description: "Usar los ADR del cliente-servidor de la guía de la asignatura (batería CS,
página 34) y ejecutar un proceso de auditoría que valide si la solución cumple estrictamente con los
ADR del estilo arquitectónico. Cada incremento pasa por el pipeline."

## Clarifications

### Session 2026-12-14

- Q: ¿Qué formato llevan los ADR? → A: MADR 4.0.0 en `docs/adr/NNNN-titulo.md`, con decision log y
  Y-statements, como la batería CS de la guía.
- Q: ¿Cómo se audita? → A: con fitness functions (sección 6.7 de la guía): pruebas de arquitectura en
  PHPUnit y una auditoría en vivo sobre los dos nodos; ambas en un job bloqueante del pipeline.
- Q: ¿Qué pasa con Miembros, Clases y Pagos, que borran por GET y no tienen CSRF? → A: esta spec los
  pone en regla; si no, la auditoría no podría decir que la solución cumple.
- Q: ¿Cómo sabe la auditoría qué acción modifica datos? → A: por su nombre. Las de lectura son
  `index`, `create`, `edit`, `show` e `history`; el resto exige POST con token (ADR-0004).

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Decisiones del estilo registradas (Priority: P1)

El docente abre `docs/adr/` y encuentra las decisiones del estilo Cliente-Servidor del gimnasio,
cada una con contexto, opciones, consecuencias y cómo se verifica.

**Independent Test**: leer el decision log y comprobar que cada ADR tiene su sección «Confirmación».

**Acceptance Scenarios**:

1. **Given** `docs/adr/README.md`, **When** se lee, **Then** lista 6 ADR (uno reemplazado) con estado,
   atributos de calidad y su referencia en la batería CS.
2. **Given** cualquier ADR aceptado, **When** se lee su «Confirmación», **Then** nombra la prueba que
   lo verifica.

### User Story 2 - Auditoría automática (Priority: P1)

Cada PR corre la auditoría; si un cambio contradice un ADR, el pipeline queda en rojo con el archivo
y la línea.

**Independent Test**: `vendor/bin/phpunit --testsuite Arquitectura` y `scripts/auditar-adr.sh`.

**Acceptance Scenarios**:

1. **Given** el código del repositorio base, **When** se corre la suite, **Then** falla en los
   borrados por GET, los formularios sin token, las salidas sin escapar y las consultas con `query()`.
2. **Given** esta spec implementada, **When** se corre la auditoría en vivo, **Then** termina con
   «la solución CUMPLE los ADR».
3. **Given** un PR, **When** corre el pipeline, **Then** el job «ADR Audit» bloquea el build si falla.

### User Story 3 - Módulos del repositorio base en regla (Priority: P1)

Miembros, Clases y Pagos se usan igual que antes, pero eliminar es un formulario POST con token,
todo formulario lleva token, los errores responden 422 y todas las salidas se escapan.

**Acceptance Scenarios**:

1. **Given** el listado de miembros, **When** se pulsa «Eliminar», **Then** se envía un POST con token.
2. **Given** `GET index.php?controller=member&action=delete&id=1`, **Then** responde 405 y no borra.

## Requirements *(mandatory)*

- **FR-001**: 6 ADR en MADR 4.0.0, con un reemplazo (ADR-0003 → ADR-0004) y decision log.
- **FR-002**: una prueba de arquitectura por ADR aceptado en `tests/Architecture/`.
- **FR-003**: `scripts/auditar-adr.sh` audita en vivo IP, redes, rutas, 405, 403, 404 y 422.
- **FR-004**: job bloqueante «ADR Audit» en `ci-cd.yml`, del que depende «Build».
- **FR-005**: Miembros, Clases y Pagos cumplen ADR-0004 y ADR-0005 sin cambiar su comportamiento.

## Success Criteria *(mandatory)*

- **SC-001**: la suite «Arquitectura» y la auditoría en vivo pasan sin fallas.
- **SC-002**: las 124 pruebas anteriores siguen pasando.
