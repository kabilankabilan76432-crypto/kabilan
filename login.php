<?php
$pageTitle = 'Customer Login - Royal Biryani Palace';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/models/User.php';

if (!empty($_GET['redirect'])) {
    $reqRedirect = trim($_GET['redirect']);
    if (strpos($reqRedirect, '://') === false && strpos($reqRedirect, '//') !== 0) {
        $_SESSION['redirect_after_login'] = ltrim($reqRedirect, '/');
    }
}

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/index.php');
    } elseif (isStaff()) {
        header('Location: staff/index.php');
    } else {
        header('Location: customer/menu.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please try again.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';

        if (empty($identifier) || empty($password)) {
            $error = 'Please enter your email/mobile number and password.';
        } else {
            getDB();
            $user = User::findByEmailOrPhone($identifier);

            if ($user && password_verify($password, $user['password'])) {
                loginUserSession($user);
                logActivity('User Login', "User {$user['email']} logged in.");
                setFlash('success', "Welcome back, " . $user['name'] . "!");

                if ($user['role'] === 'admin') {
                    header('Location: admin/index.php');
                } elseif ($user['role'] === 'staff') {
                    header('Location: staff/index.php');
                } else {
                    $redirect = $_SESSION['redirect_after_login'] ?? 'customer/menu.php';
                    unset($_SESSION['redirect_after_login']);
                    header('Location: ' . $redirect);
                }
                exit;
            } else {
                $error = 'Invalid email/mobile number or password.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card custom-card shadow-lg border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="brand-logo-wrap mx-auto mb-3" style="width: 60px; height: 60px;">
                            <i class="bi bi-fire fs-2 text-dark"></i>
                        </div>
                        <h3 class="fw-bold mt-2">Customer Sign In</h3>
                        <p class="text-muted small">Log in with your email address or mobile number</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger shadow-sm" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">

                        <div class="mb-3">
                            <label for="identifier" class="form-label fw-semibold">Email or Mobile Number</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="identifier" name="identifier" placeholder="email@example.com or 9876543212" required value="<?php echo htmlspecialchars($_POST['identifier'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-2 fs-6 fw-bold shadow-sm mb-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                        </button>
                    </form>

                    <!-- Demo Quick Fill -->
                    <div class="p-3 bg-light rounded-3 border text-center my-3">
                        <small class="text-muted d-block fw-bold mb-2"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> Quick Demo Fill:</small>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="fillDemo('customer@biryanitrack.com', 'customer123')">
                            Customer Demo (Anand)
                        </button>
                    </div>

                    <div class="text-center mt-3">
                        <span class="text-muted small">New to Royal Biryani Palace?</span>
                        <a href="register.php" class="text-orange text-decoration-none fw-bold small">Create Account</a>
                    </div>
                    <div class="text-center mt-2 pt-2 border-top">
                        <a href="admin/login.php" class="text-muted small text-decoration-none">
                            <i class="bi bi-shield-lock me-1"></i> Restaurant Admin / Staff Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(id, pass) {
    document.getElementById('identifier').value = id;
    document.getElementById('password').value = pass;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
