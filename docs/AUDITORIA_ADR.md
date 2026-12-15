# Auditoría de cumplimiento de los ADR del estilo Cliente-Servidor

Resultado del proceso de auditoría que pide el taller: **¿la solución cumple estrictamente los ADR del
estilo Cliente-Servidor?** Los ADR están en [`docs/adr/`](adr/README.md) y cada uno declara en
«Confirmación» cómo se verifica.

## Cómo se audita

| Parte | Herramienta | Qué revisa | Dónde corre |
|---|---|---|---|
| Estática | `tests/Architecture/` (suite PHPUnit «Arquitectura») | código, vistas y configuración contra cada ADR | job «ADR Audit» y local |
| En vivo | `scripts/auditar-adr.sh` | los dos nodos levantados: IP, redes, registros y respuestas HTTP de todas las rutas | job «ADR Audit» y local |

```bash
docker compose -f docker-compose.dos-nodos.yml up -d --build
docker compose -f docker-compose.dos-nodos.yml exec servidor composer install
docker compose -f docker-compose.dos-nodos.yml exec servidor vendor/bin/phpunit --testsuite Arquitectura --testdox
scripts/auditar-adr.sh
```

## Qué comprueba cada ADR

| ADR | Fitness functions estáticas | Comprobaciones en vivo |
|---|---|---|
| ADR-0001 Cliente delgado | sin `fetch`/`XMLHttpRequest`; vistas sin SQL, sin PDO y sin `new`; `public/` solo con `index.php` | cada listado llega como HTML completo con un solo `<script>` |
| ADR-0002 Punto de entrada único y MVC | cada controlador del mapa existe y está en el menú; ningún enlace, formulario o redirección roto; controladores sin `echo` ni SQL; modelos sin `$_GET`/`$_POST` ni `echo` | cada listado responde 200; controlador fuera del mapa, acción con `<script>` y `__construct` responden 404 sin reflejar nada |
| ADR-0003 (reemplazado) | se audita con ADR-0004 | — |
| ADR-0004 POST + CSRF | toda acción que no es de lectura empieza con `requirePostWithValidToken`; lecturas sin `$_POST`; todo formulario POST con token; ningún enlace a una acción que modifica; cookie `HttpOnly` + `SameSite` y `hash_equals` | cada acción que modifica responde 405 a GET y 403 a POST sin token |
| ADR-0005 Servidor autoridad | cada `*Rules` con pruebas; `store`/`update` validan; sin `maxlength` escrito en la vista; toda salida escapada; sin `query()`/`exec()` ni SQL con variables; sin `eval`/`exec`/`system` | cada `store` vacío con token válido responde 422 |
| ADR-0006 Dos nodos | base solo en red interna y sin puertos; servidor en las dos redes y sin puertos; cliente Nginx sin credenciales; proxy con `X-Forwarded-For`; conexión por variables de entorno | IP 172.28.0.10 y 172.28.0.20; el cliente llega al servidor y no a la base; el servidor sí llega a la base; el pie y el registro del servidor muestran la IP del cliente |

## Hallazgos de la primera corrida (spec 006, antes de corregir)

La suite estática se escribió antes de corregir nada y falló en el código del repositorio base:

| ADR | Hallazgo | Corrección |
|---|---|---|
| ADR-0004 | Miembros y Clases eliminaban con enlaces GET (ADR-0003) | formulario POST con token; GET responde 405 |
| ADR-0004 | `store`, `update` y `delete` de Miembros, Clases y Pagos no exigían POST ni token | `RequestGuard::requirePostWithValidToken()` como primera línea |
| ADR-0004 | 5 formularios POST sin token | `views/partials/csrf_field.php` en cada uno |
| ADR-0005 | 35 salidas de las vistas sin `htmlspecialchars` | todas escapadas |
| ADR-0005 | 5 consultas con `query()` en Miembros, Clases, Pagos e Instructor | `prepare()` + `execute()` |
| ADR-0005 | los formularios con errores respondían 200 | responden 422 |

Fuera de alcance: `InstructorController` es el ejemplo de la guía del estudiante, sin tabla, vistas
ni entrada en el mapa; el `FrontController` no lo despacha (la auditoría en vivo comprueba el 404).

## Resultado por spec

| Spec | Estática | En vivo | Veredicto |
|---|---|---|---|
| 006 (sistema con casilleros) | 24 de 24 | 65 de 65 | cumple |
| 007 (más Servicios) | 24 de 24 | 77 de 77 | cumple |
| 008 (más Rutinas) | 24 de 24 | 91 de 91 | cumple |
| 009 (más Dieta semanal) | 24 de 24 | 103 de 103 | cumple |
| 010 (más Accesos) | 24 de 24 | 111 de 111 | cumple |
| 011 (más Productos, cierre del taller) | 24 de 24 | 125 de 125 | cumple |
