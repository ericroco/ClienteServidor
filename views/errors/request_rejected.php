<?php require __DIR__ . '/../layouts/header.php'; ?>

<h2>No se pudo completar la solicitud</h2>

<p class="error-message"><?php echo htmlspecialchars($rejectionMessage); ?></p>

<div class="actions">
    <a href="/index.php" class="btn btn-secondary">Volver al inicio</a>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
