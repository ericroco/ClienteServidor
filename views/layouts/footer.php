    </main>
    
    <footer class="footer">
        <div class="container">
            <p>Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC</p>
            <p><small>CLIENTE: Navegador Web | SERVIDOR: PHP + PostgreSQL</small></p>
            <?php if (getenv('SHOW_NODE_INFO') === 'true') : ?>
                <p class="node-info"><small>
                    Nodo servidor: <?php echo htmlspecialchars($_SERVER['SERVER_ADDR'] ?? '-'); ?> ·
                    Petición recibida desde: <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '-'); ?> ·
                    Navegador original: <?php echo htmlspecialchars($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '-'); ?>
                </small></p>
            <?php endif; ?>
        </div>
    </footer>
    
    <script src="/assets/js/main.js"></script>
</body>
</html>




