<?php
/**
 * select_city.php
 * Lets logged-in users choose their city (required if missing) or change it later.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'Select City';
$user_id = (int)$_SESSION['user_id'];
$current_city_id = !empty($_SESSION['user_city_id']) ? (int)$_SESSION['user_city_id'] : 0;
$errors = [];

// Fetch all cities
$c_stmt = mysqli_prepare($conn, 'SELECT id, name, state FROM cities ORDER BY name ASC');
mysqli_stmt_execute($c_stmt);
$cities = mysqli_fetch_all(mysqli_stmt_get_result($c_stmt), MYSQLI_ASSOC);
mysqli_stmt_close($c_stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_city_id = (int)($_POST['city_id'] ?? 0);
    $current_city_id = $selected_city_id;

    if ($selected_city_id <= 0) {
        $errors[] = 'Please select a valid city.';
    } else {
        $chk_stmt = mysqli_prepare($conn, 'SELECT id, name FROM cities WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($chk_stmt, 'i', $selected_city_id);
        mysqli_stmt_execute($chk_stmt);
        $city_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_stmt));
        mysqli_stmt_close($chk_stmt);

        if (!$city_row) {
            $errors[] = 'Selected city does not exist.';
        } else {
            $upd_stmt = mysqli_prepare($conn, 'UPDATE users SET city_id = ? WHERE id = ?');
            mysqli_stmt_bind_param($upd_stmt, 'ii', $selected_city_id, $user_id);

            if (mysqli_stmt_execute($upd_stmt)) {
                mysqli_stmt_close($upd_stmt);
                $_SESSION['user_city_id'] = (int)$city_row['id'];
                $_SESSION['user_city_name'] = $city_row['name'];
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => 'Your city has been set to ' . $city_row['name'] . '.',
                ];

                if (($_SESSION['user_role'] ?? 'user') === 'admin') {
                    header('Location: admin/admin_dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                $errors[] = 'Could not update your city. Please try again.';
            }
            mysqli_stmt_close($upd_stmt);
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold text-center mb-1">
                    <i class="bi bi-geo-alt-fill text-primary me-1"></i>Choose Your City
                </h3>
                <p class="text-muted small text-center mb-4">
                    Select your primary city so we can show upcoming rides near you by default.
                </p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="cityForm" action="select_city.php" method="POST" novalidate>
                    <div class="mb-3">
                        <label for="city_id" class="form-label fw-semibold">City</label>
                        <select class="form-select" id="city_id" name="city_id" required>
                            <option value="">-- Select City --</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?php echo e($c['id']); ?>" <?php echo $current_city_id === (int)$c['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($c['name']); ?> (<?php echo e($c['state']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select your city.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Save City
                        </button>
                        <?php if (!empty($_SESSION['user_city_id'])): ?>
                            <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
