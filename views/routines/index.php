<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Rutinas de Ejercicios</h2>

<div class="actions">
    <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Nueva Rutina</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Rutina</th>
            <th>Objetivo</th>
            <th>Nivel</th>
            <th>Días por semana</th>
            <th>Miembro</th>
            <th>Ejercicios</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($routines)) : ?>
            <tr>
                <td colspan="7" class="text-center">No hay rutinas registradas</td>
            </tr>
        <?php else : ?>
            <?php foreach ($routines as $routine) : ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($routine['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars(RoutineRules::GOAL_LABELS[$routine['goal']] ?? $routine['goal']); ?></td>
                    <td><?php echo htmlspecialchars(RoutineRules::LEVEL_LABELS[$routine['level']] ?? $routine['level']); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['days_per_week']); ?></td>
                    <td><?php echo htmlspecialchars($routine['member_name'] ?? 'General'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['exercise_count']); ?></td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars((string) $routine['id']); ?>" class="btn btn-sm btn-primary">Ver</a>
                        <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars((string) $routine['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=routine&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Eliminar esta rutina y sus ejercicios?');">
                            <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
