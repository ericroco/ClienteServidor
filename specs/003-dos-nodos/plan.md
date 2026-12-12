# Implementation Plan: Despliegue en dos nodos

**Branch**: `feat/003-dos-nodos` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/003-dos-nodos/spec.md`

## Summary

`docker-compose.dos-nodos.yml` levanta tres contenedores: el nodo cliente (Nginx, `172.28.0.10`),
el nodo servidor (la misma imagen PHP + Apache del entorno de desarrollo, `172.28.0.20`) y la base
(`172.29.0.30`, en una red interna). El cliente sirve `public/assets` y reenvía las páginas al
servidor con la plantilla `docker/cliente/default.conf.template`. El pie del layout muestra las IPs
cuando `SHOW_NODE_INFO=true`. Decisiones en [research.md](research.md).

## Technical Context

**Language/Version**: Docker Compose v2; Nginx 1.27 (alpine); PHP 8.1 con Apache; PostgreSQL 14

**Primary Dependencies**: imagen `nginx:1.27-alpine` y su sustitución de variables en
`/etc/nginx/templates`

**Storage**: volumen propio `gimnasio-dos-nodos_db-data`, separado del entorno de desarrollo

**Testing**: los pasos de [quickstart.md](quickstart.md) y de `docs/DOS_NODOS.md`, comprobados en
PowerShell y en Git Bash

**Target Platform**: Docker Desktop en Windows; también Linux

**Constraints**: sin comentarios en la configuración; el entorno de desarrollo sigue igual

**Scale/Scope**: 3 contenedores, 2 redes

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Cómo lo cumple la 003 | Estado |
|---|---|---|
| I. Cliente-Servidor | Nodo cliente y nodo servidor separados, cada uno con su IP; la lógica y los datos solo están en el servidor. | ✅ |
| II. MVC sin framework | No cambia el código de la aplicación salvo una línea condicional en el pie del layout. | ✅ |
| III. Seguridad | Base en red interna; IPs visibles solo con `SHOW_NODE_INFO=true`; salidas del pie con `htmlspecialchars`; sin credenciales en los archivos (salen de `.env`). | ✅ |
| IV. Pruebas primero | No hay lógica nueva del servidor; la verificación son los pasos del quickstart. | ✅ |
| V. Pipeline | El PR de la 003 pasa `ci-cd.yml` y `security.yml`. | ✅ |
| VI. Simplicidad | Reutiliza la imagen PHP del entorno de desarrollo; Nginx solo con una plantilla. | ✅ |

## Project Structure

```text
docker-compose.dos-nodos.yml          los dos nodos y la base, con IPs fijas
docker/cliente/default.conf.template  Nginx del nodo cliente
docker-compose.yml                    SHOW_NODE_INFO para la opción con dos computadoras
.env.example                          SHOW_NODE_INFO, CLIENTE_PORT y SERVIDOR_URL
views/layouts/footer.php              IPs de los nodos cuando SHOW_NODE_INFO=true
public/assets/css/style.css           estilo del pie con las IPs
.gitattributes                        LF en scripts y archivos de docker/
docs/DOS_NODOS.md                     guía con las evidencias para el video
```

## Complexity Tracking

| Decisión | Por qué | Alternativa más simple descartada |
|---|---|---|
| Segunda red interna para la base | demuestra que solo el servidor llega a PostgreSQL | una sola red: el cliente también alcanzaría la base |
