<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Productos</h2>

<div class="actions">
    <a href="/index.php?controller=product&action=create" class="btn btn-primary">➕ Nuevo Producto</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>SKU</th>
            <th>Producto</th>
            <th>Categoría</th>
            <th>Precio de venta</th>
            <th>Stock</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)) : ?>
            <tr>
                <td colspan="6" class="text-center">No hay productos registrados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($products as $product) : ?>
                <?php $stock = (int) $product['stock']; ?>
                <tr>
                    <td><code><?php echo htmlspecialchars($product['sku']); ?></code></td>
                    <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars(ProductRules::CATEGORY_LABELS[$product['category']] ?? $product['category']); ?></td>
                    <td><?php echo htmlspecialchars('$' . $product['sale_price']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars(ProductRules::isLowStock($stock) ? 'warning' : 'success'); ?>">
                            <?php echo htmlspecialchars($stock . (ProductRules::isLowStock($stock) ? ' (bajo)' : '')); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=product&action=show&id=<?php echo htmlspecialchars((string) $product['id']); ?>" class="btn btn-sm btn-primary">Stock</a>
                        <a href="/index.php?controller=product&action=edit&id=<?php echo htmlspecialchars((string) $product['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=product&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Eliminar este producto?');">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $product['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
