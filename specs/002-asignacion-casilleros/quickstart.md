# Quickstart: verificar la spec 002

Requisitos: el entorno en marcha con los datos de ejemplo. Como esta spec agrega
`docker/php/gimnasio.ini`, la imagen se reconstruye una vez:

```bash
docker compose up -d --build
docker compose exec app vendor/bin/phpunit
```

## Recorrido en el navegador

1. **Asignaciones**: aparece Juan Pérez con `A-02`.
2. **Nueva Asignación**: la lista de casilleros no incluye `A-02` (ocupado) ni `B-02`
   (mantenimiento); la de miembros no incluye a Juan Pérez. La fecha de asignación es hoy.
3. Asignar `A-01` a María García con vencimiento anterior a hoy menos un día: error en el
   vencimiento. Corregir el vencimiento a una fecha futura y guardar: «Casillero asignado».
4. **Casilleros**: `A-01` aparece «Ocupado» por María García.
5. **Asignaciones** → **Liberar** en `A-01`: «Casillero liberado». En **Casilleros**, `A-01` vuelve a
   «Disponible».
6. **Historial** de `A-01`: la asignación de María con su fecha de liberación.

## Reglas con envíos manipulados

Con la sesión del navegador (o con `curl` y un archivo de cookies) se envía a mano:

| Envío | Mensaje esperado |
|---|---|
| casillero `A-02` | El casillero A-02 ya está ocupado |
| casillero `B-02` | El casillero B-02 está en mantenimiento |
| miembro Juan Pérez con `A-03` | Este miembro ya tiene un casillero asignado |
| fecha de asignación de mañana | La fecha de asignación no puede ser futura |
| fecha `2026-02-30` | Escriba una fecha válida |
| GET a `action=store` o `action=release` | 405 |
| POST sin token | 403 |

## Vencidas

```bash
docker compose exec db psql -c "UPDATE locker_assignments SET expires_on = assigned_on WHERE released_on IS NULL"
```

La fila de `A-02` aparece resaltada con «Vencida». Para volver a los datos de ejemplo:
`docker compose down -v` y `docker compose up -d`.
