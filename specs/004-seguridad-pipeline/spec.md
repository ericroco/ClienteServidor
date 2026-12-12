# Feature Specification: Seguridad y pipeline

**Feature Branch**: `feat/004-seguridad-pipeline`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "Spec 004: tener los resultados de seguridad del pipeline DevSecOps para el video, comparando el main del profesor con el módulo completo, y reforzar lo que el pipeline no ve: el router refleja la acción pedida, los errores internos se muestran al usuario, la conexión a la base muestra el error de PDO y el servidor no envía cabeceras de seguridad."

## Clarifications

### Session 2026-12-12

- Q: ¿Se corrigen los hallazgos de Miembros, Clases y Pagos? → A: no; quedan como recomendaciones en el informe (ficha 004 de `plan.md`). Se corrige lo compartido por todos: el router, la conexión, Apache y PHP.
- Q: ¿Se modifica el pipeline del profesor? → A: no; el informe explica qué pasos no detectan lo que dicen revisar y cómo arreglarlos.
- Q: ¿Qué ve el usuario ante un error interno? → A: un mensaje genérico con estado 500; el detalle queda en el log del servidor.
- Q: ¿Qué se hace con los hallazgos de la revisión de código del módulo? → A: se corrigen en esta spec, cada uno con su prueba, salvo los que dependen de un módulo del profesor, que se documentan.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Una URL manipulada no ejecuta código ni revela el servidor (Priority: P1)

Alguien abre un enlace con un script en `action` o con parámetros que no son texto.

**Why this priority**: hoy `?action=<script>alert(1)</script>` se refleja sin escapar (XSS reflejado) y `?controller[]=1` muestra un error fatal con la ruta del servidor.

**Independent Test**: abrir las dos URLs.

**Acceptance Scenarios**:

1. **Given** una acción con `<script>`, **When** se abre, **Then** responde 404 con «La página que busca no existe.» y el script no aparece en la página.
2. **Given** `controller` o `action` como arreglo, **When** se abre, **Then** responde 404 sin error fatal ni rutas.
3. **Given** `action=__construct` o un método privado o estático, **When** se abre, **Then** responde 404.

---

### User Story 2 - Un error interno no muestra detalles (Priority: P1)

**Why this priority**: hoy el router muestra el mensaje de la excepción y la conexión muestra el error de PDO con el host y el puerto.

**Independent Test**: detener la base y abrir Casilleros.

**Acceptance Scenarios**:

1. **Given** la base detenida, **When** se abre una página, **Then** responde 500 con «Ocurrió un error en el servidor. Intente de nuevo más tarde.» sin `SQLSTATE`, host ni rutas.
2. **Given** ese error, **When** se mira el log del servidor, **Then** aparece en una línea con la acción y la causa.

---

### User Story 3 - El servidor se presenta con lo mínimo y con cabeceras de seguridad (Priority: P2)

**Acceptance Scenarios**:

1. **Given** cualquier respuesta, **When** se miran las cabeceras, **Then** `Server` dice solo `Apache`, no hay `X-Powered-By` y están `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` y `Content-Security-Policy`.
2. **Given** una petición `TRACE`, **When** llega, **Then** se rechaza.

---

### User Story 4 - Informe de seguridad para el video (Priority: P1)

**Independent Test**: leer `docs/INFORME_SEGURIDAD.md`.

**Acceptance Scenarios**:

1. **Given** el informe, **When** se lee, **Then** cubre cada job y paso de `ci-cd.yml` y `security.yml` con qué revisa, el resultado en la línea base y en el módulo completo, y si cada advertencia es un riesgo real o un falso positivo.
2. **Given** el informe, **When** se lee, **Then** lista los hallazgos fuera del pipeline, cuáles se corrigieron y las recomendaciones pendientes.

### Edge Cases

- Una acción ya empezó a escribir la página y lanza una excepción: la salida parcial se descarta y se muestra solo la página de error.
- Las redirecciones y los rechazos 403/405 de `RequestGuard` siguen funcionando.
- Los formularios de Miembros y Clases confirman la eliminación con `onclick`: la política de contenido permite scripts en línea para no romperlos.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El router MUST ejecutar solo métodos públicos de instancia, con nombre de letras que empiece en minúscula, de controladores del mapa.
- **FR-002**: Una ruta desconocida o inválida MUST responder 404 con un mensaje fijo que no repite lo pedido.
- **FR-003**: Un error durante una acción MUST responder 500 con un mensaje genérico, descartar la salida parcial y registrar el detalle en una línea del log.
- **FR-004**: Un fallo de conexión a la base MUST lanzar un error genérico que conserva el de PDO como causa, sin mostrarlo.
- **FR-005**: Apache MUST enviar las cabeceras de seguridad, ocultar su versión y rechazar `TRACE`; PHP MUST no mostrar errores ni anunciarse en `X-Powered-By`.
- **FR-006**: El nodo cliente de la 003 MUST enviar `X-Content-Type-Options` en los archivos estáticos.
- **FR-007**: El repositorio MUST incluir `docs/INFORME_SEGURIDAD.md` con la línea base, la corrida final y los hallazgos.
- **FR-008**: Asignar y poner en mantenimiento MUST esperar una a la otra sobre el mismo casillero, para que nunca quede asignado y en mantenimiento a la vez.
- **FR-009**: Un texto que la base no puede guardar (UTF-8 inválido o byte nulo), una fecha con año 0000 o un parámetro de mensaje que no es texto MUST rechazarse con un mensaje, nunca con un error 500.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100 % de las URLs manipuladas de las pruebas responden 404 sin reflejar lo pedido.
- **SC-002**: Con la base detenida, ninguna página muestra `SQLSTATE`, el host ni rutas del servidor.
- **SC-003**: Las cinco cabeceras de seguridad están en todas las respuestas de la aplicación.
- **SC-004**: Todas las páginas de los cinco módulos siguen respondiendo 200.
- **SC-005**: El PR pasa el pipeline sin checks fallidos.
- **SC-006**: Los hallazgos medios y bajos de la revisión de código quedan corregidos con prueba o documentados en el informe.

## Assumptions

- Los hallazgos de Miembros, Clases y Pagos, la actualización de PHP 8.1 y PostgreSQL 14 y los cambios al pipeline quedan como recomendaciones.
