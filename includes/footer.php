<?php
/**
 * includes/footer.php
 * Reusable footer with Bootstrap 5 JS bundle and custom validation script.
 */

$base_url = defined('BASE_URL') ? BASE_URL : '/carpool/';
?>
</main>

<footer class="bg-dark text-light py-3 mt-auto">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center small">
        <div>
            &copy; <?php echo date('Y'); ?> <strong>Online Car Pooling System</strong>
        </div>
        <div class="text-white-50 mt-1 mt-md-0">
            College Mini Project &bull; PHP 8 + MySQL + Bootstrap 5
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle via CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom Vanilla JS -->
<script src="<?php echo e($base_url); ?>assets/js/validation.js"></script>
</body>
</html>
