<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Historial de Accesos</h2>

<p><?php echo htmlspecialchars('Últimas ' . $historyLimit . ' visitas y últimos ' . $historyLimit . ' rechazos.'); ?></p>

<div class="actions">
    <a href="/index.php?controller=access&action=index" class="btn btn-secondary">Volver a Accesos</a>
</div>

<h3>Visitas</h3>

<table class="table">
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Entrada</th>
            <th>Salida</th>
            <th>Tiempo dentro</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($visits)) : ?>
            <tr>
                <td colspan="4" class="text-center">Todavía no hay visitas registradas</td>
            </tr>
        <?php else : ?>
            <?php foreach ($visits as $visit) : ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($visit['member_name']); ?><br>
                        <small class="muted"><?php echo htmlspecialchars($visit['member_email']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars(AccessRules::displayTime($visit['checked_in_at'])); ?></td>
                    <td>
                        <?php if ($visit['checked_out_at'] === null) : ?>
                            <span class="badge badge-info"><?php echo htmlspecialchars('Dentro'); ?></span>
                        <?php else : ?>
                            <?php echo htmlspecialchars(AccessRules::displayTime($visit['checked_out_at'])); ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars(AccessRules::stayLabel($visit['checked_in_at'], $visit['checked_out_at'], $now)); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3>Entradas rechazadas</h3>

<table class="table">
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Intento</th>
            <th>Motivo</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rejections)) : ?>
            <tr>
                <td colspan="3" class="text-center">No hay entradas rechazadas</td>
            </tr>
        <?php else : ?>
            <?php foreach ($rejections as $rejection) : ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($rejection['member_name']); ?><br>
                        <small class="muted"><?php echo htmlspecialchars($rejection['member_email']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars(AccessRules::displayTime($rejection['attempted_at'])); ?></td>
                    <td>
                        <span class="badge badge-danger"><?php echo htmlspecialchars(AccessRules::REJECTION_LABELS[$rejection['reason']] ?? $rejection['reason']); ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
