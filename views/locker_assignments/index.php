<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Asignaciones de Casilleros</h2>

<div class="actions">
    <a href="/index.php?controller=locker_assignment&action=create" class="btn btn-primary">➕ Nueva Asignación</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Casillero</th>
            <th>Miembro</th>
            <th>Asignado</th>
            <th>Vence</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($assignments)) : ?>
            <tr>
                <td colspan="5" class="text-center">No hay casilleros asignados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($assignments as $assignment) : ?>
                <tr class="<?php echo htmlspecialchars($assignment['is_expired'] ? 'row-expired' : ''); ?>">
                    <td>
                        <strong><?php echo htmlspecialchars($assignment['locker_code']); ?></strong><br>
                        <small class="muted"><?php echo htmlspecialchars($assignment['locker_location']); ?></small>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($assignment['member_name']); ?><br>
                        <small class="muted"><?php echo htmlspecialchars($assignment['member_email']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($assignment['assigned_on']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($assignment['expires_on'] ?? 'Sin vencimiento'); ?>
                        <?php if ($assignment['is_expired']) : ?>
                            <span class="badge badge-danger">Vencida</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=locker_assignment&action=history&locker_id=<?php echo htmlspecialchars((string) $assignment['locker_id']); ?>" class="btn btn-sm btn-secondary">Historial</a>
                        <form method="POST" action="/index.php?controller=locker_assignment&action=release" class="inline-form"
                              onsubmit="return confirm('¿Liberar este casillero?');">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $assignment['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-warning">Liberar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
