<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Solicitud rechazada</h2>

<p class="error-message"><?php echo htmlspecialchars($rejectionMessage); ?></p>

<div class="actions">
    <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Volver a Casilleros</a>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
