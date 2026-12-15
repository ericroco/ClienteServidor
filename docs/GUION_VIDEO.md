# Guion del video (5 minutos)

El video tiene que mostrar tres cosas que pide la consigna:
1. el módulo de casilleros funcionando;
2. los dos nodos, cliente y servidor, con sus IPs;
3. la explicación de los resultados de seguridad del pipeline DevSecOps.

Presenta: Erick Rodas.

| Tiempo | Bloque | Pantalla |
|---|---|---|
| 0:00 – 0:40 | 1. Qué se hizo y cómo encaja | `docs/DOS_NODOS.md` (diagrama) y la lista de Casilleros |
| 0:40 – 2:10 | 2. El módulo funcionando desde el nodo cliente | navegador en `localhost:8081` |
| 2:10 – 3:10 | 3. Los dos nodos y sus IPs | terminal y pie de página |
| 3:10 – 5:00 | 4. Resultados de seguridad del pipeline | GitHub Actions y `docs/INFORME_SEGURIDAD.md` |

La narración suma unas 520 palabras: cerca de 4 minutos a ritmo tranquilo, y el resto del tiempo
queda para los clics y los comandos.

## Antes de grabar

1. Datos limpios en el despliegue de dos nodos:

   ```bash
   docker compose -f docker-compose.dos-nodos.yml down -v
   docker compose -f docker-compose.dos-nodos.yml up -d --build
   ```

2. Ensayo automático, que debe terminar con «31 correctas, 0 fallidas»:

   ```bash
   bash tests/e2e/recorrido_casilleros.sh http://localhost:8081
   ```

   Después, volver a ejecutar el paso 1 para grabar con los datos de ejemplo.
3. Abrir:
   - el navegador en <http://localhost:8081/index.php?controller=locker&action=index>;
   - dos terminales en la carpeta del proyecto;
   - la pestaña **Actions** del repositorio con la última corrida del PR de la 004;
   - `docs/INFORME_SEGURIDAD.md` en GitHub.
4. En PowerShell, `curl` es un alias: usar `curl.exe`.
5. Zoom del navegador y de la terminal al 125 % para que se lea.

## 1. Qué se hizo y cómo encaja (0:00 – 0:40)

**Pantalla:** el diagrama de `docs/DOS_NODOS.md` y luego la lista de Casilleros.

> Soy Erick Rodas. Partí del sistema de gimnasio del profesor, en PHP con MVC y PostgreSQL, y le
> agregué el módulo de gestión de casilleros sin romper el estilo Cliente-Servidor. El navegador
> solo pide páginas; el servidor valida, aplica las reglas y consulta la base. El módulo sigue el
> mismo MVC: un modelo con sus reglas, un controlador y sus vistas. Lo construí en seis
> especificaciones con Spec Kit, cada una en su propio Pull Request y cada una pasando por el
> pipeline DevSecOps.

## 2. El módulo funcionando desde el nodo cliente (0:40 – 2:10)

**Pantalla:** navegador en `localhost:8081`.

| Acción | Qué se ve |
|---|---|
| Abrir **Casilleros** | 6 casilleros: A-02 ocupado por Juan Pérez, B-02 en mantenimiento, el resto disponibles |
| **Nuevo Casillero** con el código `C-01` y la cuota `4,50` | se crea y queda disponible; se acepta la coma decimal |
| Crear otro `C-01` | el formulario vuelve con «Ya existe un casillero con ese código» |
| **Mantenimiento** en A-02 | «El casillero está ocupado: libérelo antes de ponerlo en mantenimiento» |
| **Asignar** en A-01 | el formulario abre con A-01 elegido; solo ofrece miembros activos sin casillero |
| Elegir a María García con la fecha de hoy y guardar | «Casillero asignado»; en Casilleros, A-01 queda ocupado |
| **Asignaciones** → **Liberar** A-01 | «Casillero liberado»; A-01 vuelve a estar disponible |
| **Historial** de A-01 | la asignación aparece como liberada |

> Cada casillero tiene un estado que no se guarda a mano: la base lo calcula a partir de las
> asignaciones y del mantenimiento. Las reglas se validan en el servidor y la base las respalda:
> un casillero no puede tener dos asignaciones activas, aunque dos personas asignen a la vez, y un
> casillero con historial no se borra. Todo lo que modifica datos va por POST con un token CSRF:
> si alguien arma un enlace para borrar un casillero, el servidor lo rechaza.

## 3. Los dos nodos y sus IPs (2:10 – 3:10)

**Pantalla:** terminal 1.

```bash
docker inspect -f '{{.Name}} → {{range $red, $cfg := .NetworkSettings.Networks}}{{$red}}={{$cfg.IPAddress}} {{end}}' gimnasio-dos-nodos-cliente-1 gimnasio-dos-nodos-servidor-1 gimnasio-dos-nodos-db-1
```

> El nodo cliente es un Nginx con la IP 172.28.0.10. Entrega los estilos y el JavaScript, y pasa
> cada página al nodo servidor, 172.28.0.20, donde corren PHP y el MVC. La base está en una red
> interna a la que solo llega el servidor.

**Pantalla:** terminal 2 con `docker compose -f docker-compose.dos-nodos.yml logs -f servidor`.
Hacer clic en **Casilleros** en el navegador.

> Cada clic llega al servidor desde la IP del cliente, 172.28.0.10. El pie de la página dice lo
> mismo: la IP del servidor que la generó y la del nodo que se la pidió.

**Pantalla:** terminal 1.

```bash
docker compose -f docker-compose.dos-nodos.yml exec cliente sh -c "nc -z -w 2 172.29.0.30 5432 && echo alcanza || echo no alcanza"
```

> Desde el cliente, la base no es accesible: solo el servidor la ve.

## 4. Resultados de seguridad del pipeline (3:10 – 5:00)

**Pantalla:** GitHub → Actions → corrida del PR de la 004, con los jobs abiertos.

> El pipeline tiene dos workflows. `ci-cd` revisa sintaxis, estilo, análisis estático, patrones
> inseguros, el esquema de la base y las pruebas; `security` busca vulnerabilidades y secretos. Mi
> módulo pasa todos los jobs. Pero el verde no basta: casi todos los pasos tienen
> `continue-on-error`. Solo bloquean la sintaxis, el esquema de la base y la búsqueda de
> credenciales. Por eso leí el log de cada paso.

**Pantalla:** log de **Security Analysis**, y luego `docs/INFORME_SEGURIDAD.md` (secciones 3 y 4).

> Las advertencias son falsos positivos. «Funciones peligrosas» marca `execute()`, porque contiene
> la palabra `exec`. Las 39 salidas sin escapar están en vistas del profesor y son textos fijos o
> identificadores numéricos; mis vistas tienen cero. Y encontré puntos ciegos: el paso que busca
> consultas sin preparar nunca se ejecuta, porque el patrón empieza con un guion y `grep` lo toma
> como una opción. En los logs reales, tres controles dan verde sin revisar nada: PHPStan rechazaba
> su configuración, y lo corregí; TruffleHog revisa cero bytes porque no tiene la rama base, así
> que lo corrí en local sobre todo el historial, sin secretos; y Snyk no tiene token ni
> `composer.lock`.

**Pantalla:** `docs/INFORME_SEGURIDAD.md`, sección 5. Opcional, en la terminal:

```bash
curl.exe -i "http://localhost:8081/index.php?controller=member&action=%3Cscript%3Ealert(1)%3C/script%3E"
```

> Lo que el pipeline no ve lo revisé a mano. El router del proyecto devolvía el texto de la URL sin
> escapar, un XSS reflejado, y mostraba errores internos con rutas y datos de conexión. En la cuarta
> spec lo corregí: ahora responde 404 o 500 con un mensaje genérico, el detalle queda en el log, y
> Apache envía cabeceras de seguridad sin anunciar versiones. Quedan como recomendaciones los
> borrados por GET de los módulos originales, la autenticación, HTTPS y actualizar PHP 8.1 y
> PostgreSQL 14, que ya no tienen soporte. Gracias.

## Anexo: recorrido de los módulos del taller (specs 006 a 011)

Clip aparte, después del video de 5 minutos. Se graba desde el nodo cliente (`localhost:8081`) con
los datos de ejemplo recién cargados (`docker compose -f docker-compose.dos-nodos.yml down -v` y
`up -d`).

| Módulo | Acción | Qué se ve |
|---|---|---|
| Servicios | eliminar «Sauna» (activo) | «Solo se puede eliminar un servicio inactivo: desactívelo primero» |
| Rutinas | agregar un ejercicio en el día 5 de «Fuerza básica 3 días» | 422 «Escriba un número entero entre 1 y 3»: la rutina no tiene ese día |
| Dieta | abrir la dieta de Juan Pérez | grilla de la semana y aviso «Superan la meta diaria: Lunes» |
| Accesos | registrar la entrada de Carlos López | 422 «Entrada rechazada para Carlos López (Sin membresía vigente)»; aparece en el historial |
| Accesos | registrar la entrada de Juan Pérez | «Ya está dentro»; después, **Registrar salida** lo saca de «Dentro ahora» |
| Productos | vender 5 aguas (hay 3) | 422 «Solo hay 3 unidades en stock»; el stock no cambia |
| Productos | eliminar el agua y luego la toalla | el agua se queda porque tiene movimientos; la toalla se elimina |
| Auditoría | `scripts/auditar-adr.sh` | resumen por ADR y «Veredicto: la solución CUMPLE los ADR del estilo Cliente-Servidor» |

## Lista de control

- [ ] Dura 5 minutos o menos.
- [ ] Se ven las IPs de los dos nodos y el log con la IP del cliente.
- [ ] Se ve el módulo funcionando desde el nodo cliente (`localhost:8081`).
- [ ] Se explica qué revisa el pipeline, cada advertencia como riesgo real o falso positivo, y lo
      que se reforzó.
