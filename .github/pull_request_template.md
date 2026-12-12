## Spec

Closes #N

## Qué cambia y por qué

Resumen breve: qué hace este PR y qué problema resuelve.

## Criterios de aceptación

Copiar los criterios de la ficha de la spec (sección 4 de `plan.md`) y marcarlos.

- [ ] ...

## Resultado del pipeline

| Check | Resultado | Advertencias: riesgo real o falso positivo |
|---|---|---|
| Code Quality & Linting | | |
| Security Analysis | | |
| Database Schema Validation | | |
| Unit Tests | | |
| Build & Final Validation | | |
| Deep Security Analysis | | |

## Comprobaciones

- [ ] Las pruebas nuevas se escribieron antes de la implementación y pasan (`docker compose exec app vendor/bin/phpunit`)
- [ ] Toda consulta con datos variables usa sentencias preparadas y toda salida usa `htmlspecialchars`
- [ ] Las acciones que modifican datos van solo por POST
- [ ] No hay credenciales ni secretos en el código
- [ ] Ningún check de GitHub Actions falla por este cambio (`gh pr checks <número>`)
- [ ] Si cambia `database/schema.sql`: es idempotente y `specs/000-base-del-trabajo/data-model.md` está actualizado
- [ ] El estado de implementación de `plan.md` (sección 8) está actualizado
- [ ] Autorrevisión hecha: leí el diff completo de `main...rama` antes de fusionar
