---
status: accepted
date: 2026-12-14
decision-makers: Erick Rodas
consulted: Docente de Arquitectura de Software (consigna del taller y batería CS)
informed: Compañeros del curso
---

# ADR-0001: Cliente delgado: el servidor genera el HTML completo de cada página

## Contexto y problema

El gimnasio administra miembros, clases, pagos, casilleros, servicios, rutinas, dietas, accesos y
productos desde el navegador de la recepción. La consigna pide agregar módulos **sin romper el estilo
Cliente-Servidor** y demostrarlo con dos nodos. Hay que decidir cuánta lógica corre en el cliente:
¿un cliente grueso que arma la interfaz y consume datos, o un cliente delgado que solo muestra lo
que el servidor genera? Es la decisión «reparto de responsabilidades cliente/servidor» de la batería
(CS-001).

## Impulsores de la decisión

- Integridad: las reglas del gimnasio (membresía vigente, stock, casillero ocupado) no pueden quedar
  en un lugar que el usuario manipule (ISO 25010: seguridad, integridad).
- Simplicidad para un equipo pequeño que ya conoce PHP y la guía MVC del repositorio
  (mantenibilidad, modificabilidad).
- Funcionar en equipos modestos de recepción y sin depender de JavaScript (compatibilidad).
- Demostrar el estilo en cinco minutos: una petición HTTP entra y una página HTML sale.

## Opciones consideradas

1. Aplicación multipágina (cliente delgado): el servidor PHP genera cada página HTML completa y el
   navegador solo la muestra y envía formularios.
2. SPA (cliente grueso): el servidor expone una API JSON y el navegador arma la interfaz con
   JavaScript.
3. Renderizado en el servidor con hidratación selectiva de algunos componentes.

## Resultado de la decisión

Opción elegida: **opción 1, aplicación multipágina con cliente delgado**. Es la única que deja toda
regla y todo dato en el servidor sin código adicional en el navegador, y es la base del repositorio
del profesor, que la consigna pide no romper. La SPA se descarta porque duplicaría la interfaz y
abriría una API que habría que proteger aparte. La hidratación selectiva se descarta porque ninguna
pantalla necesita interactividad rica: las tablas y formularios del gimnasio funcionan con HTML.

### Consecuencias

- Buena: la lógica de negocio y el acceso a datos viven solo en el servidor; el cliente no tiene nada
  que proteger.
- Buena: las páginas funcionan sin JavaScript y se prueban con `curl`.
- Mala: cada acción recarga la página completa; no hay actualización en vivo (por ejemplo, el aforo
  de «Dentro ahora» se refresca al recargar).
- Mala: todo el trabajo de presentación consume CPU del servidor.
- Neutra: `public/assets/js/main.js` queda solo para detalles de interfaz, nunca para reglas.

### Confirmación

Fitness functions en `tests/Architecture/Adr0001ClienteDelgadoTest.php`, que corren en el job
bloqueante «ADR Audit» del pipeline:

- las vistas y el JavaScript del cliente no hacen peticiones asíncronas (`fetch`, `XMLHttpRequest`);
- las vistas no consultan la base ni crean objetos: solo presentan lo que recibe el controlador;
- `public/` no tiene más PHP que `index.php`.

En vivo, `scripts/auditar-adr.sh` pide cada listado a través del nodo cliente y comprueba que llega
la página HTML completa, con una sola etiqueta `<script>`.

## Pros y contras de las opciones

### Aplicación multipágina

- Bueno, porque es simple, rápida en el primer contenido y funciona sin JavaScript.
- Bueno, porque concentra reglas y datos en el servidor.
- Malo, porque cada interacción recarga la página.

### SPA

- Bueno, porque la navegación interna es fluida.
- Malo, porque duplica validaciones en el cliente y obliga a proteger una API pública.
- Malo, porque rompe el modelo del repositorio base y su guía.

### Renderizado en el servidor con hidratación selectiva

- Bueno, porque combina primer contenido rápido con interactividad.
- Malo, porque exige un framework híbrido y un servidor de renderizado que el gimnasio no necesita.

## Más información

- Relacionado con [ADR-0002](0002-contrato-http-punto-de-entrada-unico-y-mvc.md) (contrato) y con
  CS-001 de la batería de la asignatura.
- Vistas 4+1 afectadas: lógica y despliegue.
- Revisar si una pantalla llega a necesitar datos en vivo (por ejemplo, un tablero de aforo); en ese
  caso, evaluar un ADR nuevo para esa pantalla sin cambiar el resto.
- Revisión: autorrevisión con la lista §7.3 de la guía de ADR; queda pendiente la revisión por un par.
- Uso de IA: redactado con apoyo de Claude (asistente de IA) a partir del código y de la batería CS;
  la decisión y su responsabilidad son del autor.
