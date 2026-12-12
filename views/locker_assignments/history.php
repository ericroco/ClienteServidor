<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Historial del casillero <?php echo htmlspecialchars($locker['code']); ?></h2>

<p>
    <?php echo htmlspecialchars($locker['location']); ?> ·
    <span class="badge badge-<?php echo htmlspecialchars(LockerRules::STATE_BADGES[$locker['state']] ?? 'warning'); ?>">
        <?php echo htmlspecialchars(LockerRules::STATE_LABELS[$locker['state']] ?? $locker['state']); ?>
    </span>
</p>

<div class="actions">
    <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Volver a Casilleros</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Asignado</th>
            <th>Vence</th>
            <th>Liberado</th>
            <th>Estado</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($history)) : ?>
            <tr>
                <td colspan="5" class="text-center">Este casillero todavía no tiene asignaciones</td>
            </tr>
        <?php else : ?>
            <?php foreach ($history as $entry) : ?>
                <?php $isActive = $entry['released_on'] === null; ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($entry['member_name']); ?><br>
                        <small class="muted"><?php echo htmlspecialchars($entry['member_email']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($entry['assigned_on']); ?></td>
                    <td><?php echo htmlspecialchars($entry['expires_on'] ?? 'Sin vencimiento'); ?></td>
                    <td><?php echo htmlspecialchars($entry['released_on'] ?? '-'); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($isActive ? 'info' : 'success'); ?>">
                            <?php echo htmlspecialchars($isActive ? 'Activa' : 'Liberada'); ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
