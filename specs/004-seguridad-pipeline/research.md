# Research: Seguridad y pipeline

## R1. Router en una clase probable

- **Decision:** `controllers/FrontController.php` resuelve la ruta y ejecuta la acción; `public/index.php` solo arma el mapa, llama a `dispatch()` y muestra la página de error.
- **Rationale:** el router original no se podía probar sin levantar Apache. Con una clase, las pruebas usan un controlador de prueba y un registrador de errores falso.
- **Alternatives considered:** escapar `$action` en el `die()` original (deja el 200, los errores fatales con arreglos y la ejecución de `__construct`).

## R2. Qué acciones se pueden ejecutar

- **Decision:** solo métodos públicos, de instancia, con nombre `^[a-z][A-Za-z]*$`.
- **Rationale:** `method_exists` aceptaba métodos privados y `__construct`. Todas las acciones del proyecto cumplen el patrón (`index`, `create`, `store`, `edit`, `update`, `delete`, `maintenance`, `release`, `history`).

## R3. Errores internos

- **Decision:** `catch (Throwable)` con 500, mensaje fijo y `error_log` del detalle en una línea, incluida la causa encadenada; `ob_start()` para descartar la salida parcial.
- **Rationale:** el `catch (Exception)` original no atrapaba `TypeError` y mostraba `$e->getMessage()`. Una sola línea evita la inyección de líneas falsas en el log.

## R4. Conexión a la base

- **Decision:** `RuntimeException('No se pudo conectar con la base de datos.')` con el `PDOException` como causa, en lugar de `die()` con su mensaje.
- **Rationale:** el `die()` mostraba el host, el puerto y el usuario, y cortaba el proceso, incluso el de PHPUnit.

## R5. Apache y PHP

- **Decision:** `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`, `Options -Indexes`, `mod_headers` con cinco cabeceras; `expose_php`, `display_errors` y `display_startup_errors` apagados y `log_errors` encendido en `gimnasio.ini`.
- **Rationale:** la imagen `php:8.1-apache` no trae `php.ini`, así que `display_errors` queda encendido, y anuncia `Apache/2.4.65 (Debian)` y `PHP/8.1.34`.
- **Política de contenido:** `script-src 'self' 'unsafe-inline'` porque Miembros, Clases y los formularios del módulo usan `onclick`/`onsubmit`; aun así bloquea scripts de otros orígenes, objetos, el cambio de `<base>`, el envío de formularios a otros sitios y que la página se muestre dentro de otra.

## R6b. Carrera entre asignar y poner en mantenimiento

- **Decision:** las dos operaciones toman la fila del casillero con `SELECT ... FOR UPDATE` dentro de una transacción (rasgo `LocksLockerRow`); si la llamada ya está dentro de una transacción, usa esa.
- **Rationale:** con `READ COMMITTED`, el `INSERT ... SELECT` de la asignación y el `UPDATE ... WHERE NOT EXISTS` del mantenimiento no se bloquean entre sí: la clave foránea toma `FOR KEY SHARE` y el `UPDATE` de una columna que no es clave toma `FOR NO KEY UPDATE`, que son compatibles. Con el bloqueo, la segunda operación espera y su sentencia ve lo que la primera confirmó.
- **Alternatives considered:** nivel `SERIALIZABLE` (obliga a reintentar ante errores de serialización); una restricción en la base que relacione las dos tablas (PostgreSQL no tiene `CHECK` entre tablas sin un disparador).

## R6. Línea base y corrida final

- **Decision:** reproducir en un contenedor los pasos exactos de `ci-cd.yml` y `security.yml` sobre una copia de `upstream/main` y otra de esta rama, y completar con las corridas de GitHub Actions cuando el fork las tenga habilitadas.
- **Rationale:** las Actions de un fork nuevo están apagadas hasta que el dueño las habilita, y la comparación tiene que ser con los mismos comandos.
