---
status: accepted
date: 2026-12-14
decision-makers: Erick Rodas
consulted: Docente de Arquitectura de Software (consigna del taller y batería CS)
informed: Compañeros del curso
---

# ADR-0002: Contrato HTTP de petición-respuesta con punto de entrada único y MVC en el servidor

## Contexto y problema

Con un cliente delgado ([ADR-0001](0001-cliente-delgado-html-generado-en-el-servidor.md)), el
contrato entre el navegador y el servidor son las URL y los formularios HTML. El sistema pasa de 5 a
10 controladores con los módulos nuevos. Hay que decidir cómo llega cada petición a su código: si
cualquier archivo PHP puede atender peticiones o si hay una sola puerta, y cómo se reparte el trabajo
dentro del servidor. Es la decisión «contrato y protocolo» de la batería (CS-002).

## Impulsores de la decisión

- Seguridad: un solo lugar donde validar la ruta pedida y responder errores sin detalles internos.
- Mantenibilidad: agregar un módulo siguiendo siempre los mismos pasos de la guía del repositorio.
- Verificabilidad: poder listar todas las rutas que existen para auditarlas.
- Consistencia con el repositorio base, que ya usa `public/index.php` como router.

## Opciones consideradas

1. Punto de entrada único (`public/index.php` con `FrontController`) y un mapa explícito
   `controlador → clase`; dentro del servidor, MVC: modelos acceden a datos, controladores coordinan y
   vistas presentan.
2. Un archivo PHP público por página (`miembros.php`, `pagos.php`…), cada uno con su propia lógica.
3. API REST en JSON consumida por el navegador.

## Resultado de la decisión

Opción elegida: **opción 1**. Toda petición entra por `index.php?controller=X&action=Y`. El
`FrontController` solo despacha controladores del mapa y métodos públicos de instancia con nombre
`^[a-z][A-Za-z]*$`; cualquier otra cosa responde 404 o 500 con un mensaje genérico. Los archivos por
página se descartan porque reparten la validación de rutas y exponen más superficie. La API JSON se
descarta por [ADR-0001](0001-cliente-delgado-html-generado-en-el-servidor.md): el cliente no la
necesita.

### Consecuencias

- Buena: las rutas son finitas y se pueden enumerar (`scripts/rutas.php`), lo que permite auditarlas.
- Buena: un módulo nuevo es tabla, modelo, controlador, vistas, una línea en el mapa y un enlace en el
  menú.
- Mala: las URL no son «bonitas» (`index.php?controller=…`); no afecta al uso interno del gimnasio.
- Mala: el mapa es un punto de cambio compartido por todos los módulos y puede dar conflictos entre
  ramas.

### Confirmación

Fitness functions en `tests/Architecture/Adr0002PuntoDeEntradaUnicoTest.php`:

- cada controlador del mapa existe y tiene enlace en el menú;
- cada enlace, formulario y redirección apunta a un controlador del mapa y a una acción pública que
  existe;
- los controladores no imprimen HTML ni consultan la base; los modelos no leen la petición ni
  imprimen.

En vivo, `scripts/auditar-adr.sh` comprueba que cada listado responde 200 y que una acción inexistente
responde 404 sin reflejar lo pedido.

## Pros y contras de las opciones

### Punto de entrada único con MVC

- Bueno, porque centraliza el control de rutas y errores.
- Bueno, porque sigue la guía del repositorio y es fácil de explicar.
- Malo, porque el mapa compartido se vuelve cuello de botella si muchos equipos agregan módulos.

### Un archivo por página

- Bueno, porque es lo más directo para una página aislada.
- Malo, porque cada archivo repite conexión, validación y manejo de errores.

### API REST JSON

- Bueno, porque sirve a otros clientes (por ejemplo, una app móvil).
- Malo, porque no la consume nadie hoy y habría que versionarla y protegerla.

## Más información

- Relacionado con CS-002 de la batería de la asignatura.
- Vistas 4+1 afectadas: lógica y desarrollo.
- Revisar si aparece un segundo tipo de cliente (app móvil o integración); entonces evaluar una API
  con contrato OpenAPI en un ADR nuevo.
- Revisión: autorrevisión con la lista §7.3; queda pendiente la revisión por un par.
- Uso de IA: redactado con apoyo de Claude (asistente de IA); la decisión y su responsabilidad son del
  autor.
