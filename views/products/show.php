<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php
$entryClass = static fn (string $field): string => isset($entryErrors[$field]) ? 'error' : '';
$entryError = static fn (string $field): string => $entryErrors[$field] ?? '';
$saleClass = static fn (string $field): string => isset($saleErrors[$field]) ? 'error' : '';
$saleError = static fn (string $field): string => $saleErrors[$field] ?? '';
$productId = (string) $product['id'];
$stock = (int) $product['stock'];
?>

<h2><?php echo htmlspecialchars($product['name']); ?></h2>

<p>
    <code><?php echo htmlspecialchars($product['sku']); ?></code> ·
    <?php echo htmlspecialchars((ProductRules::CATEGORY_LABELS[$product['category']] ?? $product['category']) . ' · precio de venta $' . $product['sale_price']); ?> ·
    <span class="badge badge-<?php echo htmlspecialchars(ProductRules::isLowStock($stock) ? 'warning' : 'success'); ?>">
        <?php echo htmlspecialchars('Stock: ' . $stock); ?>
    </span>
</p>

<div class="actions">
    <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Volver a Productos</a>
</div>

<h3>Registrar entrada</h3>

<form method="POST" action="/index.php?controller=product&action=addStock" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($productId); ?>">

    <div class="form-group">
        <label for="entry_quantity">Unidades *</label>
        <input type="number" id="entry_quantity" name="quantity" required
               min="<?php echo htmlspecialchars((string) ProductRules::QUANTITY_MIN); ?>"
               max="<?php echo htmlspecialchars((string) ProductRules::QUANTITY_MAX); ?>"
               value="<?php echo htmlspecialchars($entry['quantity']); ?>"
               class="<?php echo htmlspecialchars($entryClass('quantity')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($entryError('quantity')); ?></span>
    </div>

    <div class="form-group">
        <label for="unit_cost">Costo unitario (USD) *</label>
        <input type="text" id="unit_cost" name="unit_cost" required inputmode="decimal" placeholder="1.20"
               value="<?php echo htmlspecialchars($entry['unit_cost']); ?>"
               class="<?php echo htmlspecialchars($entryClass('unit_cost')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($entryError('unit_cost')); ?></span>
    </div>

    <div class="form-group">
        <label for="entry_notes">Notas</label>
        <input type="text" id="entry_notes" name="notes" placeholder="Proveedor o factura"
               maxlength="<?php echo htmlspecialchars((string) ProductRules::NOTES_MAX_LENGTH); ?>"
               value="<?php echo htmlspecialchars($entry['notes']); ?>"
               class="<?php echo htmlspecialchars($entryClass('notes')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($entryError('notes')); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar entrada</button>
    </div>
</form>

<h3>Registrar venta</h3>
<p><?php echo htmlspecialchars('El servidor cobra el precio de venta del producto ($' . $product['sale_price'] . ') y no deja vender más de lo que hay en stock.'); ?></p>

<form method="POST" action="/index.php?controller=product&action=sell" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($productId); ?>">

    <div class="form-group">
        <label for="sale_quantity">Unidades *</label>
        <input type="number" id="sale_quantity" name="quantity" required
               min="<?php echo htmlspecialchars((string) ProductRules::QUANTITY_MIN); ?>"
               max="<?php echo htmlspecialchars((string) ProductRules::QUANTITY_MAX); ?>"
               value="<?php echo htmlspecialchars($sale['quantity']); ?>"
               class="<?php echo htmlspecialchars($saleClass('quantity')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($saleError('quantity')); ?></span>
    </div>

    <div class="form-group">
        <label for="member_id">Miembro que compra</label>
        <select id="member_id" name="member_id" class="<?php echo htmlspecialchars($saleClass('member_id')); ?>">
            <option value="">Venta sin miembro</option>
            <?php foreach ($buyers as $buyer) : ?>
                <option value="<?php echo htmlspecialchars((string) $buyer['id']); ?>"<?php echo htmlspecialchars($sale['member_id'] === (string) $buyer['id'] ? ' selected' : ''); ?>><?php echo htmlspecialchars($buyer['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($saleError('member_id')); ?></span>
    </div>

    <div class="form-group">
        <label for="sale_notes">Notas</label>
        <input type="text" id="sale_notes" name="notes"
               maxlength="<?php echo htmlspecialchars((string) ProductRules::NOTES_MAX_LENGTH); ?>"
               value="<?php echo htmlspecialchars($sale['notes']); ?>"
               class="<?php echo htmlspecialchars($saleClass('notes')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($saleError('notes')); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar venta</button>
    </div>
</form>

<h3>Movimientos</h3>

<table class="table">
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Tipo</th>
            <th>Unidades</th>
            <th>Precio unitario</th>
            <th>Total</th>
            <th>Miembro</th>
            <th>Notas</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($movements)) : ?>
            <tr>
                <td colspan="7" class="text-center">Este producto todavía no tiene movimientos</td>
            </tr>
        <?php else : ?>
            <?php foreach ($movements as $movement) : ?>
                <tr>
                    <td><?php echo htmlspecialchars($movement['moved_on']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($movement['movement_type'] === 'entry' ? 'info' : 'success'); ?>">
                            <?php echo htmlspecialchars(ProductRules::MOVEMENT_LABELS[$movement['movement_type']] ?? $movement['movement_type']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars((string) $movement['quantity']); ?></td>
                    <td><?php echo htmlspecialchars('$' . $movement['unit_price']); ?></td>
                    <td><?php echo htmlspecialchars('$' . ProductRules::movementTotal($movement)); ?></td>
                    <td><?php echo htmlspecialchars($movement['member_name'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($movement['notes'] ?? ''); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
