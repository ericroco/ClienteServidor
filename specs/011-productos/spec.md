# Feature Specification: Módulo Productos · Catálogo y stock, y cierre del taller

**Feature Branch**: `feat/011-productos`

**Created**: 2026-12-14

**Status**: Implemented

**Input**: User description: "Módulo gestionar productos: catálogo, entradas y ventas de stock, y cierre
del taller, sin romper el estilo Cliente-Servidor y pasando por el pipeline DevSecOps y la auditoría de
ADR."

## Clarifications

### Session 2026-12-14

- Q: ¿Dónde vive el stock? → A: no se guarda: se calcula sumando las entradas y restando las ventas en
  la vista `product_stock`, igual que el estado del casillero sale de `locker_overview`.
- Q: ¿Qué precio lleva una venta? → A: el precio de venta del producto en ese momento; lo pone el
  servidor, no el formulario. Una entrada guarda el costo unitario que escribe la recepción.
- Q: ¿Una venta necesita un miembro? → A: no; si se elige uno, tiene que existir.
- Q: ¿Qué cierra el taller? → A: el README describe los cinco módulos nuevos y cómo auditarlos, el
  guion del video suma un anexo con su recorrido y el estado de `plan.md` queda completo.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Mantener el catálogo (Priority: P1)

**Acceptance Scenarios**:

1. **Given** el formulario, **When** crea un producto con un SKU que ya existe (sin importar
   mayúsculas), **Then** responde 422 con «Ya existe un producto con ese SKU».
2. **Given** un producto con movimientos, **When** lo elimina, **Then** avisa «El producto tiene
   movimientos de stock y no se puede eliminar» y el producto sigue.
3. **Given** un producto sin movimientos, **When** lo elimina, **Then** desaparece del catálogo.

### User Story 2 - Mover el stock (Priority: P1)

**Acceptance Scenarios**:

1. **Given** un producto, **When** registra una entrada de 10 unidades, **Then** su stock sube en 10.
2. **Given** un producto con 3 unidades, **When** vende 5, **Then** responde 422 con «Solo hay 3
   unidades en stock» y el stock no cambia.
3. **Given** un producto con stock, **When** vende, **Then** la venta guarda el precio de venta del
   producto y el stock baja.
4. **Given** un producto con 5 unidades o menos, **When** abre el catálogo, **Then** el stock se ve
   como bajo.

## Edge Cases

- Dos ventas simultáneas del último stock: la fila del producto se bloquea con `FOR UPDATE` y el
  `INSERT … SELECT` solo inserta si el stock alcanza; la segunda responde 422 con «El stock acaba de
  cambiar».
- Un producto con movimientos no se puede borrar ni aunque se salte la regla: la clave foránea es
  `ON DELETE RESTRICT`.
- El SKU se guarda en mayúsculas; `sup-whey-01` y `SUP-WHEY-01` son el mismo.

## Requirements *(mandatory)*

- **FR-001**: SKU de 3 a 20 letras, números o guiones, único sin importar mayúsculas (regla e índice
  único `products_unique_sku` sobre `UPPER(sku)`).
- **FR-002**: nombre de hasta 80 caracteres, categoría de la lista y precio de venta de 0 a 1000.
- **FR-003**: entrada y venta de 1 a 1000 unidades; una venta no deja el stock negativo (regla,
  bloqueo de fila e `INSERT` condicionado).
- **FR-004**: no se elimina un producto con movimientos (regla, `DELETE … AND NOT EXISTS` y
  `ON DELETE RESTRICT`).
- **FR-005**: `store`, `update`, `delete`, `addStock` y `sell` solo por POST con token.

## Success Criteria *(mandatory)*

- **SC-001**: `ProductRulesTest` y `ProductModelTest` pasan.
- **SC-002**: la auditoría de ADR sigue en «CUMPLE» con las rutas nuevas.
- **SC-003**: el README y el guion cubren los módulos de las specs 007 a 011.
