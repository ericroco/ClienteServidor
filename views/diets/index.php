<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Dieta Semanal</h2>

<div class="actions">
    <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Nueva Dieta</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Semana</th>
            <th>Meta diaria</th>
            <th>Comidas cargadas</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($plans)) : ?>
            <tr>
                <td colspan="5" class="text-center">No hay dietas registradas</td>
            </tr>
        <?php else : ?>
            <?php foreach ($plans as $plan) : ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($plan['member_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars(DietRules::weekLabel($plan['week_start'])); ?></td>
                    <td><?php echo htmlspecialchars($plan['daily_calorie_target'] . ' kcal'); ?></td>
                    <td><?php echo htmlspecialchars($plan['meal_count'] . ' de ' . count(DietRules::DAY_LABELS) * count(DietRules::MEAL_LABELS)); ?></td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-sm btn-primary">Ver semana</a>
                        <form method="POST" action="/index.php?controller=diet&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Eliminar esta dieta y sus comidas?');">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
