<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Nuevo Producto</h2>

<form method="POST" action="/index.php?controller=product&action=store" class="form">
    <?php require __DIR__ . '/../partials/csrf_field.php'; ?>
    <?php require __DIR__ . '/form_fields.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
