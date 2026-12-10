<?php
/**
 * includes/not_found.php
 * Renders a clean 404-style "Not Found" message for invalid or missing record IDs.
 */

function render_not_found($heading, $message, $back_url = 'index.php', $back_label = 'Go Back')
{
    http_response_code(404);
    $page_title = 'Not Found';
    include __DIR__ . '/header.php';
    ?>
    <div class="row justify-content-center my-5">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm text-center p-4 p-md-5">
                <div class="display-4 fw-bold text-primary mb-2">404</div>
                <h3 class="fw-bold mb-2"><?php echo e($heading); ?></h3>
                <p class="text-muted mb-4"><?php echo e($message); ?></p>
                <div>
                    <a href="<?php echo e($back_url); ?>" class="btn btn-primary px-4">
                        <i class="bi bi-arrow-left me-1"></i><?php echo e($back_label); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php
    include __DIR__ . '/footer.php';
    exit;
}
