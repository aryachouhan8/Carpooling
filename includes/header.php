<?php
/**
 * includes/header.php
 * Reusable HTML5 header, Bootstrap 5 CSS CDN, custom CSS, and navbar.
 */

if (!isset($page_title)) {
    $page_title = 'Online Car Pooling System';
}

$base_url = defined('BASE_URL') ? BASE_URL : '/carpool/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> | CarPool</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e($base_url); ?>assets/favicon.svg">
    <!-- Bootstrap 5 CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS3 Theme -->
    <link rel="stylesheet" href="<?php echo e($base_url); ?>assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<?php include __DIR__ . '/navbar.php'; ?>

<main class="container py-4 flex-grow-1">
    <?php if (isset($_SESSION['flash'])): ?>
        <?php
            $flash_type = ($_SESSION['flash']['type'] ?? '') === 'success' ? 'success' : 'danger';
        ?>
        <div class="alert alert-<?php echo $flash_type; ?> alert-dismissible fade show shadow-sm" role="alert">
            <?php echo e($_SESSION['flash']['message'] ?? ''); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
