<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
?>
<div class="form-group">
    <label for="name">Nombre *</label>
    <input type="text" id="name" name="name" required placeholder="Fuerza básica 3 días"
           maxlength="<?php echo htmlspecialchars((string) RoutineRules::NAME_MAX_LENGTH); ?>"
           value="<?php echo htmlspecialchars($routine['name']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('name')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('name')); ?></span>
</div>

<div class="form-group">
    <label for="goal">Objetivo *</label>
    <select id="goal" name="goal" required class="<?php echo htmlspecialchars($fieldClass('goal')); ?>">
        <?php foreach (RoutineRules::GOAL_LABELS as $goalValue => $goalLabel) : ?>
            <option value="<?php echo htmlspecialchars($goalValue); ?>"<?php echo htmlspecialchars($routine['goal'] === $goalValue ? ' selected' : ''); ?>><?php echo htmlspecialchars($goalLabel); ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('goal')); ?></span>
</div>

<div class="form-group">
    <label for="level">Nivel *</label>
    <select id="level" name="level" required class="<?php echo htmlspecialchars($fieldClass('level')); ?>">
        <?php foreach (RoutineRules::LEVEL_LABELS as $levelValue => $levelLabel) : ?>
            <option value="<?php echo htmlspecialchars($levelValue); ?>"<?php echo htmlspecialchars($routine['level'] === $levelValue ? ' selected' : ''); ?>><?php echo htmlspecialchars($levelLabel); ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('level')); ?></span>
</div>

<div class="form-group">
    <label for="days_per_week">Días por semana *</label>
    <input type="number" id="days_per_week" name="days_per_week" required
           min="<?php echo htmlspecialchars((string) RoutineRules::DAYS_MIN); ?>"
           max="<?php echo htmlspecialchars((string) RoutineRules::DAYS_MAX); ?>"
           value="<?php echo htmlspecialchars($routine['days_per_week']); ?>"
           class="<?php echo htmlspecialchars($fieldClass('days_per_week')); ?>">
    <span class="error-message"><?php echo htmlspecialchars($fieldError('days_per_week')); ?></span>
</div>

<div class="form-group">
    <label for="member_id">Miembro</label>
    <select id="member_id" name="member_id" class="<?php echo htmlspecialchars($fieldClass('member_id')); ?>">
        <option value="">Rutina general (sin miembro)</option>
        <?php foreach ($members as $member) : ?>
            <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"<?php echo htmlspecialchars($routine['member_id'] === (string) $member['id'] ? ' selected' : ''); ?>><?php echo htmlspecialchars($member['name'] . ' (' . $member['email'] . ')'); ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error-message"><?php echo htmlspecialchars($fieldError('member_id')); ?></span>
</div>
