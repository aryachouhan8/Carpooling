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
<!-- Base URL for fetch() requests -->
<script>window.CARPOOL_BASE_URL = <?php echo json_encode($base_url); ?>;</script>
<!-- Custom Vanilla JS (cache-busted so updates load immediately) -->
<?php $js_ver = @filemtime(__DIR__ . '/../assets/js/validation.js') ?: time(); ?>
<script src="<?php echo e($base_url); ?>assets/js/validation.js?v=<?php echo e($js_ver); ?>"></script>
</body>
</html>
