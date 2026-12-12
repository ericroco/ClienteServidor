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
3. **La revisión manual encontró riesgos que el pipeline no ve**, y la 004 los corrigió:
   - un XSS reflejado en el router;
   - errores internos y de PDO mostrados al usuario;
   - errores fatales con rutas del servidor;
   - versiones de Apache y PHP en las cabeceras;
   - la falta de cabeceras de seguridad.
4. **Lo que queda pendiente está en los módulos del profesor o en la plataforma**, y se deja como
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
| Verificar sintaxis PHP | `php -l` en todo archivo `.php` fuera de `vendor/` | sí | 20 archivos, 0 errores | 49 archivos, 0 errores | ✅ |
| PHP_CodeSniffer (PSR-12) | estilo en `config/`, `models/`, `controllers/` y `public/index.php` | no (`\|\| true`) | 273 errores y 9 advertencias en 10 archivos | 276 errores y 11 advertencias en 19 archivos | 🟡 ver detalle |
| PHPStan nivel 5 | tipos y errores lógicos en `config/`, `models/`, `controllers/` | no (`\|\| true`) | sin errores | sin errores | ✅ |

**Detalle de PHPCS.** El código nuevo tiene dos tipos de aviso, y ninguno es un problema de
seguridad:
- `MissingNamespace`, uno en cada una de las 9 clases nuevas. Es a propósito: el autoload de
  `public/index.php` busca las clases por nombre, sin namespace, igual que en los modelos del
  profesor.
- `SideEffects`, en `Locker.php` y `LockerAssignment.php`, por el `require_once` de
  `config/database.php`. Es necesario por cómo carga la base el resto del proyecto (ver
  `CLAUDE.md`).

El resto de los errores ya estaba en el código del profesor: 173 espacios al final de línea, 60
llaves de función y 9 declaraciones de clase. Con la 004 bajan algunos, porque se reescribió una
parte del router y de la conexión.

### Security Analysis

| Paso | Qué revisa | ¿Bloquea? | Línea base | Módulo completo | Clasificación |
|---|---|---|---|---|---|
| `composer audit` | vulnerabilidades conocidas en las dependencias | no | sin avisos | sin avisos | ✅ |
| Funciones peligrosas | `grep` de `eval`, `exec`, `system`, `shell_exec`, `passthru` | no | 755 coincidencias: 738 en `vendor/` y 17 propias, todas `execute(` | 778: 738 en `vendor/` y 40 propias, todas `execute(` | 🟡 `exec` coincide dentro de `$stmt->execute()`; `vendor/` son herramientas de desarrollo que no se despliegan |
| Prepared statements | `grep -r "->query("` en `models/` y `controllers/` | no | **no se ejecuta** | **no se ejecuta** | 🟠 el paso está roto (ver 4.1) |
| Sanitización de salidas | `echo` con variable sin `htmlspecialchars` en `views/` | no | 39 líneas | las mismas 39; 0 en las vistas del módulo | 🟡 ver detalle |

**Detalle de las 39 salidas.** Todas están en vistas del profesor, que esta spec no modifica:

| Tipo | Líneas | Ejemplo | Clasificación |
|---|---|---|---|
| Texto fijo según una condición | 29 | `echo isset($errors['name']) ? 'error' : ''` | 🟡 no imprime datos |
| Identificador o monto numérico de la base | 8 | `echo $member['id']`, `number_format($payment['amount'], 2)` | 🟡 enteros y decimales que pone la base |
| Mensaje elegido de un arreglo fijo | 2 | `echo $messages[$_GET['success']] ?? 'Operación exitosa'` en `header.php` | 🟡 nunca imprime el valor recibido |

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
| PHPUnit con cobertura | pruebas del proyecto | no (`\|\| true`) | «No se encontró configuración de PHPUnit, saltando pruebas» | 116 pruebas, 0 fallos; 19 de integración se saltan porque el job no tiene base | ✅ |

Con la base disponible (entorno Docker) pasan las 116 pruebas. Cobertura medida con PCOV:

| Clase del módulo | Líneas cubiertas |
|---|---|
| `LockerRules`, `LockerAssignmentRules`, `FrontController` | 100 % |
| `LockerAssignment` | 98 % |
| `Locker` | 92 % |
| `CsrfToken` | 58 % (el resto abre la sesión de PHP) |
| `RequestGuard` | 37 % (el resto envía la respuesta y termina el proceso) |
| `LockerController`, `LockerAssignmentController` | 0 %: escriben la página y terminan con `exit`, así que se verifican con los recorridos `curl` de cada `quickstart.md` |

### Dependency Check, Build y Notification

| Job · paso | Qué revisa | ¿Bloquea? | Resultado en las dos versiones | Clasificación |
|---|---|---|---|---|
| Dependency Check | que exista `composer.json` y la versión de PHP | no | correcto | ✅ |
| Build · estructura | que existan `config/`, `models/`, `controllers/`, `views/`, `public/` y `public/index.php` | sí, si fallan los jobs anteriores | correcta | ✅ |
| Build · reporte | cuenta los archivos PHP y sube `build-report` | no | 20 en la línea base; 49 en el módulo completo | ✅ |
| Notification | resumen del pipeline | no | imprime ✅ fijos aunque otro job falle | 🟠 ver 4.4 |

## 4. `security.yml` y problemas del propio pipeline

### `security.yml` · Deep Security Analysis

| Paso | Qué revisa | ¿Bloquea? | Resultado | Clasificación |
|---|---|---|---|---|
| Snyk | vulnerabilidades en dependencias con severidad alta | no | no corre: el fork no tiene el secreto `SNYK_TOKEN` | 🟠 control apagado |
| TruffleHog | secretos en los commits entre `main` y el PR | no | en GitHub (sección 8). En local, el historial no tiene claves: `.env` está en `.gitignore` y la conexión lee variables de entorno | ✅ |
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

TruffleHog cubre parte de esto, pero no bloquea (`continue-on-error`).

### 4.4 Qué hace que un PR quede en rojo

Solo tres cosas:
- un error de sintaxis;
- un esquema que no carga;
- el `grep` de credenciales.

PHPCS, PHPStan, las búsquedas de seguridad y PHPUnit terminan en `|| true` o
`continue-on-error`. El job `notify` y los reportes imprimen ✅ fijos aunque algo haya fallado. Por
eso este informe lee el log de cada paso en lugar del color del check.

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

### Cambios de la 004

| Archivo | Cambio | Corrige |
|---|---|---|
| `controllers/FrontController.php` | resuelve la ruta y ejecuta solo métodos públicos de instancia con nombre `^[a-z][A-Za-z]*$`; si la ruta no existe, 404 con texto fijo; ante cualquier `Throwable`, 500 genérico y el detalle en una línea del log | H1, H2, H3, H4 |
| `public/index.php` | usa `FrontController`, descarta con `ob_start()` la salida parcial y muestra la página de error común | H1, H3 |
| `config/database.php` | `RuntimeException('No se pudo conectar con la base de datos.')` con el error de PDO como causa, en lugar de `die()` | H3 |
| `docker/php/vhost.conf` y `Dockerfile` | `mod_headers`, `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`, `Options -Indexes` | H5, H6 |
| `docker/php/gimnasio.ini` | `expose_php`, `display_errors` y `display_startup_errors` apagados; `log_errors` encendido | H2, H5 |
| `docker/cliente/default.conf.template` | `nosniff` en los archivos estáticos del nodo cliente | H6 |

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
| Miembros, Clases, Pagos, Casilleros y Asignaciones | `200` |

## 6. Controles de seguridad del módulo de casilleros

| Control | Dónde | Cómo se verificó |
|---|---|---|
| Consultas preparadas con parámetros, sin `->query(` | `models/Locker.php`, `models/LockerAssignment.php` | búsqueda sin coincidencias; pruebas de integración |
| `htmlspecialchars` en toda salida | `views/lockers/`, `views/locker_assignments/` | 0 salidas sin escapar; una ubicación con `<script>` se muestra escapada |
| Solo POST y token CSRF por sesión, comparado con `hash_equals` | `CsrfToken`, `RequestGuard` | GET → 405, sin token o con token falso → 403 (pruebas y `curl`) |
| Validación en el servidor con mensajes por campo | `LockerRules`, `LockerAssignmentRules` | 55 pruebas unitarias |
| Escrituras condicionales contra cambios simultáneos | `UPDATE ... WHERE NOT EXISTS`, `INSERT ... SELECT ... WHERE` | pruebas de integración |
| Reglas también en la base | índices únicos parciales, `CHECK`, `ON DELETE RESTRICT` | spec 000 |
| Cookie de sesión `HttpOnly`, `SameSite=Lax`, modo estricto | `CsrfToken::fromSession()` | revisión del código |
| Sin credenciales en el código | `Database::connectionSettings()` y `.env` fuera de git | paso de credenciales y TruffleHog |
| Base solo accesible desde el servidor | red interna `gimnasio-red-datos` (spec 003) | `nc` desde el nodo cliente no llega |

## 7. Recomendaciones

| # | Recomendación | Para |
|---|---|---|
| R1 | Pasar las eliminaciones de Miembros, Clases y Pagos a POST con token, reutilizando `CsrfToken` y `RequestGuard` | H7, H8 |
| R2 | Arreglar el pipeline: el `grep` de `->query(` con `-e`, excluir `vendor/`, buscar llamadas exactas, ampliar el paso de credenciales (`DB_PASS`, `secret`, `token`, todo el repositorio), quitar `\|\| true` de PHPUnit y configurar `SNYK_TOKEN` | sección 4 |
| R3 | Agregar inicio de sesión para el personal del gimnasio y roles | H9 |
| R4 | Certificado TLS en el nodo cliente (Nginx) y `Strict-Transport-Security` | H10 |
| R5 | Actualizar a PHP 8.3 o superior y a PostgreSQL 16 o superior | H11 |
| R6 | Hacer idempotente la carga de clases de ejemplo (`WHERE NOT EXISTS`, como en los casilleros) | H12 |
| R7 | Llevar los `onclick` y `onsubmit` a `main.js` para quitar `'unsafe-inline'` de la política de contenido | H6 |

## 8. Corridas en GitHub Actions

| PR | Spec | `ci-cd.yml` | `security.yml` | Notas |
|---|---|---|---|---|
| [#7](https://github.com/ericroco/ClienteServidor/pull/7) | 000 | pendiente | pendiente | las Actions del fork están deshabilitadas hasta que el dueño las habilite |
| [#8](https://github.com/ericroco/ClienteServidor/pull/8) | 001 | pendiente | pendiente | |
| [#9](https://github.com/ericroco/ClienteServidor/pull/9) | 002 | pendiente | pendiente | |
| [#10](https://github.com/ericroco/ClienteServidor/pull/10) | 003 | pendiente | pendiente | |
| [#11](https://github.com/ericroco/ClienteServidor/pull/11) | 004 | pendiente | pendiente | |
