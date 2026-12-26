<?php
/**
 * register.php
 * Handles user registration with client/server validation, duplicate email check,
 * and secure password hashing using password_hash().
 */

require_once __DIR__ . '/config/db.php';

// Redirect already logged-in users based on their role
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'admin') {
        header('Location: admin/admin_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$page_title = 'Register';
$errors = [];
$name = '';
$email = '';
$phone = '';
$city_id = 0;

// Load cities for registration dropdown
$c_stmt = mysqli_prepare($conn, 'SELECT id, name, state FROM cities ORDER BY name ASC');
mysqli_stmt_execute($c_stmt);
$cities = mysqli_fetch_all(mysqli_stmt_get_result($c_stmt), MYSQLI_ASSOC);
mysqli_stmt_close($c_stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city_id = (int)($_POST['city_id'] ?? 0);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Server-side input validation
    if (strlen($name) < 2) {
        $errors[] = 'Full name must be at least 2 characters long.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s]{10,15}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number (10 to 15 digits).';
    }
    if ($city_id <= 0) {
        $errors[] = 'Please select your city.';
    } else {
        $city_chk = mysqli_prepare($conn, 'SELECT id FROM cities WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($city_chk, 'i', $city_id);
        mysqli_stmt_execute($city_chk);
        if (!mysqli_fetch_assoc(mysqli_stmt_get_result($city_chk))) {
            $errors[] = 'Selected city is invalid.';
        }
        mysqli_stmt_close($city_chk);
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // Reject duplicate email addresses using prepared statement
    if (empty($errors)) {
        $check_stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($check_stmt, 's', $email);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_fetch_assoc($check_result)) {
            $errors[] = 'This email is already registered. Please use another email or log in.';
        }
        mysqli_stmt_close($check_stmt);
    }

    // Hash password and insert user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'user';

        $insert_stmt = mysqli_prepare(
            $conn,
            'INSERT INTO users (name, email, phone, password, role, city_id) VALUES (?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($insert_stmt, 'sssssi', $name, $email, $phone, $hashed_password, $role, $city_id);

        if (mysqli_stmt_execute($insert_stmt)) {
            mysqli_stmt_close($insert_stmt);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Registration successful! Please log in with your credentials.',
            ];
            header('Location: login.php');
            exit;
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
        mysqli_stmt_close($insert_stmt);
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold text-center mb-1">Create Account</h3>
                <p class="text-muted small text-center mb-4">Register to post rides or book seats</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="registerForm" action="register.php" method="POST" novalidate>
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo e($name); ?>" required>
                        <div class="invalid-feedback">Please enter your full name (at least 2 characters).</div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo e($email); ?>" required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label fw-semibold">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone" value="<?php echo e($phone); ?>" placeholder="e.g. 9876543210" required>
                        <div class="invalid-feedback">Please enter a valid phone number (10-15 digits).</div>
                    </div>

                    <div class="mb-3">
                        <label for="city_id" class="form-label fw-semibold">City</label>
                        <select class="form-select" id="city_id" name="city_id" required>
                            <option value="">-- Select Your City --</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?php echo e($c['id']); ?>" <?php echo $city_id === (int)$c['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($c['name']); ?> (<?php echo e($c['state']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select your city.</div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <div class="invalid-feedback">Passwords do not match.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-person-plus me-1"></i>Register
                    </button>
                </form>

                <p class="text-center small text-muted mt-3 mb-0">
                    Already have an account? <a href="login.php">Login here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
