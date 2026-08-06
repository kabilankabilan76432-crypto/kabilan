<?php
// BiryaniTrack - Staff & User Account Management
$pageTitle = 'User Management - BiryaniTrack Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/User.php';

requireAdmin();

// Handle User Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role     = trim($_POST['role'] ?? 'staff');
        $phone    = trim($_POST['phone'] ?? '');

        if (!empty($name) && !empty($email) && !empty($password)) {
            User::create($name, $email, $password, $role, $phone);
            setFlash('success', "New {$role} account '{$name}' created successfully.");
        }
    }

    if ($action === 'delete_user') {
        $id = intval($_POST['user_id'] ?? 0);
        if ($id > 0 && $id !== currentUser()['id']) {
            User::delete($id);
            setFlash('warning', "User account removed.");
        }
    }

    header('Location: users.php');
    exit;
}

$users = User::getAllUsers();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4 px-4">
    <div class="row">
        <div class="col-md-3 col-lg-2 mb-4">
            <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
                <div>
                    <h2 class="fw-bold mb-1"><i class="bi bi-person-gear text-warning me-2"></i> User & Staff Account Management</h2>
                    <p class="text-muted small mb-0">Create kitchen staff, manage roles, & control system access</p>
                </div>
                <div>
                    <button class="btn btn-primary-custom btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-person-plus me-1"></i> Add New User / Staff
                    </button>
                </div>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Phone</th>
                                    <th>Registered Date</th>
                                    <th class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold"><?php echo htmlspecialchars($u['name']); ?></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $u['role'] === 'admin' ? 'danger' : ($u['role'] === 'staff' ? 'warning text-dark' : 'secondary'); ?>">
                                                <?php echo ucfirst($u['role']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($u['phone'] ?: 'N/A'); ?></td>
                                        <td><small><?php echo formatDateTime($u['created_at']); ?></small></td>
                                        <td class="pe-4 text-end">
                                            <?php if ($u['id'] !== currentUser()['id']): ?>
                                                <form method="POST" action="users.php" class="d-inline" onsubmit="return confirm('Delete this user account?');">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted">Current Session</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add New User -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="users.php" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="create_user">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus text-warning me-2"></i> Create System User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Master Chef Chef" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Address *</label>
                    <input type="email" name="email" class="form-control" placeholder="staff@biryanitrack.com" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="At least 6 characters" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Role *</label>
                        <select name="role" class="form-select" required>
                            <option value="staff">Kitchen Staff</option>
                            <option value="admin">Administrator</option>
                            <option value="customer">Customer</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="Mobile No">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom fw-bold">Create Account</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
