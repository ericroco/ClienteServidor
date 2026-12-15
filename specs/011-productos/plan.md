# Implementation Plan: Módulo Productos y cierre del taller

**Branch**: `feat/011-productos` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

## Summary

Catálogo de productos de la tienda del gimnasio con entradas y ventas de stock. El stock no se guarda:
la vista `product_stock` lo calcula a partir de los movimientos. Las reglas (SKU, cantidades, stock
suficiente, bloqueo de eliminación) están en `ProductRules`, sin base de datos, y la base las respalda.
La spec cierra el taller con el README, el anexo del guion y el estado del roadmap.

## Constitution Check

| Principio | Cumple | Cómo |
|---|---|---|
| I. Cliente-Servidor | sí | el servidor calcula el stock y pone el precio de la venta |
| III. Seguridad | sí | sentencias preparadas, salidas escapadas, POST + token, 422 |
| IV. Pruebas primero | sí | `ProductRulesTest` y `ProductModelTest` antes del código |
| VII. ADR verificados | sí | auditoría estática y en vivo en verde |

## Decisiones

- **Stock calculado:** una sola fuente de verdad (los movimientos), como `locker_overview`.
- **Venta sin stock negativo:** transacción, `SELECT … FOR UPDATE` sobre el producto e
  `INSERT … SELECT … WHERE stock >= cantidad`; si no inserta, el controlador responde 422.
- **Precio de la venta:** el `INSERT` lo toma de `products.sale_price`, así el formulario no lo puede
  cambiar (ADR-0005).

## Estructura

```text
database/schema.sql                 tablas products y stock_movements, vista product_stock, datos de ejemplo
models/ProductRules.php             validar producto, entrada y venta; stock bajo; bloqueo de eliminación
models/Product.php                  catálogo con stock, SKU repetido, movimientos, venta con bloqueo
controllers/ProductController.php   index, create, store, edit, update, delete, show, addStock, sell
views/products/                     index, create, edit, form_fields, show
README.md, docs/GUION_VIDEO.md      cierre del taller
```

## Modelo de datos: [data-model.md](data-model.md)
