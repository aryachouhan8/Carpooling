<?php
/**
 * login.php
 * Authenticates users with prepared statements and password_verify(),
 * regenerates session ID, stores session state, and redirects by role.
 */

require_once __DIR__ . '/config/db.php';

// Redirect already logged-in users based on role
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'admin') {
        header('Location: admin/admin_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$page_title = 'Login';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Server-side validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT u.id, u.name, u.email, u.password, u.role, u.city_id, c.name AS city_name
             FROM users u
             LEFT JOIN cities c ON u.city_id = c.id
             WHERE u.email = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            // Prevent session fixation
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_city_id'] = !empty($user['city_id']) ? (int)$user['city_id'] : null;
            $_SESSION['user_city_name'] = $user['city_name'] ?? '';

            if ($user['role'] === 'admin') {
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => 'Welcome back, ' . $user['name'] . '!',
                ];
                header('Location: admin/admin_dashboard.php');
            } elseif (empty($user['city_id'])) {
                $_SESSION['flash'] = [
                    'type' => 'error',
                    'message' => 'Welcome, ' . $user['name'] . '! Please choose your city to continue.',
                ];
                header('Location: select_city.php');
            } else {
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => 'Welcome back, ' . $user['name'] . '!',
                ];
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold text-center mb-1">Login</h3>
                <p class="text-muted small text-center mb-4">Sign in to your CarPool account</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="loginForm" action="login.php" method="POST" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo e($email); ?>" required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="invalid-feedback">Please enter your password.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Login
                    </button>
                </form>

                <p class="text-center small text-muted mt-3 mb-0">
                    Don't have an account? <a href="register.php">Register here</a>
                </p>
            </div>
        </div>

        <div class="card mt-3 border bg-white">
            <div class="card-body py-2 px-3 small text-muted">
                <strong>Seed Accounts:</strong><br>
                User: <code>aarav@student.edu</code> / <code>User@123</code><br>
                Admin: <code>admin@carpool.com</code> / <code>Admin@123</code>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
