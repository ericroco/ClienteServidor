<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
?>
<div class="form-group">
    <label for="code">Código *</label>
    <input type="text" id="code" name="code" required placeholder="A-01"
           maxlength="<?php echo htmlspecialchars((string) LockerRules::CODE_MAX_LENGTH); ?>"
           value="<?php echo htmlspecialchars($locker['code']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('code')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('code')); ?></span>
</div>

<div class="form-group">
    <label for="location">Ubicación *</label>
    <input type="text" id="location" name="location" required placeholder="Vestidor hombres"
           maxlength="<?php echo htmlspecialchars((string) LockerRules::LOCATION_MAX_LENGTH); ?>"
           value="<?php echo htmlspecialchars($locker['location']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('location')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('location')); ?></span>
</div>

<div class="form-group">
    <label for="size">Tamaño *</label>
    <select id="size" name="size" required class="<?php echo htmlspecialchars($fieldClass('size')); ?>">
        <?php foreach (LockerRules::SIZE_LABELS as $sizeValue => $sizeLabel) : ?>
            <option value="<?php echo htmlspecialchars($sizeValue); ?>"<?php echo htmlspecialchars($locker['size'] === $sizeValue ? ' selected' : ''); ?>><?php echo htmlspecialchars($sizeLabel); ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('size')); ?></span>
</div>

<div class="form-group">
    <label for="monthly_fee">Cuota mensual (USD) *</label>
    <input type="text" id="monthly_fee" name="monthly_fee" required inputmode="decimal" placeholder="5.00"
           value="<?php echo htmlspecialchars($locker['monthly_fee']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('monthly_fee')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('monthly_fee')); ?></span>
</div>

<div class="form-group">
    <label for="notes">Notas</label>
    <textarea id="notes" name="notes" rows="3"
              maxlength="<?php echo htmlspecialchars((string) LockerRules::NOTES_MAX_LENGTH); ?>"
              class="<?php echo htmlspecialchars($fieldClass('notes')); ?>"><?php echo htmlspecialchars($locker['notes']); ?></textarea>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('notes')); ?></span>
</div>
