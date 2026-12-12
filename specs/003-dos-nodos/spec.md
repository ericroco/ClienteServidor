# Feature Specification: Despliegue en dos nodos

**Feature Branch**: `feat/003-dos-nodos`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "Spec 003: demostrar el estilo Cliente-Servidor con dos nodos, un cliente y un servidor, cada uno con su IP, para el video de la consigna. Debe verse que el cliente le pide las páginas al servidor, que el servidor registra al cliente y que la base solo es accesible desde el servidor."

## Clarifications

### Session 2026-12-12

- Q: ¿Dos computadoras o una sola? → A: una sola con dos nodos en una red de Docker con IP fija (es la que se graba), y la misma configuración documentada para dos computadoras reales.
- Q: ¿Qué hace el nodo cliente? → A: lo que propone la guía del profesor: un Nginx que entrega los archivos estáticos y reenvía las páginas al servidor.
- Q: ¿Dónde se ven las IPs? → A: en `docker inspect`, en el pie de cada página (solo en este despliegue) y en el log de acceso del servidor.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Usar la aplicación a través del nodo cliente (Priority: P1)

Quien graba el video abre la aplicación en el nodo cliente y usa Miembros, Casilleros y
Asignaciones; cada página la genera el nodo servidor.

**Why this priority**: es lo que pide la consigna.

**Independent Test**: abrir el nodo cliente, asignar un casillero y ver el cambio.

**Acceptance Scenarios**:

1. **Given** los dos nodos encendidos, **When** se abre el nodo cliente, **Then** se ven y se usan
   Miembros, Casilleros y Asignaciones, incluidos los formularios con token CSRF.
2. **Given** una hoja de estilos, **When** el navegador la pide, **Then** la entrega el nodo cliente
   sin consultar al servidor.

---

### User Story 2 - Ver las IPs y la comunicación entre nodos (Priority: P1)

Se muestra la IP de cada nodo y que las peticiones del cliente llegan al servidor desde la IP del
cliente.

**Why this priority**: la consigna pide los dos nodos «con sus IPs».

**Independent Test**: los comandos de `docs/DOS_NODOS.md`.

**Acceptance Scenarios**:

1. **Given** los nodos encendidos, **When** se consultan sus IPs, **Then** el cliente es
   `172.28.0.10` y el servidor `172.28.0.20`.
2. **Given** una página abierta, **When** se mira su pie, **Then** dice «Nodo servidor: 172.28.0.20 ·
   Petición recibida desde: 172.28.0.10».
3. **Given** una página abierta, **When** se mira el log del servidor, **Then** la petición aparece
   con la IP `172.28.0.10`.

---

### User Story 3 - La base solo se alcanza desde el servidor (Priority: P2)

**Why this priority**: es la regla de seguridad de la guía del profesor (PostgreSQL solo local).

**Independent Test**: intentar conectar al puerto 5432 desde cada nodo.

**Acceptance Scenarios**:

1. **Given** los nodos encendidos, **When** el cliente intenta conectar a la base, **Then** no la
   alcanza.
2. **Given** los nodos encendidos, **When** el servidor conecta a la base, **Then** la alcanza.

---

### Edge Cases

- El entorno de desarrollo (puerto 8080) está encendido: el despliegue en dos nodos usa otro
  proyecto, otra base y el puerto 8081, así que no chocan.
- Dos computadoras reales: el cliente apunta al servidor con `SERVIDOR_URL`; Docker Desktop en
  Windows traduce las IPs entrantes, por lo que el video usa la opción de una sola máquina.
- `SHOW_NODE_INFO` apagado (entorno de desarrollo): el pie no muestra IPs.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El despliegue MUST tener un nodo cliente con IP fija `172.28.0.10` y un nodo servidor
  con IP fija `172.28.0.20`, y levantarse con un solo comando.
- **FR-002**: El nodo cliente MUST entregar los archivos de `public/assets` y reenviar el resto al
  servidor indicado en `SERVIDOR_URL`.
- **FR-003**: El nodo servidor MUST mostrar en el pie su IP y la IP desde la que recibió la
  petición cuando `SHOW_NODE_INFO=true`; si no, no las muestra.
- **FR-004**: El log de acceso del servidor MUST registrar la IP del nodo cliente.
- **FR-005**: La base MUST estar en una red interna a la que solo llega el servidor.
- **FR-006**: El repositorio MUST incluir la guía `docs/DOS_NODOS.md` con los comandos para mostrar
  las IPs y cada evidencia, y la variante con dos computadoras.
- **FR-007**: Los scripts `.sh` y los archivos de `docker/` MUST bajar con finales de línea LF para
  que funcionen dentro de los contenedores aunque el repositorio se clone en Windows.

### Key Entities

- **Nodo cliente**: contenedor Nginx con IP fija en `gimnasio-red-nodos`.
- **Nodo servidor**: contenedor Apache + PHP con IP fija en `gimnasio-red-nodos` y en
  `gimnasio-red-datos`.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Con el repositorio clonado y Docker encendido, los dos nodos quedan funcionando con un
  comando en menos de 5 minutos.
- **SC-002**: Las cinco evidencias de `docs/DOS_NODOS.md` dan el resultado esperado.
- **SC-003**: El recorrido de Casilleros y Asignaciones funciona igual por el nodo cliente que en el
  entorno de desarrollo.

## Assumptions

- HTTPS y la nube quedan fuera del alcance (ficha 003).
- La máquina tiene libres las subredes `172.28.0.0/24` y `172.29.0.0/24`.
