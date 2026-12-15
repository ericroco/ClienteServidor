# Decisiones de arquitectura (ADR) · estilo Cliente-Servidor

Registro de las decisiones del sistema de gimnasio, en formato **MADR 4.0.0** y con la batería de
cliente-servidor de la asignatura (CS-001 a CS-006) como referencia. Cada ADR aceptado es inmutable:
si una decisión cambia, se escribe otro que la reemplaza (como ADR-0004 con ADR-0003).

## Decision log

| N.º | Título | Estado | Atributos de calidad principales | Referencia en la batería |
|---|---|---|---|---|
| [ADR-0001](0001-cliente-delgado-html-generado-en-el-servidor.md) | Cliente delgado: el servidor genera el HTML | accepted | Seguridad, mantenibilidad, compatibilidad | CS-001 |
| [ADR-0002](0002-contrato-http-punto-de-entrada-unico-y-mvc.md) | Contrato HTTP con punto de entrada único y MVC | accepted | Seguridad, mantenibilidad, verificabilidad | CS-002 |
| [ADR-0003](0003-eliminar-registros-con-enlaces-get.md) | Eliminar con enlaces GET | superseded by ADR-0004 | Simplicidad (+), seguridad (−) | CS-003 |
| [ADR-0004](0004-cambios-solo-por-post-con-token-csrf.md) | Cambios solo por POST con token CSRF en la sesión | accepted | Seguridad, interoperabilidad HTTP | CS-003, CS-004 |
| [ADR-0005](0005-servidor-autoridad-de-validacion-e-integridad.md) | El servidor es la autoridad de validación e integridad | accepted | Integridad, seguridad, usabilidad | CS-005 |
| [ADR-0006](0006-despliegue-en-dos-nodos-con-ip-propia.md) | Despliegue en dos nodos con IP propia | accepted | Seguridad, portabilidad, trazabilidad | NC-001 |

CS-006 (inferencia de IA) **no aplica**: el sistema no ejecuta modelos de IA.

## Resumen en Y-statements

- **ADR-0001.** En el contexto de la recepción del gimnasio que administra diez módulos desde el
  navegador, frente a la necesidad de que ninguna regla quede en el cliente, decidimos una aplicación
  multipágina con el HTML generado en el servidor y descartamos la SPA y la hidratación selectiva,
  para lograr integridad y simplicidad, aceptando que cada acción recarga la página.
- **ADR-0002.** En el contexto de diez controladores atendidos por un solo servidor, frente a la
  necesidad de controlar y auditar cada ruta, decidimos un punto de entrada único con mapa explícito
  y MVC, y descartamos un archivo por página y una API JSON, para lograr seguridad y mantenibilidad,
  aceptando URL poco legibles y un mapa compartido.
- **ADR-0003 (reemplazado).** En el contexto del repositorio base didáctico, frente a la necesidad
  de borrar registros con poco código, se decidió usar enlaces GET con `confirm()` y se descartó el
  formulario POST, para lograr brevedad, aceptando que un GET pudiera modificar datos.
- **ADR-0004.** En el contexto de muchas acciones que modifican datos, frente al riesgo de CSRF y de
  cambios por GET, decidimos exigir POST con un token guardado en la sesión del servidor y
  descartamos el token firmado sin estado y el GET con confirmación, para lograr seguridad con un
  único nodo servidor, aceptando que replicar el servidor exigirá otro ADR.
- **ADR-0005.** En el contexto de reglas que dependen de datos vivos, frente a peticiones que pueden
  saltarse el formulario, decidimos que el servidor valide todo con clases `*Rules` probadas y
  restricciones en la base, y que el cliente repita solo los límites sintácticos de esas clases,
  descartando validar en un solo lado, para lograr integridad sin degradar la experiencia, aceptando
  reglas que se mantienen en dos lugares.
- **ADR-0006.** En el contexto de la consigna que pide dos nodos con IP propia, frente a la necesidad
  de separar cliente y servidor y proteger la base, decidimos un nodo cliente Nginx y un nodo servidor
  PHP con la base en una red interna, y descartamos un solo nodo y tres niveles con balanceador, para
  lograr aislamiento y trazabilidad, aceptando un salto más y un único nodo servidor.

## Proceso de auditoría: ¿la solución cumple los ADR?

Cada ADR declara en **Confirmación** cómo se verifica. Esa verificación está automatizada en dos
partes (fitness functions, sección 6.7 de la guía de ADR):

1. **Auditoría estática**: `tests/Architecture/`, la suite PHPUnit `Arquitectura`, con un archivo por
   ADR. Lee el código, las vistas y la configuración, y falla con el archivo y la línea que rompen la
   decisión. Corre en el job **«ADR Audit»** del pipeline, que es **bloqueante**: un PR que contradice
   un ADR no se puede fusionar.
2. **Auditoría en vivo**: `scripts/auditar-adr.sh`, contra el despliegue de dos nodos. Comprueba
   IP, redes, registros del servidor y el comportamiento HTTP de todas las rutas (405, 403, 422, 404).
   También corre en el job «ADR Audit», después de levantar los dos nodos en el runner.

```bash
docker compose -f docker-compose.dos-nodos.yml up -d --build
docker compose -f docker-compose.dos-nodos.yml exec servidor composer install
scripts/auditar-adr.sh
```

El resultado y la evidencia de cada corrida están en [`docs/AUDITORIA_ADR.md`](../AUDITORIA_ADR.md).
