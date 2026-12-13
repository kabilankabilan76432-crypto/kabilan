<?php
// Royal Biryani Palace (BiryaniTrack) - Separate Admin & Kitchen Staff Login Portal
$pageTitle = 'Admin Portal Login - Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/User.php';

if (isAdmin()) {
    header('Location: index.php');
    exit;
}
if (isStaff()) {
    header('Location: ../staff/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            getDB();
            $user = User::findByEmail($email);

            if ($user && password_verify($password, $user['password'])) {
                if (!in_array($user['role'], ['admin', 'staff'], true)) {
                    $error = 'This portal is restricted to Administrators and Kitchen Staff. Customers please use the Customer Login page.';
                } else {
                    loginUserSession($user);
                    logActivity('Admin Portal Login', "Staff/Admin {$user['email']} logged in.");
                    setFlash('success', "Welcome to the Management Portal, " . $user['name'] . "!");

                    if ($user['role'] === 'admin') {
                        header('Location: index.php');
                    } else {
                        header('Location: ../staff/index.php');
                    }
                    exit;
                }
            } else {
                $error = 'Invalid administrator email or password.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card custom-card shadow-lg border-warning border-2 overflow-hidden">
                <div class="card-header bg-brand-black text-white text-center py-4">
                    <div class="brand-logo-wrap mx-auto mb-2" style="width: 58px; height: 58px;">
                        <i class="bi bi-shield-lock-fill fs-3 text-dark"></i>
                    </div>
                    <h4 class="fw-bold text-gold mb-1">Admin &amp; Staff Portal</h4>
                    <small class="text-white-50">Restricted Management Access</small>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger shadow-sm small">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">

                        <div class="mb-3">
                            <label for="adminEmail" class="form-label fw-semibold">Admin / Staff Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope-fill"></i></span>
                                <input type="email" class="form-control" id="adminEmail" name="email" placeholder="admin@biryanitrack.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="adminPassword" class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-key-fill"></i></span>
                                <input type="password" class="form-control" id="adminPassword" name="password" placeholder="••••••••" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-2 fw-bold shadow-sm mb-3">
                            <i class="bi bi-shield-check me-1"></i> Sign In to Dashboard
                        </button>
                    </form>

                    <div class="p-3 bg-light rounded-3 border text-center">
                        <small class="text-muted d-block fw-bold mb-2"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> Demo Credentials:</small>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="fillAdmin('admin@biryanitrack.com', 'admin123')">Admin Demo</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fillAdmin('staff@biryanitrack.com', 'staff123')">Kitchen Staff</button>
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <a href="../login.php" class="text-muted small text-decoration-none">&larr; Back to Customer Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillAdmin(email, pass) {
    document.getElementById('adminEmail').value = email;
    document.getElementById('adminPassword').value = pass;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
