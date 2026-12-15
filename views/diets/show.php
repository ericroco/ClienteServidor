<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
$planId = (string) $plan['id'];
?>

<h2><?php echo htmlspecialchars('Dieta de ' . $plan['member_name']); ?></h2>

<p><?php echo htmlspecialchars('Semana ' . DietRules::weekLabel($plan['week_start']) . ' · meta diaria ' . $target . ' kcal'); ?></p>

<?php if ($daysOverTarget !== []) : ?>
    <div class="alert alert-error">
        <?php echo htmlspecialchars(
            'Superan la meta diaria: '
            . implode(', ', array_map(static fn (int $day): string => DietRules::DAY_LABELS[$day], $daysOverTarget))
        ); ?>
    </div>
<?php endif; ?>

<div class="actions">
    <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Volver a dietas</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Comida</th>
            <?php foreach (DietRules::DAY_LABELS as $dayLabel) : ?>
                <th><?php echo htmlspecialchars($dayLabel); ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach (DietRules::MEAL_LABELS as $mealType => $mealLabel) : ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($mealLabel); ?></strong></td>
                <?php foreach (array_keys(DietRules::DAY_LABELS) as $day) : ?>
                    <td>
                        <?php if (isset($mealGrid[$day][$mealType])) : ?>
                            <?php $slot = $mealGrid[$day][$mealType]; ?>
                            <?php echo htmlspecialchars($slot['description']); ?><br>
                            <small><?php echo htmlspecialchars($slot['calories'] . ' kcal'); ?></small>
                            <form method="POST" action="/index.php?controller=diet&action=removeMeal" class="inline-form">
                                <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                                <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($planId); ?>">
                                <input type="hidden" name="meal_id" value="<?php echo htmlspecialchars((string) $slot['id']); ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                            </form>
                        <?php else : ?>
                            <?php echo htmlspecialchars('-'); ?>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td><strong>Total del día</strong></td>
            <?php foreach ($dailyTotals as $dayTotal) : ?>
                <td>
                    <span class="badge badge-<?php echo htmlspecialchars(DietRules::isOverTarget($dayTotal, $target) ? 'danger' : 'success'); ?>">
                        <?php echo htmlspecialchars($dayTotal . ' kcal'); ?>
                    </span>
                </td>
            <?php endforeach; ?>
        </tr>
    </tbody>
</table>

<h3>Guardar una comida</h3>
<p>Si ese día ya tiene esa comida, se reemplaza.</p>

<form method="POST" action="/index.php?controller=diet&action=saveMeal" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
    <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($planId); ?>">

    <div class="form-group">
        <label for="day_number">Día *</label>
        <select id="day_number" name="day_number" required class="<?php echo htmlspecialchars($fieldClass('day_number')); ?>">
            <?php foreach (DietRules::DAY_LABELS as $dayValue => $dayLabel) : ?>
                <option value="<?php echo htmlspecialchars((string) $dayValue); ?>"<?php echo htmlspecialchars($meal['day_number'] === (string) $dayValue ? ' selected' : ''); ?>><?php echo htmlspecialchars($dayLabel); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('day_number')); ?></span>
    </div>

    <div class="form-group">
        <label for="meal_type">Comida *</label>
        <select id="meal_type" name="meal_type" required class="<?php echo htmlspecialchars($fieldClass('meal_type')); ?>">
            <?php foreach (DietRules::MEAL_LABELS as $typeValue => $typeLabel) : ?>
                <option value="<?php echo htmlspecialchars($typeValue); ?>"<?php echo htmlspecialchars($meal['meal_type'] === $typeValue ? ' selected' : ''); ?>><?php echo htmlspecialchars($typeLabel); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('meal_type')); ?></span>
    </div>

    <div class="form-group">
        <label for="description">Descripción *</label>
        <input type="text" id="description" name="description" required placeholder="Avena con plátano"
               maxlength="<?php echo htmlspecialchars((string) DietRules::DESCRIPTION_MAX_LENGTH); ?>"
               value="<?php echo htmlspecialchars($meal['description']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('description')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('description')); ?></span>
    </div>

    <div class="form-group">
        <label for="calories">Calorías (kcal) *</label>
        <input type="number" id="calories" name="calories" required
               min="<?php echo htmlspecialchars((string) DietRules::CALORIES_MIN); ?>"
               max="<?php echo htmlspecialchars((string) DietRules::CALORIES_MAX); ?>"
               value="<?php echo htmlspecialchars($meal['calories']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('calories')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('calories')); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar comida</button>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
