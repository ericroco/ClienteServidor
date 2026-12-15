<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
?>

<h2>Nueva Dieta Semanal</h2>

<form method="POST" action="/index.php?controller=diet&action=store" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>

    <div class="form-group">
        <label for="member_id">Miembro *</label>
        <select id="member_id" name="member_id" required class="<?php echo htmlspecialchars($fieldClass('member_id')); ?>">
            <option value="">Elija un miembro activo</option>
            <?php foreach ($members as $member) : ?>
                <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"<?php echo htmlspecialchars($plan['member_id'] === (string) $member['id'] ? ' selected' : ''); ?>><?php echo htmlspecialchars($member['name'] . ' (' . $member['email'] . ')'); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('member_id')); ?></span>
    </div>

    <div class="form-group">
        <label for="week_start">Semana que empieza el lunes *</label>
        <input type="date" id="week_start" name="week_start" required
               value="<?php echo htmlspecialchars($plan['week_start']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('week_start')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('week_start')); ?></span>
    </div>

    <div class="form-group">
        <label for="daily_calorie_target">Meta diaria (kcal) *</label>
        <input type="number" id="daily_calorie_target" name="daily_calorie_target" required
               min="<?php echo htmlspecialchars((string) DietRules::TARGET_MIN); ?>"
               max="<?php echo htmlspecialchars((string) DietRules::TARGET_MAX); ?>"
               value="<?php echo htmlspecialchars($plan['daily_calorie_target']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('daily_calorie_target')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('daily_calorie_target')); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Crear y cargar comidas</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
