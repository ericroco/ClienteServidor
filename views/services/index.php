<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Servicios del Gimnasio</h2>

<div class="actions">
    <a href="/index.php?controller=service&action=create" class="btn btn-primary">➕ Nuevo Servicio</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Servicio</th>
            <th>Categoría</th>
            <th>Precio</th>
            <th>Duración</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($services)) : ?>
            <tr>
                <td colspan="6" class="text-center">No hay servicios registrados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($services as $service) : ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($service['name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($service['description'] ?? ''); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars(ServiceRules::CATEGORY_LABELS[$service['category']] ?? $service['category']); ?></td>
                    <td><?php echo htmlspecialchars('$' . number_format((float) $service['price'], 2)); ?></td>
                    <td><?php echo htmlspecialchars($service['duration_minutes'] . ' min'); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($service['active'] ? 'success' : 'warning'); ?>">
                            <?php echo htmlspecialchars($service['active'] ? 'Activo' : 'Inactivo'); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=service&action=edit&id=<?php echo htmlspecialchars((string) $service['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=service&action=toggle" class="inline-form">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $service['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-warning"><?php echo htmlspecialchars($service['active'] ? 'Desactivar' : 'Activar'); ?></button>
                        </form>
                        <?php if (!$service['active']) : ?>
                            <form method="POST" action="/index.php?controller=service&action=delete" class="inline-form"
                                  onsubmit="return confirm('¿Eliminar este servicio?');">
                                <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $service['id']); ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
