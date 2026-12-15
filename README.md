# Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC

[![CI/CD Pipeline](https://github.com/ericroco/ClienteServidor/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/ericroco/ClienteServidor/actions/workflows/ci-cd.yml)
[![Security Scan](https://github.com/ericroco/ClienteServidor/actions/workflows/security.yml/badge.svg)](https://github.com/ericroco/ClienteServidor/actions/workflows/security.yml)

## 📋 Descripción

Aplicación web PHP que demuestra la arquitectura **Cliente-Servidor** utilizando el patrón **MVC** (Modelo-Vista-Controlador). El sistema permite gestionar miembros, clases y pagos de un gimnasio.

**Incluye pipeline completo de DevSecOps con GitHub Actions** para garantizar calidad de código, seguridad y despliegue automatizado.

## 🗄️ Módulo de casilleros

Este fork agrega el módulo **gestionar casilleros**: el CRUD de casilleros y su asignación a
miembros. Es un trabajo individual de Erick Rodas (en la consigna, el módulo del Grupo 2). Respeta
el estilo Cliente-Servidor y el MVC del repositorio, y se construyó por especificaciones de Spec
Kit, una por Pull Request. Cada PR pasa por el pipeline DevSecOps.

### Qué hace

- **Casilleros** (menú «Casilleros»):
  - lista con código, ubicación, tamaño, cuota, estado y ocupante;
  - crear y editar con validación en el servidor;
  - poner y quitar el mantenimiento (no se puede si está ocupado);
  - eliminar, solo si no tiene historial;
  - accesos «Asignar» (si está disponible) e «Historial».
- **Asignaciones** (menú «Asignaciones»):
  - asignar un casillero disponible a un miembro activo que no tenga otro;
  - fecha de asignación no futura y vencimiento opcional;
  - la lista marca las asignaciones vencidas;
  - liberar un casillero;
  - historial por casillero.
- **Estado:**
  - el estado del casillero no se guarda: lo calcula la vista `locker_overview`;
  - la base impide dos asignaciones activas por casillero o por miembro, aunque dos personas
    asignen a la vez.
- **Seguridad:**
  - consultas preparadas;
  - `htmlspecialchars` en toda salida;
  - lo que modifica datos va solo por POST con token CSRF;
  - errores genéricos para el usuario;
  - cabeceras de seguridad.

### Levantar

Requisitos: Docker Desktop y Git.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
```

La aplicación queda en <http://localhost:8080>.

**Dos nodos, cliente y servidor con sus IPs:**

```bash
docker compose -f docker-compose.dos-nodos.yml up -d --build
```

Se abre en <http://localhost:8081>. La guía, con la arquitectura, las evidencias y la variante en
dos computadoras, está en [`docs/DOS_NODOS.md`](docs/DOS_NODOS.md).

Para volver a los datos de ejemplo:

```bash
docker compose down -v
docker compose up -d
```

Si una página muestra «Ocurrió un error en el servidor», el detalle está en
`docker compose logs app`.

### Probar

| Qué | Comando |
|---|---|
| Pruebas unitarias, de integración, de concurrencia y de arquitectura (PHPUnit, 268) | `docker compose exec app vendor/bin/phpunit` |
| Recorrido completo por HTTP (31 comprobaciones) | `bash tests/e2e/recorrido_casilleros.sh http://localhost:8080` (o `:8081` para el nodo cliente) |
| Estilo y análisis estático | `docker compose exec app vendor/bin/phpcs --standard=PSR12 config/ models/ controllers/` y `docker compose exec app vendor/bin/phpstan analyse --level=5 --memory-limit=1G config/ models/ controllers/` |
| Los pasos del pipeline en local | ver [`docs/INFORME_SEGURIDAD.md`](docs/INFORME_SEGURIDAD.md#2-cómo-se-obtuvieron-los-resultados) |

Las specs 000 a 005 tienen su guía de verificación manual en `specs/NNN-*/quickstart.md`. Las
specs 006 a 011 se verifican con sus pruebas y con la auditoría de ADR.

El recorrido E2E deja una asignación liberada en el historial de un casillero de ejemplo.

### Desplegar

- **Dos nodos:** cliente Nginx en `172.28.0.10` y servidor PHP en `172.28.0.20`, con la base en
  una red interna ([`docs/DOS_NODOS.md`](docs/DOS_NODOS.md)).
- **Pipeline:** al fusionar en `main`, `deploy.yml` deja el paquete de despliegue como artifact de
  GitHub Actions.

### Documentos

| Documento | Contenido |
|---|---|
| [`plan.md`](plan.md) | roadmap, fichas de las specs, flujo de trabajo y estado |
| [`.specify/memory/constitution.md`](.specify/memory/constitution.md) | principios del trabajo |
| [`specs/`](specs/) | spec, plan, tareas y modelo de datos o guía de verificación de cada incremento (000 a 011) |
| [`docs/adr/`](docs/adr/README.md) | ADR del estilo Cliente-Servidor en MADR 4.0.0 y su decision log |
| [`docs/AUDITORIA_ADR.md`](docs/AUDITORIA_ADR.md) | cómo se auditan los ADR y el resultado de cada spec |
| [`docs/DOS_NODOS.md`](docs/DOS_NODOS.md) | despliegue en dos nodos y evidencias de las IPs |
| [`docs/INFORME_SEGURIDAD.md`](docs/INFORME_SEGURIDAD.md) | resultados del pipeline DevSecOps, hallazgos y recomendaciones |
| [`docs/GUION_VIDEO.md`](docs/GUION_VIDEO.md) | guion del video de 5 minutos |

### Archivos del módulo

```text
database/schema.sql                    tablas lockers y locker_assignments, vista locker_overview
models/LockerRules.php                 reglas de un casillero
models/Locker.php                      consultas de casilleros
models/LockerAssignmentRules.php       reglas de una asignación
models/LockerAssignment.php            consultas de asignaciones
controllers/LockerController.php       casilleros
controllers/LockerAssignmentController.php  asignaciones e historial
controllers/CsrfToken.php              token CSRF por sesión
controllers/RequestGuard.php           solo POST con token válido
controllers/FrontController.php        rutas, 404 y 500 genéricos
views/lockers/  views/locker_assignments/  views/partials/  views/errors/
docker/                                imagen PHP, Apache endurecido y nodo cliente Nginx
docker-compose.yml                     entorno de desarrollo
docker-compose.dos-nodos.yml           despliegue en dos nodos
tests/                                 PHPUnit y recorrido E2E
```

## 🧩 Taller completo: specs 006 a 011

Después de los casilleros, el taller suma la auditoría de los ADR del estilo Cliente-Servidor y cinco
módulos más. Todos siguen el mismo patrón:
- tabla en `database/schema.sql`;
- clase `*Rules` sin base de datos, con sus pruebas escritas antes del código;
- modelo, controlador, vistas, entrada en el mapa de rutas y enlace en el menú.

Todo cambio va por POST con token y pasa por el job bloqueante «ADR Audit» del pipeline.

| Spec | Menú | Qué hace | Reglas que hace cumplir el servidor |
|---|---|---|---|
| 006 | — | 6 ADR en MADR 4.0.0 ([`docs/adr/`](docs/adr/README.md)), fitness functions en `tests/Architecture/`, auditoría en vivo `scripts/auditar-adr.sh`; Miembros, Clases y Pagos en regla | la auditoría falló en el código base y pasa al terminar |
| 007 | Servicios | catálogo con categoría, precio y duración; activar y desactivar | nombre único; solo se elimina un servicio inactivo |
| 008 | Rutinas | rutina con objetivo, nivel y días; ejercicios por día | un ejercicio no cae en un día que la rutina no tiene; solo miembros activos |
| 009 | Dieta | plan semanal por miembro: grilla de 7 días por 5 comidas y meta diaria | un plan por miembro y semana; la semana empieza en lunes; aviso si un día supera la meta |
| 010 | Accesos | entrada, salida, «Dentro ahora» e historial | solo entra un miembro activo, con membresía vigente y que no esté dentro; los rechazos quedan registrados |
| 011 | Productos | catálogo, entradas y ventas de stock | SKU único; una venta no deja stock negativo y cobra el precio del producto; no se elimina un producto con movimientos |

En cada módulo la base respalda la regla con una restricción, para que dos peticiones a la vez no se
la salten:
- `UNIQUE`, `CHECK` e índices únicos parciales;
- `ON DELETE RESTRICT`;
- bloqueo de fila con `FOR UPDATE`.

**Auditar los ADR** (resultado por spec en [`docs/AUDITORIA_ADR.md`](docs/AUDITORIA_ADR.md)):

```bash
docker compose -f docker-compose.dos-nodos.yml up -d --build
docker compose -f docker-compose.dos-nodos.yml exec servidor composer install
scripts/auditar-adr.sh
```

**Datos de ejemplo para recorrer los módulos:**
- Juan Pérez:
  - tiene la rutina «Fuerza básica 3 días» y la dieta de la semana del 14/12/2026, cuyo lunes supera la meta;
  - su membresía mensual está vigente y está dentro del gimnasio.
- Carlos López tiene la membresía vencida, así que su entrada se rechaza y queda en el historial.
- En Productos:
  - el agua tiene stock bajo (3 unidades);
  - la toalla no tiene movimientos, así que se puede eliminar.

## 🏗️ Arquitectura

### Cliente-Servidor

- **CLIENTE**: Navegador web (HTML, CSS, JavaScript)
  - Presenta la interfaz de usuario
  - Captura datos del usuario
  - Envía peticiones HTTP al servidor
  - Recibe y muestra respuestas

- **SERVIDOR**: PHP + PostgreSQL
  - Procesa peticiones HTTP
  - Ejecuta lógica de negocio
  - Accede a la base de datos
  - Genera respuestas HTML

### Patrón MVC

- **Modelo (Models)**: Acceso a datos (base de datos)
- **Vista (Views)**: Presentación (HTML)
- **Controlador (Controllers)**: Lógica de negocio y coordinación

## 📁 Estructura del Proyecto

```
ClienteServidor/
├── config/
│   └── database.php          # Configuración de conexión PostgreSQL
├── models/                    # Modelos - Acceso a datos
│   ├── Member.php
│   ├── Class.php
│   └── Payment.php
├── controllers/               # Controladores - Lógica de negocio
│   ├── MemberController.php
│   ├── ClassController.php
│   └── PaymentController.php
├── views/                     # Vistas - Interfaz de usuario
│   ├── members/
│   ├── classes/
│   ├── payments/
│   └── layouts/
├── public/                    # Punto de entrada público
│   ├── index.php             # Router principal
│   └── assets/
│       ├── css/
│       │   └── style.css
│       └── js/
│           └── main.js
├── database/
│   └── schema.sql            # Script de creación de base de datos
├── GUIA_ESTUDIANTE.md        # Guía paso a paso para estudiantes
└── README.md                 # Este archivo
```

## 🚀 Requisitos Previos

### Todos los Sistemas Operativos
- PHP 7.4 o superior
- PostgreSQL 12 o superior
- Extensión PDO de PHP habilitada

### Específico por Sistema
- **Linux/macOS**: Servidor web (Apache/Nginx) o PHP built-in server
- **Windows**: XAMPP, WAMP, o PHP built-in server

## 📦 Instalación

### 1. Clonar o descargar el proyecto

```bash
cd ClienteServidor
```

### 2. Configurar la base de datos

Edita `config/database.php` con tus credenciales de PostgreSQL:

```php
private const DB_HOST = 'localhost';
private const DB_NAME = 'gimnasio_db';
private const DB_USER = 'postgres';
private const DB_PASS = 'tu_contraseña';
private const DB_PORT = '5432';
```

### 3. Crear la base de datos

```bash
# Conectar a PostgreSQL
psql -U postgres

# Crear la base de datos
CREATE DATABASE gimnasio_db;

# Salir de psql
\q

# Ejecutar el script SQL
psql -U postgres -d gimnasio_db -f database/schema.sql
```

### 4. Configurar el servidor web

#### Opción A: Usar el script run.sh (Linux/macOS)

```bash
# Desde la raíz del proyecto
./run.sh
```

El script verifica automáticamente los requisitos e inicia el servidor.

#### Opción B: Servidor PHP built-in (Todos los sistemas)

**Linux/macOS:**
```bash
cd public
php -S localhost:8000
```

**Windows (PowerShell o CMD):**
```cmd
cd public
php -S localhost:8000
```

**Windows (XAMPP/WAMP):**
1. Copia el proyecto a `C:\xampp\htdocs\gimnasio` (o `C:\wamp64\www\gimnasio`)
2. Accede a: `http://localhost/gimnasio/public/index.php`

Accede a: `http://localhost:8000/index.php`

#### Opción B: Apache/Nginx (producción)

Configura el DocumentRoot de tu servidor web apuntando a la carpeta `public/`.

**Ejemplo para Apache (.htaccess en public/):**

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

## 🎯 Funcionalidades

### Gestión de Miembros
- Listar todos los miembros
- Crear nuevo miembro
- Editar miembro existente
- Eliminar miembro
- Validación de email único

### Gestión de Clases
- Listar todas las clases
- Crear nueva clase
- Editar clase existente
- Eliminar clase
- Información de horarios e instructores

### Gestión de Pagos
- Listar todos los pagos
- Registrar nuevo pago
- Relación con miembros y tipos de membresía
- Historial de pagos

## 🔄 Flujo de Comunicación Cliente-Servidor

```
1. CLIENTE (Navegador)
   ↓ Envía petición HTTP (GET/POST)
   
2. SERVIDOR (public/index.php - Router)
   ↓ Interpreta URL y delega
   
3. CONTROLADOR (ej: MemberController)
   ↓ Procesa lógica y valida
   
4. MODELO (ej: Member)
   ↓ Ejecuta consultas SQL
   
5. BASE DE DATOS (PostgreSQL)
   ↓ Retorna resultados
   
6. MODELO → CONTROLADOR → VISTA
   ↓ Genera HTML
   
7. SERVIDOR → CLIENTE
   ↓ Envía respuesta HTML
   
8. CLIENTE (Navegador)
   ↓ Renderiza la página
```

## 🛠️ Tecnologías Utilizadas

- **Backend**: PHP 7.4+
- **Base de Datos**: PostgreSQL
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Patrón**: MVC (Modelo-Vista-Controlador)
- **Arquitectura**: Cliente-Servidor

## 📚 Guía para Estudiantes

Consulta `GUIA_ESTUDIANTE.md` para:
- Explicación detallada de la arquitectura Cliente-Servidor
- Explicación del patrón MVC
- Paso a paso para agregar nueva funcionalidad (ejemplo: Gestión de Instructores)
- Código completo para cada paso
- Ejercicios prácticos

## 🪟 Instalación en Windows

Si estás usando Windows, consulta `INSTALACION_WINDOWS.md` para:
- Instalación paso a paso de PHP y PostgreSQL
- Configuración con XAMPP/WAMP
- Solución de problemas comunes en Windows
- Instrucciones específicas para Windows

## 🔒 DevSecOps

El proyecto incluye un pipeline completo de DevSecOps con GitHub Actions:

- ✅ **Análisis de código**: PHP_CodeSniffer y PHPStan
- ✅ **Análisis de seguridad**: Búsqueda de vulnerabilidades y secretos
- ✅ **Pruebas de base de datos**: Validación automática del schema
- ✅ **Build automatizado**: Validación y generación de reportes
- ✅ **Deploy**: Pipeline de despliegue automatizado

Consulta `DEVSECOPS.md` para más detalles sobre el pipeline CI/CD.

## 🖥️ Despliegue en Dos Nodos

El proyecto puede desplegarse en dos nodos separados para demostrar claramente la arquitectura Cliente-Servidor:

- **NODO 1 (Cliente)**: Servidor web con HTML/CSS/JavaScript
- **NODO 2 (Servidor)**: PHP-FPM + PostgreSQL con la aplicación

Consulta `DESPLIEGUE_DOS_NODOS.md` para instrucciones completas de configuración y despliegue.

## 🔒 Seguridad

- **Prepared Statements**: Previene SQL injection
- **Validación en Servidor**: Siempre validar datos en el servidor
- **Sanitización**: Uso de `htmlspecialchars()` para prevenir XSS
- **Validación de Email**: Verificación de formato y unicidad

## 📝 Notas de Desarrollo

- El código está comentado para facilitar el aprendizaje
- Los comentarios indican claramente qué parte es CLIENTE y qué parte es SERVIDOR
- Se sigue el patrón MVC estricto
- La validación se realiza tanto en cliente (UX) como en servidor (seguridad)

## 🐛 Solución de Problemas

### Error de conexión a la base de datos
- **Linux/macOS**: Verifica que PostgreSQL esté ejecutándose (`pg_isready`)
- **Windows**: Verifica el servicio PostgreSQL en "Services" (`services.msc`)
- Confirma las credenciales en `config/database.php`
- Asegúrate de que la base de datos `gimnasio_db` exista
- **Windows**: Verifica que la extensión `pdo_pgsql` esté habilitada en `php.ini`

### Página en blanco
- Verifica los logs de PHP
- Asegúrate de que todas las rutas sean correctas
- Verifica permisos de archivos

### Estilos no se cargan
- Verifica que la ruta `/assets/css/style.css` sea accesible
- Confirma la configuración del servidor web
- **Windows**: Verifica que los archivos estén en la ruta correcta (rutas con barras `/` o `\`)

## 📄 Licencia

Este proyecto es educativo y está diseñado para fines de enseñanza.

## 👥 Autor

@xavicrip
---

**Para más información, consulta `GUIA_ESTUDIANTE.md`**

