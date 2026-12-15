---
status: accepted
date: 2026-12-14
decision-makers: Erick Rodas
consulted: Docente de Arquitectura de Software (consigna del taller y batería CS)
informed: Compañeros del curso
supersedes: ADR-0003
---

# ADR-0004: Todo cambio de datos va por POST con un token CSRF guardado en la sesión del servidor

## Contexto y problema

[ADR-0003](0003-eliminar-registros-con-enlaces-get.md) dejaba borrar registros con un enlace GET.
Con diez módulos, muchas acciones modifican datos: crear, editar, eliminar, asignar, liberar,
registrar entradas, mover stock. Hay que decidir cómo pide el cliente un cambio para que un GET
casual o una página ajena no puedan modificar datos, y dónde se guarda el estado necesario para
comprobarlo. Combina las decisiones «contrato» (CS-002) y «estado de la sesión» (CS-003 y CS-004) de
la batería.

## Impulsores de la decisión

- Seguridad: impedir CSRF y cambios por GET (OWASP A01).
- Semántica HTTP: GET seguro e idempotente; POST para lo que cambia.
- Simplicidad: un solo nodo servidor atiende todas las peticiones (ver
  [ADR-0006](0006-despliegue-en-dos-nodos-con-ip-propia.md)).
- Verificabilidad: poder saber, por el nombre de la acción, si debe exigir POST.

## Opciones consideradas

1. POST obligatorio y token CSRF sincronizado guardado en la sesión PHP del servidor (cookie
   `HttpOnly`, `SameSite=Lax`, modo estricto).
2. POST obligatorio con token firmado sin estado (cookie doble con HMAC), sin sesión en el servidor.
3. Mantener GET para eliminar y confiar en `confirm()` del navegador (ADR-0003).

## Resultado de la decisión

Opción elegida: **opción 1**. Las acciones de lectura se llaman solo `index`, `create`, `edit`,
`show` o `history`; cualquier otra acción pública modifica datos y su primera instrucción es
`RequestGuard::requirePostWithValidToken()`, que responde 405 a un GET y 403 a un POST sin token
válido. Todo formulario POST incluye `views/partials/csrf_field.php`. La sesión solo guarda el token:
el servidor no recuerda nada más del usuario. La opción 2 también es válida, pero exige manejar claves
de firma y no aporta nada con un único nodo servidor. La opción 3 se descarta por insegura.

### Consecuencias

- Buena: ningún enlace, rastreador ni página externa puede modificar datos.
- Buena: el nombre de la acción dice si es de lectura o de escritura, y eso se audita.
- Mala: el servidor guarda estado de sesión; si se replica detrás de un balanceador, hace falta
  afinidad o un almacén de sesión compartido.
- Mala: cada botón que modifica es un formulario, lo que alarga las vistas.

### Confirmación

Fitness functions en `tests/Architecture/Adr0004PostConTokenCsrfTest.php`:

- toda acción pública que no es de lectura empieza con `RequestGuard::requirePostWithValidToken()`;
- las acciones de lectura no leen `$_POST`;
- todo formulario POST lleva el token y ningún enlace apunta a una acción que modifica;
- la cookie de sesión es `HttpOnly` y `SameSite`, y el token se compara con `hash_equals`.

En vivo, `scripts/auditar-adr.sh` recorre todas las acciones que modifican (`scripts/rutas.php`) y
comprueba 405 con GET y 403 con POST sin token.

## Pros y contras de las opciones

### Token en la sesión del servidor

- Bueno, porque es el patrón estándar y lo soporta PHP sin dependencias.
- Malo, porque ata la sesión a un nodo servidor.

### Token firmado sin estado

- Bueno, porque permite replicar el servidor sin afinidad.
- Malo, porque hay que generar, guardar y rotar la clave de firma.

### GET con confirmación en el navegador

- Bueno, porque es lo más corto.
- Malo, porque el cliente no es confiable y GET no debe modificar.

## Más información

- Reemplaza a [ADR-0003](0003-eliminar-registros-con-enlaces-get.md). Relacionado con CS-003 y CS-004
  de la batería.
- Vistas 4+1 afectadas: lógica y procesos.
- Revisar si el nodo servidor se replica: entonces reemplazar este ADR por uno con almacén de sesión
  compartido o token sin estado.
- Revisión: autorrevisión con la lista §7.3; queda pendiente la revisión por un par.
- Uso de IA: redactado con apoyo de Claude (asistente de IA); la decisión y su responsabilidad son del
  autor.
