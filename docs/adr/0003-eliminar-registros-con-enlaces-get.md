---
status: superseded by ADR-0004
date: 2025-12-09
decision-makers: Equipo del repositorio base
consulted: —
informed: Estudiantes del curso
---

# ADR-0003: Eliminar registros con enlaces GET y confirmación en el navegador

> Nota de ciclo de vida. Esta decisión describe cómo nació el repositorio base (Miembros y Clases).
> Se conserva sin cambios porque explica el diseño original; fue reemplazada por
> [ADR-0004](0004-cambios-solo-por-post-con-token-csrf.md).

## Contexto y problema

La primera versión del sistema tenía que mostrar el flujo Cliente-Servidor con el mínimo de código.
Para eliminar un miembro o una clase hacía falta que el navegador avisara al servidor qué registro
borrar.

## Impulsores de la decisión

- Rapidez de implementación con HTML simple.
- Ejemplo didáctico corto para la guía del estudiante.

## Opciones consideradas

1. Enlace `<a href="index.php?controller=member&action=delete&id=N">` con `confirm()` de JavaScript.
2. Formulario `POST` con el `id` en un campo oculto.

## Resultado de la decisión

Opción elegida: **opción 1**, porque era la más corta y servía al objetivo didáctico.

### Consecuencias

- Buena: código mínimo y fácil de leer.
- Mala: cualquier GET (un rastreador, una vista previa, una imagen en otra página) puede borrar
  datos; no hay protección contra CSRF.
- Mala: la confirmación depende del cliente, que no es confiable.

### Confirmación

Prueba manual del botón «Eliminar».

## Pros y contras de las opciones

### Enlace GET

- Bueno, porque no necesita formulario.
- Malo, porque GET debe ser seguro e idempotente y aquí modifica datos.

### Formulario POST

- Bueno, porque respeta la semántica de HTTP.
- Malo, porque requiere un formulario por fila.

## Más información

- Motivo del reemplazo: al auditar el estilo Cliente-Servidor (spec 006) se exigió que ningún GET
  modifique datos y que todo cambio lleve token CSRF. Ver
  [ADR-0004](0004-cambios-solo-por-post-con-token-csrf.md).
- Uso de IA: registrado a posteriori con apoyo de Claude (asistente de IA) a partir del código del
  repositorio base.
