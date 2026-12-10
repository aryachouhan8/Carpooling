<?php
/**
 * admin/manage_users.php
 * Admin-only page to view all users and delete non-admin accounts.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$page_title = 'Manage Users';
$current_admin_id = (int)$_SESSION['user_id'];

// Handle user deletion via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $target_id = (int)$_POST['delete_user_id'];

    if ($target_id <= 0) {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Invalid user ID.',
        ];
        header('Location: manage_users.php');
        exit;
    }

    if ($target_id === $current_admin_id) {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'You cannot delete your own admin account.',
        ];
        header('Location: manage_users.php');
        exit;
    }

    // Check target user's role before deletion (cannot delete admins)
    $chk_stmt = mysqli_prepare($conn, 'SELECT id, role FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($chk_stmt, 'i', $target_id);
    mysqli_stmt_execute($chk_stmt);
    $target_user = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_stmt));
    mysqli_stmt_close($chk_stmt);

    if (!$target_user) {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'User not found.',
        ];
    } elseif ($target_user['role'] === 'admin') {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Admin accounts cannot be deleted.',
        ];
    } else {
        $del_stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role != 'admin'");
        mysqli_stmt_bind_param($del_stmt, 'i', $target_id);
        mysqli_stmt_execute($del_stmt);
        $affected = mysqli_stmt_affected_rows($del_stmt);
        mysqli_stmt_close($del_stmt);

        if ($affected > 0) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'User deleted successfully.',
            ];
        } else {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Could not delete user.',
            ];
        }
    }

    header('Location: manage_users.php');
    exit;
}

// Fetch all users
$stmt = mysqli_prepare(
    $conn,
    'SELECT id, name, email, phone, role, created_at FROM users ORDER BY created_at DESC, id DESC'
);
mysqli_stmt_execute($stmt);
$users = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Manage Users</h2>
        <p class="text-muted mb-0">View registered accounts and remove non-admin users if needed.</p>
    </div>
    <a href="admin_dashboard.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
    </a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php $is_protected = ($u['role'] === 'admin' || (int)$u['id'] === $current_admin_id); ?>
                    <tr>
                        <td><?php echo e($u['id']); ?></td>
                        <td class="fw-semibold"><?php echo e($u['name']); ?></td>
                        <td><?php echo e($u['email']); ?></td>
                        <td><?php echo e($u['phone']); ?></td>
                        <td>
                            <span class="badge <?php echo $u['role'] === 'admin' ? 'bg-warning text-dark' : 'bg-secondary'; ?>">
                                <?php echo e(ucfirst($u['role'])); ?>
                            </span>
                        </td>
                        <td class="small text-muted"><?php echo e(date('d M Y', strtotime($u['created_at']))); ?></td>
                        <td>
                            <?php if ($is_protected): ?>
                                <span class="badge bg-light text-muted border">Protected (Admin)</span>
                            <?php else: ?>
                                <form action="manage_users.php" method="POST" class="d-inline"
                                      data-confirm="Delete user '<?php echo e($u['name']); ?>'? All their rides, bookings, and reviews will also be removed.">
                                    <input type="hidden" name="delete_user_id" value="<?php echo e($u['id']); ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
