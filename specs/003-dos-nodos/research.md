# Research: Despliegue en dos nodos

## R1. Dos contenedores con IP fija en una sola máquina

- **Decision:** dos nodos como contenedores en redes de Docker con subred e IP fijas.
- **Rationale:** se repite igual en cualquier máquina con un comando, las IPs no cambian entre
  ensayos y el video no depende de tener dos computadoras en la misma red.
- **Alternatives considered:** dos máquinas virtuales (más pesado y lento de preparar); dos
  computadoras reales (queda documentado como opción B, pero en Windows Docker Desktop traduce las
  IPs entrantes y el log no muestra la IP real del cliente).

## R2. Nodo cliente como proxy inverso

- **Decision:** Nginx entrega `public/assets` y reenvía el resto al servidor con `proxy_pass`.
- **Rationale:** cumple el diseño de la guía del profesor (Nginx y archivos estáticos en el
  cliente) sin reescribir las vistas, que el servidor sigue generando. El navegador habla con un
  solo origen, así que la cookie de sesión y el token CSRF funcionan sin CORS.
- **Alternatives considered:** el `index.html` con `fetch` y CORS de `deploy-cliente.sh` (obliga a
  abrir CORS en el servidor y no maneja las redirecciones ni la cookie de sesión de los
  formularios).

## R3. Base en una red interna

- **Decision:** `gimnasio-red-datos` con `internal: true`, con el servidor y la base; el cliente no
  está en ella.
- **Rationale:** reproduce la regla «PostgreSQL solo accesible localmente» de la guía del profesor y
  se puede demostrar con un intento de conexión desde cada nodo.

## R4. IPs en el pie solo en este despliegue

- **Decision:** el pie muestra las IPs si `SHOW_NODE_INFO=true`, que solo activa
  `docker-compose.dos-nodos.yml`.
- **Rationale:** es evidencia para el video, pero mostrar direcciones internas no es buena práctica
  en un entorno normal.

## R5. Finales de línea

- **Decision:** `.gitattributes` fuerza LF en `*.sh`, `*.template` y `docker/**`.
- **Rationale:** con `core.autocrlf=true` en Windows, `run-pipeline.sh` bajaba con CRLF y fallaba
  dentro del contenedor (`$'\r': command not found`).
