<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
?>
<div class="form-group">
    <label for="name">Nombre *</label>
    <input type="text" id="name" name="name" required placeholder="Entrenamiento personal"
           maxlength="<?php echo htmlspecialchars((string) ServiceRules::NAME_MAX_LENGTH); ?>"
           value="<?php echo htmlspecialchars($service['name']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('name')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('name')); ?></span>
</div>

<div class="form-group">
    <label for="category">Categoría *</label>
    <select id="category" name="category" required class="<?php echo htmlspecialchars($fieldClass('category')); ?>">
        <?php foreach (ServiceRules::CATEGORY_LABELS as $categoryValue => $categoryLabel) : ?>
            <option value="<?php echo htmlspecialchars($categoryValue); ?>"<?php echo htmlspecialchars($service['category'] === $categoryValue ? ' selected' : ''); ?>><?php echo htmlspecialchars($categoryLabel); ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('category')); ?></span>
</div>

<div class="form-group">
    <label for="price">Precio por sesión (USD) *</label>
    <input type="text" id="price" name="price" required inputmode="decimal" placeholder="15.00"
           value="<?php echo htmlspecialchars($service['price']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('price')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('price')); ?></span>
</div>

<div class="form-group">
    <label for="duration_minutes">Duración (minutos) *</label>
    <input type="number" id="duration_minutes" name="duration_minutes" required
           min="<?php echo htmlspecialchars((string) ServiceRules::DURATION_MIN); ?>"
           max="<?php echo htmlspecialchars((string) ServiceRules::DURATION_MAX); ?>"
           value="<?php echo htmlspecialchars($service['duration_minutes']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('duration_minutes')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('duration_minutes')); ?></span>
</div>

<div class="form-group">
    <label for="description">Descripción</label>
    <textarea id="description" name="description" rows="3"
              maxlength="<?php echo htmlspecialchars((string) ServiceRules::DESCRIPTION_MAX_LENGTH); ?>"
              class="<?php echo htmlspecialchars($fieldClass('description')); ?>"><?php echo htmlspecialchars($service['description']); ?></textarea>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('description')); ?></span>
</div>
