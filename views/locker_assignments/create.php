<?php
require_once __DIR__ . '/../layouts/header.php';
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
?>

<h2>Nueva Asignación</h2>

<?php if (empty($availableLockers)) : ?>
    <p class="error-message">No hay casilleros disponibles: libere uno o quite un mantenimiento.</p>
<?php endif; ?>
<?php if (empty($eligibleMembers)) : ?>
    <p class="error-message">No hay miembros activos sin casillero.</p>
<?php endif; ?>

<form method="POST" action="/index.php?controller=locker_assignment&action=store" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>

    <div class="form-group">
        <label for="locker_id">Casillero disponible *</label>
        <select id="locker_id" name="locker_id" required class="<?php echo htmlspecialchars($fieldClass('locker_id')); ?>">
            <option value="">Elija un casillero</option>
            <?php foreach ($availableLockers as $availableLocker) : ?>
                <?php $isSelected = (string) $availableLocker['id'] === $assignment['locker_id']; ?>
                <option value="<?php echo htmlspecialchars((string) $availableLocker['id']); ?>"<?php echo htmlspecialchars($isSelected ? ' selected' : ''); ?>>
                    <?php echo htmlspecialchars(sprintf(
                        '%s · %s · %s · $%s',
                        $availableLocker['code'],
                        $availableLocker['location'],
                        LockerRules::SIZE_LABELS[$availableLocker['size']] ?? $availableLocker['size'],
                        number_format((float) $availableLocker['monthly_fee'], 2)
                    )); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('locker_id')); ?></span>
    </div>

    <div class="form-group">
        <label for="member_id">Miembro activo sin casillero *</label>
        <select id="member_id" name="member_id" required class="<?php echo htmlspecialchars($fieldClass('member_id')); ?>">
            <option value="">Elija un miembro</option>
            <?php foreach ($eligibleMembers as $eligibleMember) : ?>
                <?php $isSelected = (string) $eligibleMember['id'] === $assignment['member_id']; ?>
                <option value="<?php echo htmlspecialchars((string) $eligibleMember['id']); ?>"<?php echo htmlspecialchars($isSelected ? ' selected' : ''); ?>>
                    <?php echo htmlspecialchars($eligibleMember['name'] . ' (' . $eligibleMember['email'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('member_id')); ?></span>
    </div>

    <div class="form-group">
        <label for="assigned_on">Fecha de asignación *</label>
        <input type="date" id="assigned_on" name="assigned_on" required
               max="<?php echo htmlspecialchars($today); ?>"
               value="<?php echo htmlspecialchars($assignment['assigned_on']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('assigned_on')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('assigned_on')); ?></span>
    </div>

    <div class="form-group">
        <label for="expires_on">Vencimiento (opcional)</label>
        <input type="date" id="expires_on" name="expires_on"
               value="<?php echo htmlspecialchars($assignment['expires_on']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('expires_on')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('expires_on')); ?></span>
    </div>

    <div class="form-group">
        <label for="notes">Notas</label>
        <textarea id="notes" name="notes" rows="3"
                  maxlength="<?php echo htmlspecialchars((string) LockerAssignmentRules::NOTES_MAX_LENGTH); ?>"
                  class="<?php echo htmlspecialchars($fieldClass('notes')); ?>"><?php echo htmlspecialchars($assignment['notes']); ?></textarea>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('notes')); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Asignar</button>
        <a href="/index.php?controller=locker_assignment&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
