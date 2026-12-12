<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Gestión de Casilleros</h2>

<div class="actions">
    <a href="/index.php?controller=locker&action=create" class="btn btn-primary">➕ Nuevo Casillero</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Código</th>
            <th>Ubicación</th>
            <th>Tamaño</th>
            <th>Cuota mensual</th>
            <th>Estado</th>
            <th>Ocupante</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($lockers)) : ?>
            <tr>
                <td colspan="7" class="text-center">No hay casilleros registrados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($lockers as $locker) : ?>
                <?php $isUnderMaintenance = $locker['state'] === 'maintenance'; ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($locker['code']); ?></strong></td>
                    <td><?php echo htmlspecialchars($locker['location']); ?></td>
                    <td><?php echo htmlspecialchars(LockerRules::SIZE_LABELS[$locker['size']] ?? $locker['size']); ?></td>
                    <td><?php echo htmlspecialchars('$' . number_format((float) $locker['monthly_fee'], 2)); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars(LockerRules::STATE_BADGES[$locker['state']] ?? 'warning'); ?>">
                            <?php echo htmlspecialchars(LockerRules::STATE_LABELS[$locker['state']] ?? $locker['state']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($locker['member_name'] ?? '-'); ?></td>
                    <td class="actions-cell">
                        <?php if ($locker['state'] === 'available') : ?>
                            <a href="/index.php?controller=locker_assignment&action=create&locker_id=<?php echo htmlspecialchars((string) $locker['id']); ?>" class="btn btn-sm btn-primary">Asignar</a>
                        <?php endif; ?>
                        <a href="/index.php?controller=locker_assignment&action=history&locker_id=<?php echo htmlspecialchars((string) $locker['id']); ?>" class="btn btn-sm btn-secondary">Historial</a>
                        <a href="/index.php?controller=locker&action=edit&id=<?php echo htmlspecialchars((string) $locker['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=locker&action=maintenance" class="inline-form">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">
                            <input type="hidden" name="under_maintenance" value="<?php echo htmlspecialchars($isUnderMaintenance ? '0' : '1'); ?>">
                            <button type="submit" class="btn btn-sm btn-warning"><?php echo htmlspecialchars($isUnderMaintenance ? 'Quitar mantenimiento' : 'Mantenimiento'); ?></button>
                        </form>
                        <form method="POST" action="/index.php?controller=locker&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Eliminar este casillero?');">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
