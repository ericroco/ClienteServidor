<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
?>
<div class="form-group">
    <label for="sku">SKU *</label>
    <input type="text" id="sku" name="sku" required placeholder="SUP-WHEY-01"
           maxlength="<?php echo htmlspecialchars((string) ProductRules::SKU_MAX_LENGTH); ?>"
           value="<?php echo htmlspecialchars($product['sku']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('sku')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('sku')); ?></span>
</div>

<div class="form-group">
    <label for="name">Nombre *</label>
    <input type="text" id="name" name="name" required placeholder="Proteína whey 2 lb"
           maxlength="<?php echo htmlspecialchars((string) ProductRules::NAME_MAX_LENGTH); ?>"
           value="<?php echo htmlspecialchars($product['name']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('name')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('name')); ?></span>
</div>

<div class="form-group">
    <label for="category">Categoría *</label>
    <select id="category" name="category" required class="<?php echo htmlspecialchars($fieldClass('category')); ?>">
        <?php foreach (ProductRules::CATEGORY_LABELS as $categoryValue => $categoryLabel) : ?>
            <option value="<?php echo htmlspecialchars($categoryValue); ?>"<?php echo htmlspecialchars($product['category'] === $categoryValue ? ' selected' : ''); ?>><?php echo htmlspecialchars($categoryLabel); ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('category')); ?></span>
</div>

<div class="form-group">
    <label for="sale_price">Precio de venta (USD) *</label>
    <input type="text" id="sale_price" name="sale_price" required inputmode="decimal" placeholder="45.00"
           value="<?php echo htmlspecialchars($product['sale_price']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('sale_price')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('sale_price')); ?></span>
</div>
