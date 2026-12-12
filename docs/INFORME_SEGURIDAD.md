# Informe de seguridad: pipeline DevSecOps y módulo de casilleros

Este informe resume los resultados de seguridad que se explican en el video. Compara dos versiones:

| Versión | Qué es | Commit |
|---|---|---|
| **Línea base** | `main` del repositorio del profesor, antes del módulo | `upstream/main` `1adcf82` |
| **Módulo completo** | specs 000 a 004 (casilleros, asignaciones, dos nodos y refuerzo) | rama `feat/004-seguridad-pipeline` |

Spec de origen: [`specs/004-seguridad-pipeline/`](../specs/004-seguridad-pipeline/spec.md).

## 1. Resumen para el video

1. **El módulo no agrega ningún hallazgo real al pipeline.** Las únicas advertencias nuevas son
   falsos positivos:
   - `exec` coincide con `$stmt->execute()`;
   - PHPCS pide namespaces, y el autoload del profesor no los usa.
2. **El pipeline tiene puntos ciegos.**
   - El paso de *prepared statements* nunca se ejecuta: `grep` falla por cómo está escrito.
   - El de salidas sin escapar marca 39 líneas que son, en su mayoría, textos fijos.
   - La búsqueda de funciones peligrosas revisa `vendor/`, con 755 coincidencias.
   - Solo bloquean tres cosas: la sintaxis, el esquema de la base y el paso de credenciales, y
     este último no detecta una clave guardada en `DB_PASS`.
   - En GitHub, tres controles dan verde sin revisar nada (sección 4.5):
     - PHPStan rechazaba `phpstan.neon`; la 004 lo corrige y ahora analiza sin errores;
     - TruffleHog revisa 0 bytes en cada PR; en local, el historial completo no tiene secretos;
     - Snyk no tiene token ni `composer.lock`.
3. **La revisión manual encontró riesgos que el pipeline no ve**, y la 004 los corrigió:
   - un XSS reflejado en el router;
   - errores internos y de PDO mostrados al usuario;
   - errores fatales con rutas del servidor;
   - versiones de Apache y PHP en las cabeceras;
   - la falta de cabeceras de seguridad.
4. **Una revisión de código independiente del módulo** encontró 6 hallazgos más, ninguno crítico
   ni alto:
   - una carrera entre asignar y poner en mantenimiento;
   - parámetros como arreglo que rompían todas las páginas;
   - textos y fechas que la base rechaza con un error 500;
   - un miembro borrado durante la asignación.

   Se corrigieron 5 y el sexto queda como decisión documentada (sección 5.1).
5. **Lo que queda pendiente está en los módulos del profesor o en la plataforma**, y se deja como
   recomendación:
   - Miembros, Clases y Pagos eliminan por GET y no tienen token CSRF;
   - no hay autenticación ni HTTPS;
   - PHP 8.1 y PostgreSQL 14 ya no tienen soporte.

## 2. Cómo se obtuvieron los resultados

- **GitHub Actions:** `ci-cd.yml` y `security.yml` corren en cada PR hacia `main`. Las corridas
  del fork se registran en la [sección 8](#8-corridas-en-github-actions).
- **Réplica local con los mismos comandos:** [`scripts/replicar-pipeline.sh`](../scripts/replicar-pipeline.sh)
  ejecuta los pasos de los dos workflows dentro de la imagen PHP 8.1 del proyecto:

  ```bash
  git -c core.autocrlf=false archive upstream/main | tar -x -C /ruta/base
  docker run --rm -v /ruta/base:/src -v "$PWD/scripts:/scripts:ro" gimnasio-app bash /scripts/replicar-pipeline.sh /src
  ```

  `core.autocrlf=false` deja los archivos con LF, como en GitHub; con CRLF PHPCS cuenta errores de
  fin de línea que en GitHub no existen. El esquema se ejecutó en una base nueva de PostgreSQL 14,
  como el job `database-tests`.
- **Revisión manual y pruebas con `curl`** contra la aplicación en ejecución, para lo que el
  pipeline no revisa (sección 5).

## 3. `ci-cd.yml`: job por job

Clasificación de cada advertencia:
- ✅ sin hallazgos;
- 🟡 falso positivo;
- 🟠 riesgo real de baja severidad;
- 🔴 riesgo real.

### Code Quality & Linting

| Paso | Qué revisa | ¿Bloquea? | Línea base | Módulo completo | Clasificación |
|---|---|---|---|---|---|
| Verificar sintaxis PHP | `php -l` en todo archivo `.php` fuera de `vendor/` | sí | 20 archivos, 0 errores | 51 archivos, 0 errores | ✅ |
| PHP_CodeSniffer (PSR-12) | estilo en `config/`, `models/`, `controllers/` y `public/index.php` | no (`\|\| true`) | 273 errores y 9 advertencias en 10 archivos | 277 errores y 11 advertencias en 20 archivos | 🟡 ver detalle |
| PHPStan nivel 5 | tipos y errores lógicos en `config/`, `models/`, `controllers/` | no (`\|\| true`) | en GitHub no analiza: «Invalid configuration». En local (1.12), sin errores | sin errores en GitHub (2.4) y en local (1.12), con `phpstan.neon` corregido | 🟠 control apagado en la base; corregido en la 004 |

**Detalle de PHPCS.** El código nuevo tiene dos tipos de aviso, y ninguno es un problema de
seguridad:
- `MissingNamespace`, uno en cada una de las 9 clases nuevas y en el rasgo `LocksLockerRow`. Es a propósito: el autoload de
  `public/index.php` busca las clases por nombre, sin namespace, igual que en los modelos del
  profesor.
- `SideEffects`, en `Locker.php` y `LockerAssignment.php`, por el `require_once` de
  `config/database.php`. Es necesario por cómo carga la base el resto del proyecto (ver
  `CLAUDE.md`).

El resto de los errores ya estaba en el código del profesor: 173 espacios al final de línea, 60
llaves de función y 9 declaraciones de clase. Con la 004 bajan algunos, porque se reescribió una
parte del router y de la conexión.

**Detalle de PHPStan.** El job instala PHPStan con `composer require --dev phpstan/phpstan`, sin
versión, así que en GitHub corre la 2.x. `phpstan.neon` traía dos opciones de la 1.x
(`checkMissingIterableValueType` y `checkGenericClassInNonGenericObjectType`) que la 2.x rechaza.
PHPStan terminaba con «Invalid configuration» antes de analizar, y `|| true` dejaba el paso en
verde. Esto pasa desde la `main` del profesor.

La 004 quita esas dos opciones. Solo actúan desde el nivel 6, así que en el nivel 5 no cambian
nada. Con el archivo corregido, PHPStan 2.4 no encuentra errores ni en la `main` del profesor ni en
el módulo completo.

### Security Analysis

| Paso | Qué revisa | ¿Bloquea? | Línea base | Módulo completo | Clasificación |
|---|---|---|---|---|---|
| `composer audit` | vulnerabilidades conocidas en las dependencias | no | sin avisos | sin avisos | ✅ |
| Funciones peligrosas | `grep` de `eval`, `exec`, `system`, `shell_exec`, `passthru` | no | 755 coincidencias: 738 en `vendor/` y 17 propias, todas `execute(` | 785: 738 en `vendor/` y 47 propias, todas `execute(` | 🟡 `exec` coincide dentro de `$stmt->execute()`; `vendor/` son herramientas de desarrollo que no se despliegan |
| Prepared statements | `grep -r "->query("` en `models/` y `controllers/` | no | **no se ejecuta** | **no se ejecuta** | 🟠 el paso está roto (ver 4.1) |
| Sanitización de salidas | `echo` con variable sin `htmlspecialchars` en `views/` | no | 39 líneas | 37: las 2 de `header.php` se escaparon al corregir H13; 0 en las vistas del módulo | 🟡 ver detalle |

**Detalle de las 39 salidas de la línea base.** Todas están en vistas del profesor:

| Tipo | Líneas | Ejemplo | Clasificación |
|---|---|---|---|
| Texto fijo según una condición | 29 | `echo isset($errors['name']) ? 'error' : ''` | 🟡 no imprime datos |
| Identificador o monto numérico de la base | 8 | `echo $member['id']`, `number_format($payment['amount'], 2)` | 🟡 enteros y decimales que pone la base |
| Mensaje elegido de un arreglo fijo | 2 | `echo $messages[$_GET['success']] ?? 'Operación exitosa'` en `header.php` | 🟡 nunca imprime el valor recibido; pero con `success[]` rompía la página (H13), y en la 004 quedaron escapadas |

Ninguna permite XSS hoy. Aun así, se recomienda escaparlas todas para que la regla no tenga
excepciones.

**Consultas con `->query(`.** La búsqueda bien escrita encuentra 5 consultas en los modelos del
profesor (`Class`, `Instructor`, `Member` y dos en `Payment`). Todas usan SQL fijo, sin datos del
usuario, así que no hay inyección. El módulo de casilleros usa solo `prepare()` con parámetros.

### Database Schema Validation

| Paso | Qué revisa | ¿Bloquea? | Línea base | Módulo completo | Clasificación |
|---|---|---|---|---|---|
| Ejecutar `schema.sql` | que el esquema cargue en PostgreSQL 14 | sí | 0 errores | 0 errores | ✅ |
| Verificar tablas creadas | al menos 4 tablas en `public` | sí | 4, justo el mínimo | 7: 6 tablas y la vista `locker_overview` | ✅ |
| Estructura de tablas | `\d` de `members`, `classes`, `payments` | sí | correcta | correcta | ✅ |
| (prueba extra) ejecutar el esquema dos veces | idempotencia | — | las clases pasan de 3 a 6 | casilleros y asignaciones no se duplican; las clases sí | 🟠 recomendación R6 |

### Unit Tests

| Paso | Qué revisa | ¿Bloquea? | Línea base | Módulo completo | Clasificación |
|---|---|---|---|---|---|
| PHPUnit con cobertura | pruebas del proyecto | no (`\|\| true`) | «No se encontró configuración de PHPUnit, saltando pruebas» | 124 pruebas, 0 fallos; 22 de integración y de concurrencia se saltan porque el job no tiene base | ✅ |

Con la base disponible (entorno Docker) pasan las 124 pruebas. Cobertura medida con PCOV:

| Clase del módulo | Líneas cubiertas |
|---|---|
| `LockerRules`, `LockerAssignmentRules`, `LockerAssignment`, `FrontController` | 100 % |
| `Locker` | 93 % |
| `CsrfToken` | 58 % (el resto abre la sesión de PHP) |
| `RequestGuard` | 37 % (el resto envía la respuesta y termina el proceso) |
| `LockerController`, `LockerAssignmentController` | 0 %: escriben la página y terminan con `exit`, así que se verifican con los recorridos `curl` de cada `quickstart.md` |

### Dependency Check, Build y Notification

| Job · paso | Qué revisa | ¿Bloquea? | Resultado en las dos versiones | Clasificación |
|---|---|---|---|---|
| Dependency Check | que exista `composer.json` y la versión de PHP | no | correcto | ✅ |
| Build · estructura | que existan `config/`, `models/`, `controllers/`, `views/`, `public/` y `public/index.php` | sí, si fallan los jobs anteriores | correcta | ✅ |
| Build · reporte | cuenta los archivos PHP y sube `build-report` | no | 20 en la línea base; 51 en el módulo completo | ✅ |
| Notification | resumen del pipeline | no | imprime ✅ fijos aunque otro job falle | 🟠 ver 4.4 |

## 4. `security.yml` y problemas del propio pipeline

### `security.yml` · Deep Security Analysis

| Paso | Qué revisa | ¿Bloquea? | Resultado | Clasificación |
|---|---|---|---|---|
| Snyk | vulnerabilidades en dependencias con severidad alta | no | no revisa nada: «No supported files found», porque `composer.lock` está en `.gitignore`; además, el fork no tiene el secreto `SNYK_TOKEN` | 🟠 control apagado, ver 4.5 |
| TruffleHog | secretos en los commits entre `main` y el PR | no | en GitHub revisa 0 bytes en cada PR (ver 4.5). En local, todo el historial: 386 fragmentos, 0 secretos | 🟠 control apagado en GitHub; ✅ en local |
| `composer audit --format=json` | dependencias | no | sin avisos | ✅ |
| Credenciales en `config/` | `grep "password.*=.*['\"]..."` | **sí** | 0 coincidencias en las dos versiones | ✅, pero ver 4.3 |
| Reporte | `security-report.md` | no | se genera con ✅ fijos | 🟠 ver 4.4 |

`deploy.yml` corre al fusionar en `main`: empaqueta la aplicación como artifact y no usa secretos.

### 4.1 El paso de prepared statements nunca revisa nada

`grep -r "->query(" ...` empieza con `-`, así que `grep` toma el patrón como opciones. Responde
`invalid option -- '>'` y termina con código 2. Como el comando está en un
`if grep ... | grep -v "prepare"`, el `if` mira solo el segundo `grep`, que no recibe nada. El paso
da verde siempre, haya o no consultas sin preparar.

Corrección propuesta: `grep -rn --include="*.php" -e '->query(' models/ controllers/`.

### 4.2 Búsquedas que generan ruido

- **Sanitización.** Dentro de comillas dobles, `\$` llega a `grep` como `$`, que en una expresión
  regular significa «fin de línea». El paso marca todo `echo` sin `htmlspecialchars`, aunque imprima
  un texto fijo: así salen 29 de las 39 líneas.
- **Funciones peligrosas.** El job corre `composer install` antes del `grep` y busca en `.`, así
  que revisa `vendor/`. Además, `exec` coincide dentro de `execute`. Se propone excluir `vendor/` y
  buscar llamadas exactas: `grep -rnE --include="*.php" --exclude-dir=vendor '\b(eval|exec|system|shell_exec|passthru)\s*\('`.

### 4.3 El paso de credenciales, el único de seguridad que bloquea, tiene huecos

- Solo busca la palabra `password` en minúsculas: `private const DB_PASS = 'secreto';` pasa sin
  aviso.
- Solo mira `config/`.

TruffleHog debería cubrir parte de esto, pero no bloquea (`continue-on-error`) y en los PR no revisa nada (4.5).

### 4.4 Qué hace que un PR quede en rojo

Solo tres cosas:
- un error de sintaxis;
- un esquema que no carga;
- el `grep` de credenciales.

PHPCS, PHPStan, las búsquedas de seguridad y PHPUnit terminan en `|| true` o
`continue-on-error`. El job `notify` y los reportes imprimen ✅ fijos aunque algo haya fallado. Por
eso este informe lee el log de cada paso en lugar del color del check.

### 4.5 Controles que en GitHub dan verde sin revisar nada

Leer los logs de las corridas reales (sección 8) mostró tres controles apagados que la réplica
local no podía ver:

| Control | Qué dice el log | Por qué | Qué se hizo |
|---|---|---|---|
| PHPStan | `Invalid configuration: Unexpected item 'parameters › checkMissingIterableValueType'` | el job instala PHPStan 2.x y `phpstan.neon` tenía opciones de la 1.x | la 004 corrige `phpstan.neon`; en los PR #11 y #12 PHPStan analiza y no encuentra errores |
| TruffleHog | `unable to resolve ref: no base refs succeeded for base: "main"` y `"chunks": 0, "bytes": 0` | `actions/checkout` trae un solo commit (`fetch-depth: 1`), así que la rama `main` que usa como base no existe | se corrió la misma herramienta en local sobre todo el historial, con `--no-verification`: 386 fragmentos, 853 KB, 0 secretos. Corrección propuesta en R2 |
| Snyk | `No supported files found (SNYK-CLI-0008)` | para PHP necesita `composer.lock`, que está en `.gitignore`; tampoco hay `SNYK_TOKEN` | `composer audit` revisa las mismas dependencias y no tiene avisos. Corrección propuesta en R2 |

El cambio en TruffleHog y Snyk sería en `security.yml`, que es el instrumento de evaluación del
profesor, así que queda como recomendación. `phpstan.neon` es configuración del proyecto, y
corregirlo hace que el pipeline revise más, no menos.

## 5. Hallazgos fuera del pipeline

Pruebas manuales con `curl` contra la aplicación. Los de severidad alta y media que dependen del
código compartido se corrigieron en la 004.

| # | Hallazgo | Severidad | Evidencia en la línea base | Estado |
|---|---|---|---|---|
| H1 | **XSS reflejado en el router** | Alta | `?controller=member&action=<script>alert(1)</script>` devuelve `Acción no encontrada: <script>alert(1)</script>` sin escapar | ✅ corregido: 404 con un mensaje fijo |
| H2 | **Errores fatales con rutas y traza** | Media | `?controller[]=1` muestra `Fatal error: Uncaught TypeError ... in /var/www/html/public/index.php:51` y la traza (`display_errors` está en `1` en la imagen) | ✅ corregido: 404; `display_errors=Off` |
| H3 | **Mensajes internos al usuario** | Media | el router imprime `$e->getMessage()`; la conexión imprime el error de PDO con el host y el puerto | ✅ corregido: 500 genérico; el detalle va al log |
| H4 | **Métodos que no son acciones se pueden invocar** | Baja | `method_exists` acepta `?action=__construct` y métodos privados | ✅ corregido: solo métodos públicos de instancia con nombre válido |
| H5 | **Versiones en las cabeceras** | Baja | `Server: Apache/2.4.65 (Debian)` y `X-Powered-By: PHP/8.1.34` | ✅ corregido: `Server: Apache`, sin `X-Powered-By` |
| H6 | **Sin cabeceras de seguridad** | Media | sin `X-Frame-Options` (la página se puede mostrar dentro de otra), sin `nosniff` y sin política de contenido | ✅ corregido: 5 cabeceras en Apache; `nosniff` también en el nodo cliente |
| H7 | **Eliminar por GET sin token** en Miembros, Clases y Pagos | Alta | `<a href="...action=delete&id=...">` y `delete()` lee `$_GET['id']`: una imagen en otra página puede borrar registros (CSRF) | ⏳ recomendación R1 |
| H8 | **Formularios sin token CSRF** en Miembros, Clases y Pagos | Media | `store` y `update` aceptan cualquier POST | ⏳ recomendación R1 |
| H9 | **Sin autenticación** | Alta en producción | cualquiera que llegue al servidor puede administrar | ⏳ recomendación R3 (fuera del alcance de la consigna) |
| H10 | **Sin HTTPS** | Media | los dos nodos hablan por HTTP | ⏳ recomendación R4 |
| H11 | **PHP 8.1 y PostgreSQL 14 sin soporte** | Media | el soporte de seguridad de PHP 8.1 terminó el 31/12/2025 y el de PostgreSQL 14 en noviembre de 2026 | ⏳ recomendación R5 |
| H12 | **Las clases de ejemplo se duplican** al ejecutar `schema.sql` otra vez | Baja | 3 clases pasan a 6 | ⏳ recomendación R6 |

`TRACE` ya estaba deshabilitado en la imagen (`TraceEnable Off`); la 004 lo deja explícito.

### 5.1 Hallazgos de la revisión de código del módulo

Una revisión independiente leyó todo el código nuevo (specs 000 a 005) buscando inyecciones, CSRF,
carreras, validación y manejo de errores. No encontró problemas críticos ni altos. Cada hallazgo
se confirmó antes de corregirlo, y cada corrección tiene su prueba:

| # | Hallazgo | Severidad | Escenario | Estado |
|---|---|---|---|---|
| H13 | **Un parámetro como arreglo rompía todas las páginas** | Media | `?success[]=x` o `?error[]=x` daban 500 y una página cortada, incluso la de error, porque `header.php` usaba el arreglo como índice | ✅ `is_string` antes de buscar el mensaje: 200 y página completa |
| H14 | **Carrera entre asignar y poner en mantenimiento** | Media | dos peticiones a la vez podían dejar un casillero asignado y en mantenimiento, con el ocupante oculto en la lista | ✅ las dos operaciones bloquean la fila del casillero (`SELECT ... FOR UPDATE`) dentro de una transacción; `LockerConcurrencyTest` comprueba que una espera a la otra |
| H15 | **Año 0000 en la fecha** | Baja | `assigned_on=0000-01-01` pasaba la validación y la base respondía con error 500 | ✅ «Escriba una fecha válida» (422) |
| H16 | **Textos que la base no guarda** | Baja | una ubicación o unas notas con UTF-8 inválido o un byte nulo daban 500 | ✅ «Escriba el texto sin caracteres inválidos» (422) |
| H17 | **Miembro borrado durante la asignación** | Baja | si el miembro se borra entre la validación y el `INSERT`, la clave foránea daba 500 | ✅ se muestra el mensaje de cambio simultáneo |
| H18 | **Borrar un miembro borra su historial de casilleros** | Baja | `member_id ... ON DELETE CASCADE` | ⏳ decisión de la spec 000: el borrado de Miembros del profesor no maneja errores de clave foránea. Recomendación R8 |

### Cambios de la 004

| Archivo | Cambio | Corrige |
|---|---|---|
| `controllers/FrontController.php` | resuelve la ruta y ejecuta solo métodos públicos de instancia con nombre `^[a-z][A-Za-z]*$`; si la ruta no existe, 404 con texto fijo; ante cualquier `Throwable`, 500 genérico y el detalle en una línea del log | H1, H2, H3, H4 |
| `public/index.php` | usa `FrontController`, descarta con `ob_start()` la salida parcial y muestra la página de error común | H1, H3 |
| `config/database.php` | `RuntimeException('No se pudo conectar con la base de datos.')` con el error de PDO como causa, en lugar de `die()` | H3 |
| `docker/php/vhost.conf` y `Dockerfile` | `mod_headers`, `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`, `Options -Indexes` | H5, H6 |
| `docker/php/gimnasio.ini` | `expose_php`, `display_errors` y `display_startup_errors` apagados; `log_errors` encendido | H2, H5 |
| `docker/cliente/default.conf.template` | `nosniff` en los archivos estáticos del nodo cliente | H6 |
| `phpstan.neon` | sin las dos opciones de PHPStan 1.x que la 2.x rechaza, para que el análisis estático corra en GitHub | 4.5 |
| `views/layouts/header.php` | el mensaje se busca solo si el parámetro es texto, y se escapa | H13 |
| `models/LocksLockerRow.php`, `Locker.php`, `LockerAssignment.php` | bloqueo de la fila del casillero al asignar y al poner mantenimiento; la violación de clave foránea se trata como cambio simultáneo | H14, H17 |
| `models/LockerRules.php`, `LockerAssignmentRules.php` | textos en UTF-8 válido y sin bytes nulos; años desde el 1 | H15, H16 |

La política de contenido permite scripts en línea (`'unsafe-inline'`) porque Miembros y Clases
confirman la eliminación con `onclick`. Aun así impide:
- cargar scripts de otros sitios;
- usar objetos;
- cambiar el `<base>`;
- enviar formularios a otros sitios;
- mostrar la página dentro de otra.

### Evidencia después de la 004

| Prueba | Resultado |
|---|---|
| `?action=<script>alert(1)</script>` | `404` «La página que busca no existe.», sin el script |
| `?controller[]=1` | `404`, sin «Fatal error» ni rutas |
| `?action=__construct` | `404` |
| Casilleros con la base detenida | `500` «Ocurrió un error en el servidor. Intente de nuevo más tarde.». En el log: `Error en LockerController::index \| RuntimeException: No se pudo conectar con la base de datos. ... \| causado por PDOException: SQLSTATE[08006] ...` |
| Cabeceras | `Server: Apache`, sin `X-Powered-By`, con las 5 cabeceras de seguridad |
| `TRACE /` | `405` |
| `?success[]=x` y `?error[]=x` | `200` y `404` con la página completa |
| `assigned_on=0000-01-01` y una ubicación con `\xff` | `422` con el mensaje del campo |
| Miembros, Clases, Pagos, Casilleros y Asignaciones | `200` |

## 6. Controles de seguridad del módulo de casilleros

| Control | Dónde | Cómo se verificó |
|---|---|---|
| Consultas preparadas con parámetros, sin `->query(` | `models/Locker.php`, `models/LockerAssignment.php` | búsqueda sin coincidencias; pruebas de integración |
| `htmlspecialchars` en toda salida | `views/lockers/`, `views/locker_assignments/` | 0 salidas sin escapar; una ubicación con `<script>` se muestra escapada |
| Solo POST y token CSRF por sesión, comparado con `hash_equals` | `CsrfToken`, `RequestGuard` | GET → 405, sin token o con token falso → 403 (pruebas y `curl`) |
| Validación en el servidor con mensajes por campo | `LockerRules`, `LockerAssignmentRules` | 60 pruebas unitarias |
| Escrituras condicionales y bloqueo de la fila del casillero contra cambios simultáneos | `UPDATE ... WHERE NOT EXISTS`, `INSERT ... SELECT ... WHERE`, `SELECT ... FOR UPDATE` | pruebas de integración y `LockerConcurrencyTest` |
| Reglas también en la base | índices únicos parciales, `CHECK`, `ON DELETE RESTRICT` | spec 000 |
| Cookie de sesión `HttpOnly`, `SameSite=Lax`, modo estricto | `CsrfToken::fromSession()` | revisión del código |
| Sin credenciales en el código | `Database::connectionSettings()` y `.env` fuera de git | paso de credenciales y TruffleHog |
| Base solo accesible desde el servidor | red interna `gimnasio-red-datos` (spec 003) | `nc` desde el nodo cliente no llega |

## 7. Recomendaciones

| # | Recomendación | Para |
|---|---|---|
| R1 | Pasar las eliminaciones de Miembros, Clases y Pagos a POST con token, reutilizando `CsrfToken` y `RequestGuard` | H7, H8 |
| R2 | Arreglar el pipeline: el `grep` de `->query(` con `-e`, excluir `vendor/`, buscar llamadas exactas, ampliar el paso de credenciales (`DB_PASS`, `secret`, `token`, todo el repositorio), quitar `\|\| true` de PHPUnit, `fetch-depth: 0` en el checkout de `security.yml` para que TruffleHog tenga la rama base, subir `composer.lock` y configurar `SNYK_TOKEN` | sección 4 |
| R3 | Agregar inicio de sesión para el personal del gimnasio y roles | H9 |
| R4 | Certificado TLS en el nodo cliente (Nginx) y `Strict-Transport-Security` | H10 |
| R5 | Actualizar a PHP 8.3 o superior y a PostgreSQL 16 o superior | H11 |
| R6 | Hacer idempotente la carga de clases de ejemplo (`WHERE NOT EXISTS`, como en los casilleros) | H12 |
| R7 | Llevar los `onclick` y `onsubmit` a `main.js` para quitar `'unsafe-inline'` de la política de contenido | H6 |
| R8 | Conservar el historial al borrar un miembro: baja lógica de miembros, o `ON DELETE RESTRICT` con un mensaje en el borrado de Miembros | H18 |

## 8. Corridas en GitHub Actions

Las Actions del fork se habilitaron el 2026-12-12. Cada PR se cerró y se volvió a abrir para que
corrieran `ci-cd.yml` y `security.yml`. Las cifras salen del log de cada paso, no del color del
check (sección 4.4).

| PR | Spec | `ci-cd.yml` | `security.yml` | `php -l` | PHPCS | PHPStan | Funciones peligrosas (propias) | Salidas marcadas | Esquema | PHPUnit |
|---|---|---|---|---|---|---|---|---|---|---|
| [#7](https://github.com/ericroco/ClienteServidor/pull/7) | 000 | [✅ 49035537145](https://github.com/ericroco/ClienteServidor/actions/runs/49035537145) | [✅ 49035537161](https://github.com/ericroco/ClienteServidor/actions/runs/49035537161) | 22, 0 errores | 272 / 9 en 10 archivos | no analiza | 755 (17) | 39 | 7 | 3 pruebas |
| [#8](https://github.com/ericroco/ClienteServidor/pull/8) | 001 | [✅ 49035539192](https://github.com/ericroco/ClienteServidor/actions/runs/49035539192) | [✅ 49035539649](https://github.com/ericroco/ClienteServidor/actions/runs/49035539649) | 38, 0 errores | 277 / 10 en 15 archivos | no analiza | 768 (30) | 39 | 7 | 64 pruebas, 9 saltadas |
| [#9](https://github.com/ericroco/ClienteServidor/pull/9) | 002 | [✅ 49035544279](https://github.com/ericroco/ClienteServidor/actions/runs/49035544279) | [✅ 49035544264](https://github.com/ericroco/ClienteServidor/actions/runs/49035544264) | 46, 0 errores | 280 / 11 en 18 archivos | no analiza | 778 (40) | 39 | 7 | 98 pruebas, 19 saltadas |
| [#10](https://github.com/ericroco/ClienteServidor/pull/10) | 003 | [✅ 49035549328](https://github.com/ericroco/ClienteServidor/actions/runs/49035549328) | [✅ 49035549256](https://github.com/ericroco/ClienteServidor/actions/runs/49035549256) | 46, 0 errores | 280 / 11 en 18 archivos | no analiza | 778 (40) | 39 | 7 | 98 pruebas, 19 saltadas |
| [#11](https://github.com/ericroco/ClienteServidor/pull/11) | 004 | [✅ 49036663626](https://github.com/ericroco/ClienteServidor/actions/runs/49036663626) | [✅ 49036663642](https://github.com/ericroco/ClienteServidor/actions/runs/49036663642) | 51, 0 errores | 277 / 11 en 20 archivos | **sin errores** | 785 (47) | 37 | 7 | 124 pruebas, 22 saltadas |
| [#12](https://github.com/ericroco/ClienteServidor/pull/12) | 005 | [✅ 49036673842](https://github.com/ericroco/ClienteServidor/actions/runs/49036673842) | [✅ 49036673806](https://github.com/ericroco/ClienteServidor/actions/runs/49036673806) | 51, 0 errores | 277 / 11 en 20 archivos | **sin errores** | 785 (47) | 37 | 7 | 124 pruebas, 22 saltadas |

Cómo leer la tabla:
- **PHPCS:** errores / advertencias. Lo nuevo de cada spec es `MissingNamespace` y `SideEffects`
  (sección 3).
- **PHPStan:** en los PR #7 a #10 termina con «Invalid configuration» (sección 4.5). La primera
  corrida del PR #11 ([49035553645](https://github.com/ericroco/ClienteServidor/actions/runs/49035553645)) también; desde el commit que corrige
  `phpstan.neon` analiza y no encuentra errores.
- **Funciones peligrosas:** entre paréntesis, las coincidencias fuera de `vendor/`. En las 8
  corridas, todas son `execute(`.
- **Esquema:** tablas y vistas que encuentra el job `database-tests` después de cargar
  `database/schema.sql`.
- **PHPUnit:** las saltadas son las de integración y concurrencia, porque el job de pruebas no
  tiene base de datos. En local, con la base, pasan las 124.
- **En las 12 corridas de `security.yml`:**
  - el paso de credenciales no encuentra nada;
  - `composer audit` no tiene avisos;
  - Snyk responde «No supported files found»;
  - TruffleHog revisa 0 bytes (sección 4.5).
- **El paso de prepared statements** termina con `grep: invalid option -- '>'` en todas las
  corridas (sección 4.1).

Los commits posteriores solo cambian documentos. Sus corridas también terminan en verde, y se
comprobó con `gh pr checks` antes de fusionar.
