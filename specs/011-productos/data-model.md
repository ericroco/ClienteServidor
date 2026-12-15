# Data Model: Productos

## Tabla `products`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| sku | VARCHAR(20) | obligatorio, en mayúsculas; único sin importar mayúsculas (`products_unique_sku` sobre `UPPER(sku)`) |
| name | VARCHAR(80) | obligatorio |
| category | VARCHAR(20) | `supplement`, `drink`, `snack`, `apparel` o `accessory` (CHECK) |
| sale_price | DECIMAL(10,2) | de 0 a 1000 (CHECK) |
| created_at | TIMESTAMP | fecha de alta |

## Tabla `stock_movements`

| Columna | Tipo | Regla |
|---|---|---|
| id | SERIAL | clave primaria |
| product_id | INTEGER | `REFERENCES products ON DELETE RESTRICT` |
| movement_type | VARCHAR(10) | `entry` o `sale` (CHECK) |
| quantity | INTEGER | de 1 a 1000 (CHECK) |
| unit_price | DECIMAL(10,2) | costo en una entrada, precio de venta en una venta; de 0 a 1000 (CHECK) |
| member_id | INTEGER | comprador opcional de una venta; `ON DELETE SET NULL`; una entrada no lleva miembro (CHECK) |
| moved_on | DATE | fecha del movimiento, la pone el servidor |
| notes | VARCHAR(200) | opcional |

## Vista `product_stock`

Cada producto con `stock` (entradas menos ventas) y `movement_count`. El catálogo, el detalle y la
venta leen el stock de aquí.

## Reglas: dónde se hacen cumplir

| Regla | `ProductRules` | Base de datos |
|---|---|---|
| SKU único | `skuExists` antes de guardar | índice único; el 23505 vuelve como error del campo |
| Venta sin stock negativo | `validateSale` con el stock leído | `FOR UPDATE` + `INSERT … SELECT … WHERE stock >= cantidad` |
| No eliminar con movimientos | `deletionBlocker` | `DELETE … AND NOT EXISTS` y `ON DELETE RESTRICT` |
| Precio de la venta | — | el `INSERT` copia `products.sale_price` |

## Datos de ejemplo

Cinco productos. Cuatro tienen entradas hace dos semanas y algunas ventas. El agua queda con 3
unidades (stock bajo) y la toalla no tiene movimientos, así que se puede eliminar en la demo.
