<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
?>

<h2>Accesos al Gimnasio</h2>

<div class="actions">
    <a href="/index.php?controller=access&action=history" class="btn btn-secondary">Ver historial</a>
</div>

<h3>Registrar entrada</h3>
<p>El servidor revisa que el miembro esté activo, tenga la membresía vigente y no esté dentro. Si no cumple, el rechazo queda registrado.</p>

<form method="POST" action="/index.php?controller=access&action=store" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>

    <div class="form-group">
        <label for="member_id">Miembro que llega *</label>
        <select id="member_id" name="member_id" required class="<?php echo htmlspecialchars($fieldClass('member_id')); ?>">
            <option value="">Elija un miembro</option>
            <?php foreach ($members as $member) : ?>
                <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"<?php echo htmlspecialchars($entry['member_id'] === (string) $member['id'] ? ' selected' : ''); ?>><?php echo htmlspecialchars($member['name'] . ' (' . AccessRules::memberStatusLabel($member['status']) . ')'); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('member_id')); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar entrada</button>
    </div>
</form>

<h3><?php echo htmlspecialchars('Dentro ahora (' . count($inside) . ')'); ?></h3>

<table class="table">
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Entrada</th>
            <th>Tiempo dentro</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($inside)) : ?>
            <tr>
                <td colspan="4" class="text-center">No hay nadie dentro del gimnasio</td>
            </tr>
        <?php else : ?>
            <?php foreach ($inside as $visit) : ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($visit['member_name']); ?></strong><br>
                        <small class="muted"><?php echo htmlspecialchars($visit['member_email']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars(AccessRules::displayTime($visit['checked_in_at'])); ?></td>
                    <td><?php echo htmlspecialchars(AccessRules::stayLabel($visit['checked_in_at'], null, $now)); ?></td>
                    <td class="actions-cell">
                        <form method="POST" action="/index.php?controller=access&action=checkOut" class="inline-form">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $visit['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-warning">Registrar salida</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
