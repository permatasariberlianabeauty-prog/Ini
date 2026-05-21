<?php
/**
 * NOXARA - Footer Component
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}
?>
    </div><!-- /.app-container -->
    
    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>
    
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay hidden">
        <div class="loader-spinner">
            <div class="spinner-ring"></div>
            <span class="loader-text">Memproses...</span>
        </div>
    </div>
    
    <!-- Scripts -->
    <script>
        const APP = {
            baseUrl: '<?= BASE_URL ?>',
            assetsUrl: '<?= ASSETS_URL ?>',
            csrfToken: '<?= csrf_token() ?>',
            userId: <?= current_user_id() ?? 'null' ?>,
            isLoggedIn: <?= is_logged_in() ? 'true' : 'false' ?>
        };
    </script>
    <script src="<?= asset('js/main.js') ?>?v=<?= APP_VERSION ?>"></script>
    <script src="<?= asset('js/animations.js') ?>?v=<?= APP_VERSION ?>"></script>
    <script src="<?= asset('js/mobile.js') ?>?v=<?= APP_VERSION ?>"></script>
    
    <?php if (isset($extraScripts)): ?>
        <?= $extraScripts ?>
    <?php endif; ?>
    
    <!-- Service Worker -->
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/service-worker.js')
                .catch(err => console.log('SW registration failed:', err));
        }
    </script>
</body>
</html>
