<?php
if (!defined('AUTH_CHECK')) {
    die('Access denied - include admin_header.php first');
}
?>
            </main>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer mt-auto py-3 bg-light border-top">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <span class="text-muted">&copy; <?= date('Y') ?> EurosBnks Admin Console</span>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">
                        Last Login: <?= date('d/m/Y H:i', strtotime($_SESSION['last_login'] ?? 'now')) ?> | 
                        Session: <?= htmlspecialchars(session_id()) ?>
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (for legacy compatibility) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../js/admin.js"></script>
    
    <!-- Additional JS -->
    <?php if (isset($additional_js)): ?>
        <?php foreach ($additional_js as $js_file): ?>
        <script src="<?= htmlspecialchars($js_file) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Real-time Updates (if enabled) -->
    <?php if (isset($enable_realtime) && $enable_realtime): ?>
    <script>
    // Auto-refresh for real-time data
    setInterval(function() {
        if (typeof window.refreshData === 'function') {
            window.refreshData();
        }
    }, 30000); // 30 seconds
    </script>
    <?php endif; ?>

</body>
</html>