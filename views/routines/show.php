<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php
$fieldClass = static fn (string $field): string => isset($errors[$field]) ? 'error' : '';
$fieldError = static fn (string $field): string => $errors[$field] ?? '';
$routineId = (string) $routine['id'];
?>

<h2><?php echo htmlspecialchars($routine['name']); ?></h2>

<p>
    <?php echo htmlspecialchars(
        (RoutineRules::GOAL_LABELS[$routine['goal']] ?? $routine['goal'])
        . ' · ' . (RoutineRules::LEVEL_LABELS[$routine['level']] ?? $routine['level'])
        . ' · ' . $routine['days_per_week'] . ' días por semana'
        . ' · ' . ($routine['member_name'] ?? 'Rutina general')
    ); ?>
</p>

<div class="actions">
    <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars($routineId); ?>" class="btn btn-secondary">Editar rutina</a>
    <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver a rutinas</a>
</div>

<?php for ($day = 1; $day <= (int) $routine['days_per_week']; $day++) : ?>
    <h3><?php echo htmlspecialchars('Día ' . $day); ?></h3>
    <table class="table">
        <thead>
            <tr>
                <th>Ejercicio</th>
                <th>Series × repeticiones</th>
                <th>Descanso</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($exercisesByDay[$day])) : ?>
                <tr>
                    <td colspan="4" class="text-center">Sin ejercicios este día</td>
                </tr>
            <?php else : ?>
                <?php foreach ($exercisesByDay[$day] as $row) : ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['exercise']); ?></td>
                        <td><?php echo htmlspecialchars($row['sets'] . ' × ' . $row['reps']); ?></td>
                        <td><?php echo htmlspecialchars($row['rest_seconds'] . ' s'); ?></td>
                        <td class="actions-cell">
                            <form method="POST" action="/index.php?controller=routine&action=removeExercise" class="inline-form">
                                <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
                                <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars($routineId); ?>">
                                <input type="hidden" name="exercise_id" value="<?php echo htmlspecialchars((string) $row['id']); ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
<?php endfor; ?>

<h3>Agregar ejercicio</h3>

<form method="POST" action="/index.php?controller=routine&action=addExercise" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
    <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars($routineId); ?>">

    <div class="form-group">
        <label for="day_number">Día *</label>
        <select id="day_number" name="day_number" required class="<?php echo htmlspecialchars($fieldClass('day_number')); ?>">
            <?php for ($day = 1; $day <= (int) $routine['days_per_week']; $day++) : ?>
                <option value="<?php echo htmlspecialchars((string) $day); ?>"<?php echo htmlspecialchars($exercise['day_number'] === (string) $day ? ' selected' : ''); ?>><?php echo htmlspecialchars('Día ' . $day); ?></option>
            <?php endfor; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($fieldError('day_number')); ?></span>
    </div>

    <div class="form-group">
        <label for="exercise">Ejercicio *</label>
        <input type="text" id="exercise" name="exercise" required placeholder="Sentadilla"
               maxlength="<?php echo htmlspecialchars((string) RoutineRules::EXERCISE_MAX_LENGTH); ?>"
               value="<?php echo htmlspecialchars($exercise['exercise']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('exercise')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('exercise')); ?></span>
    </div>

    <div class="form-group">
        <label for="sets">Series *</label>
        <input type="number" id="sets" name="sets" required
               min="<?php echo htmlspecialchars((string) RoutineRules::SETS_MIN); ?>"
               max="<?php echo htmlspecialchars((string) RoutineRules::SETS_MAX); ?>"
               value="<?php echo htmlspecialchars($exercise['sets']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('sets')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('sets')); ?></span>
    </div>

    <div class="form-group">
        <label for="reps">Repeticiones *</label>
        <input type="number" id="reps" name="reps" required
               min="<?php echo htmlspecialchars((string) RoutineRules::REPS_MIN); ?>"
               max="<?php echo htmlspecialchars((string) RoutineRules::REPS_MAX); ?>"
               value="<?php echo htmlspecialchars($exercise['reps']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('reps')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('reps')); ?></span>
    </div>

    <div class="form-group">
        <label for="rest_seconds">Descanso (segundos) *</label>
        <input type="number" id="rest_seconds" name="rest_seconds" required
               min="<?php echo htmlspecialchars((string) RoutineRules::REST_MIN); ?>"
               max="<?php echo htmlspecialchars((string) RoutineRules::REST_MAX); ?>"
               value="<?php echo htmlspecialchars($exercise['rest_seconds']); ?>"
               class="<?php echo htmlspecialchars($fieldClass('rest_seconds')); ?>">
        <span class="error-message"><?php echo htmlspecialchars($fieldError('rest_seconds')); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Agregar</button>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
