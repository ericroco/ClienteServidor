---
status: accepted
date: 2026-12-14
decision-makers: Erick Rodas
consulted: Docente de Arquitectura de Software (consigna del taller y batería CS)
informed: Compañeros del curso
---

# ADR-0006: Despliegue en dos nodos con IP propia y base de datos alcanzable solo desde el servidor

## Contexto y problema

La consigna pide demostrar el estilo Cliente-Servidor con **dos nodos, cada uno con su IP**. Hay que
decidir qué corre en cada nodo, por dónde viajan las peticiones y quién puede llegar a la base de
datos. Es una decisión de despliegue relacionada con NC-001 de la batería (niveles en redes
separadas).

## Impulsores de la decisión

- Demostrar la separación física: el cliente no comparte proceso ni red de datos con el servidor.
- Seguridad: la base no se expone al cliente ni al exterior (defensa en profundidad).
- Portabilidad: la misma configuración sirve para dos contenedores o dos máquinas reales.
- Trazabilidad: el servidor ve y registra la IP del nodo cliente.

## Opciones consideradas

1. Dos nodos: **cliente** (Nginx, `172.28.0.10`) con los archivos estáticos y que reenvía cada
   petición al **servidor** (PHP + Apache, `172.28.0.20`); la base vive en una red interna
   (`172.29.0.0/24`) a la que solo está conectado el servidor.
2. Un solo nodo con PHP, Apache y PostgreSQL juntos, y el navegador como único cliente.
3. Tres nodos físicos (web, aplicación y datos) con balanceador, como en NC-001.

## Resultado de la decisión

Opción elegida: **opción 1**, en `docker-compose.dos-nodos.yml`. El servidor no publica puertos: solo
se llega a él a través del cliente. La red de datos es `internal`, así que ni el cliente ni el
exterior alcanzan PostgreSQL. Lo que cambia entre entornos (URL del servidor, credenciales) se
configura con variables de entorno, sin tocar el código. La opción 2 no demuestra dos nodos. La
opción 3 añade un balanceador y un tercer nivel que el gimnasio no necesita.

### Consecuencias

- Buena: se ven dos IP distintas y el registro del servidor muestra la IP del cliente.
- Buena: comprometer el nodo cliente no da acceso directo a la base.
- Mala: el nodo cliente es un salto más en cada petición, y si cae no hay acceso a la aplicación.
- Mala: hay un solo nodo servidor, sin réplica (ver la condición de revisión de
  [ADR-0004](0004-cambios-solo-por-post-con-token-csrf.md)).

### Confirmación

Fitness functions en `tests/Architecture/Adr0006DosNodosTest.php`, sobre la configuración:

- la base solo está en la red de datos, que es interna, y no publica puertos;
- el servidor está en las dos redes y no publica puertos;
- el cliente es Nginx, solo está en la red de nodos y no recibe credenciales de la base;
- el cliente reenvía al servidor con `X-Forwarded-For` y la conexión a la base sale de variables de
  entorno.

En vivo, `scripts/auditar-adr.sh` comprueba las IP de cada nodo, que el cliente llega al servidor y no
a la base, que el servidor sí llega a la base y que el registro del servidor tiene la IP del cliente.

## Pros y contras de las opciones

### Dos nodos con red de datos interna

- Bueno, porque demuestra el estilo y aísla la base.
- Malo, porque el cliente es un punto único de entrada.

### Un solo nodo

- Bueno, porque es lo más simple de operar.
- Malo, porque no separa físicamente cliente y servidor.

### Tres niveles con balanceador

- Bueno, porque escala y aísla aún más.
- Malo, porque su costo de operación no se justifica para un gimnasio.

## Más información

- Guía de uso: [`docs/DOS_NODOS.md`](../DOS_NODOS.md). Relacionado con NC-001 de la batería.
- Vistas 4+1 afectadas: física (despliegue).
- Revisar si el gimnasio necesita alta disponibilidad: entonces evaluar un segundo nodo servidor y
  reemplazar ADR-0004.
- Revisión: autorrevisión con la lista §7.3; queda pendiente la revisión por un par.
- Uso de IA: redactado con apoyo de Claude (asistente de IA); la decisión y su responsabilidad son del
  autor.
