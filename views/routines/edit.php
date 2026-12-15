<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Editar Rutina</h2>

<form method="POST" action="/index.php?controller=routine&action=update" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $routineId); ?>">
    <?php require __DIR__ . '/form_fields.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar</button>
        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars((string) $routineId); ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
