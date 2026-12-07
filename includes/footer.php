<?php
/**
 * College Event Management System
 * Shared Footer Include
 */

require_once __DIR__ . '/../config/config.php';
?>
    <!-- Shared Footer for standalone pages -->
    <?php if (!isset($hide_footer) || !$hide_footer): ?>
    <footer class="footer-custom border-top py-4 mt-auto">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                    <span class="fw-bold font-serif text-primary"><?php echo SITE_NAME; ?></span> &mdash; <?php echo SITE_TITLE; ?>
                    <p class="text-muted small mb-0 mt-1">Built with Core PHP, MySQL, Bootstrap 5 &amp; JavaScript. Runs locally on XAMPP.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-2 small">
                        <i class="bi bi-mortarboard me-1"></i> Academic Project &bull; <?php echo date('Y'); ?>
                    </span>
                </div>
            </div>
        </div>
    </footer>
    <?php endif; ?>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <!-- Custom Script -->
    <script src="<?php echo url('assets/js/script.js?v=3.4'); ?>"></script>
</body>
</html>

