# Quickstart: verificar la spec 001

Requisitos: el entorno de la spec 000 en marcha (`docker compose up -d`) y la base con los datos de
ejemplo. Para volver a los datos de ejemplo: `docker compose down -v` y `docker compose up -d`.

## 1. Pruebas automáticas

```bash
docker compose exec app vendor/bin/phpunit
```

Todas en verde. Las de integración (`LockerModelTest`) trabajan dentro de una transacción y no
dejan datos.

## 2. Recorrido en el navegador

1. Abrir <http://localhost:8080> y entrar a **Casilleros**: 6 casilleros, A-02 «Ocupado» por Juan
   Pérez y B-02 «En mantenimiento».
2. **Nuevo Casillero** con `c-01`, «Vestidor mixto», Mediano y `4,50`: aparece `C-01` disponible
   con cuota 4.50.
3. **Nuevo Casillero** con el código `A-01`: el campo código muestra «Ya existe un casillero con
   ese código».
4. **Nuevo Casillero** con la cuota `-3`: el campo cuota muestra «La cuota no puede ser negativa».
5. **Editar** `A-03` y cambiar la ubicación: se guarda sin quejarse del código.
6. **Mantenimiento** en `A-01`: pasa a «En mantenimiento». **Quitar mantenimiento**: vuelve a
   «Disponible».
7. **Mantenimiento** en `A-02`: aviso «El casillero está ocupado…» y nada cambia.
8. **Eliminar** `C-01`: desaparece. **Eliminar** `A-02`: aviso «El casillero tiene asignaciones
   registradas…» sin errores de SQL.

## 3. Formularios protegidos

En Git Bash o en una terminal con `curl`:

```bash
curl -s -o /dev/null -w "%{http_code}\n" "http://localhost:8080/index.php?controller=locker&action=delete&id=1"
curl -s -o /dev/null -w "%{http_code}\n" -X POST -d "id=1" "http://localhost:8080/index.php?controller=locker&action=delete"
curl -s -o /dev/null -w "%{http_code}\n" -X POST -d "id=1&csrf_token=falso" "http://localhost:8080/index.php?controller=locker&action=delete"
```

Respuestas esperadas: `405`, `403` y `403`. El casillero 1 sigue en el listado.

## 4. Escapado de salidas

Crear un casillero con la ubicación `<script>alert(1)</script>`: el listado muestra el texto tal
cual y no ejecuta nada.
