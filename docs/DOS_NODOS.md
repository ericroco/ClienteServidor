# Despliegue en dos nodos: cliente y servidor con sus IPs

Esta guía levanta el sistema de gimnasio en **dos nodos separados**, cada uno con su propia IP, para
demostrar el estilo Cliente-Servidor que pide la consigna. Sigue el diseño de la guía del profesor
([`DESPLIEGUE_DOS_NODOS.md`](../DESPLIEGUE_DOS_NODOS.md)): un nodo cliente con Nginx y los archivos
estáticos, y un nodo servidor con PHP y PostgreSQL. La diferencia es que aquí todo se levanta con un
solo comando de Docker y se puede repetir igual en cualquier máquina.

## Arquitectura

```text
 Navegador (máquina anfitriona)
        │  http://localhost:8081
        ▼
┌───────────────────────────────┐   HTTP    ┌───────────────────────────────┐
│ NODO 1 · CLIENTE              │ ────────► │ NODO 2 · SERVIDOR             │
│ Nginx 1.27                    │           │ Apache + PHP 8.1 (MVC)        │
│ IP 172.28.0.10                │ ◄──────── │ IP 172.28.0.20 (red-nodos)    │
│ sirve /assets (CSS y JS)      │   HTML    │ IP 172.29.0.20 (red-datos)    │
│ reenvía el resto al servidor  │           │ router, controladores, modelos│
└───────────────────────────────┘           └───────────────┬───────────────┘
                                                            │ SQL (5432)
                                            ┌───────────────▼───────────────┐
                                            │ PostgreSQL 14                 │
                                            │ IP 172.29.0.30                │
                                            │ red interna, sin salida       │
                                            └───────────────────────────────┘
```

| Red de Docker | Subred | Quién está | Para qué |
|---|---|---|---|
| `gimnasio-red-nodos` | `172.28.0.0/24` | cliente `.10`, servidor `.20` | la comunicación cliente → servidor por HTTP |
| `gimnasio-red-datos` (interna) | `172.29.0.0/24` | servidor `.20`, base `.30` | solo el servidor llega a la base |

El nodo cliente no ejecuta PHP ni conoce la base: responde los archivos estáticos y reenvía cada
petición de página al nodo servidor, que valida, consulta PostgreSQL y devuelve el HTML. Como el
navegador solo habla con el nodo cliente, no hace falta CORS.

## Opción A: una máquina con Docker (la del video)

Requisitos: Docker Desktop y el archivo `.env` (`cp .env.example .env`).

```bash
docker compose -f docker-compose.dos-nodos.yml up -d --build
```

Abrir <http://localhost:8081>. Este despliegue tiene su propia base de datos, separada de la del
entorno de desarrollo (`localhost:8080`), así que los dos pueden estar encendidos a la vez.

### Evidencias para mostrar

Los comandos funcionan igual en PowerShell y en Git Bash.

**1. Las IPs de cada nodo**

```bash
docker inspect -f '{{.Name}} → {{range $red, $cfg := .NetworkSettings.Networks}}{{$red}}={{$cfg.IPAddress}} {{end}}' gimnasio-dos-nodos-cliente-1 gimnasio-dos-nodos-servidor-1 gimnasio-dos-nodos-db-1
```

Resultado esperado:

```text
/gimnasio-dos-nodos-cliente-1 → gimnasio-red-nodos=172.28.0.10
/gimnasio-dos-nodos-servidor-1 → gimnasio-red-datos=172.29.0.20 gimnasio-red-nodos=172.28.0.20
/gimnasio-dos-nodos-db-1 → gimnasio-red-datos=172.29.0.30
```

**2. El pie de cada página.** En este despliegue el servidor tiene `SHOW_NODE_INFO=true` y el pie
muestra:

```text
Nodo servidor: 172.28.0.20 · Petición recibida desde: 172.28.0.10 · Navegador original: 172.28.0.1
```

`172.28.0.1` es la puerta de enlace de Docker, por donde entra el navegador de la máquina anfitriona.

**3. Quién responde cada cosa.** El nodo cliente marca sus respuestas con la cabecera
`X-Nodo-Cliente`:

```bash
curl.exe -I http://localhost:8081/assets/css/style.css
curl.exe -I "http://localhost:8081/index.php?controller=locker&action=index"
```

En PowerShell se usa `curl.exe` porque `curl` es un alias de `Invoke-WebRequest`. En Git Bash
sirve `curl`. La hoja de estilos la entrega el nodo cliente sin consultar al servidor: no aparece
en el log del paso 4.

**4. El log del servidor con la IP del cliente**

```bash
docker compose -f docker-compose.dos-nodos.yml logs -f servidor
```

Cada página que se abre en el navegador aparece con la IP del nodo cliente:

```text
172.28.0.10 - - [12/Dec/2026:21:50:08 +0000] "GET /index.php?controller=locker&action=index HTTP/1.0" 200 ...
```

**5. La base solo es accesible desde el servidor**

```bash
docker compose -f docker-compose.dos-nodos.yml exec cliente sh -c "nc -z -w 2 172.29.0.30 5432 && echo alcanza || echo no alcanza"
docker compose -f docker-compose.dos-nodos.yml exec servidor php -r "echo @fsockopen('db', 5432) ? 'alcanza' : 'no alcanza', PHP_EOL;"
```

El primero responde `no alcanza` y el segundo `alcanza`.

### Apagar

```bash
docker compose -f docker-compose.dos-nodos.yml down
docker compose -f docker-compose.dos-nodos.yml down -v
```

El primero conserva los datos; el segundo los borra y la próxima vez se cargan los de ejemplo.

## Opción B: dos máquinas en la misma red

La misma configuración sirve con dos computadoras reales.

**Máquina servidor**

1. En `.env`: `SHOW_NODE_INFO=true`.
2. `docker compose up -d --build` (la aplicación queda en el puerto 8080).
3. Ver su IP con `ipconfig` (Windows) o `ip -4 addr` (Linux), por ejemplo `192.168.1.20`.
4. Abrir el puerto 8080 en el firewall. En Windows, en PowerShell como administrador:
   `New-NetFirewallRule -DisplayName "Gimnasio 8080" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow`.

**Máquina cliente**

1. Clonar el repositorio y crear `.env` con `SERVIDOR_URL=http://192.168.1.20:8080`.
2. `docker compose -f docker-compose.dos-nodos.yml up -d --no-deps cliente` (solo el nodo cliente).
3. Abrir <http://localhost:8081>, o desde otro dispositivo `http://<IP del cliente>:8081`.

Las IPs de cada máquina se muestran con `ipconfig`. En Windows, Docker Desktop traduce las
direcciones de las conexiones que entran por un puerto publicado, así que el log del servidor puede
mostrar la IP de la puerta de enlace de Docker en lugar de la IP del cliente; en Linux aparece la
IP real. Por eso el video usa la opción A, donde las dos IPs se ven sin traducción.

## Relación con la guía del profesor

| Guía del profesor | Esta implementación |
|---|---|
| Nodo 1 cliente con Nginx y archivos estáticos | contenedor `cliente` con Nginx 1.27 y `public/assets` |
| Nodo 2 servidor con PHP y PostgreSQL | contenedor `servidor` (Apache + PHP 8.1) y contenedor `db` en una red interna |
| IPs `192.168.1.10` y `192.168.1.20` | IPs fijas `172.28.0.10` y `172.28.0.20` |
| CORS entre cliente y servidor | no hace falta: el cliente reenvía las peticiones (proxy inverso) |
| PostgreSQL solo accesible localmente | la red `gimnasio-red-datos` es interna y el cliente no está en ella |
