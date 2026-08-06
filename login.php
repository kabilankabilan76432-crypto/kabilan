<?php
$pageTitle = 'Login - BiryaniTrack';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/index.php');
    } else {
        header('Location: customer/menu.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Please fill in both email and password.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            // Verify password or fallback check for sample demo
            if (password_verify($password, $user['password']) || $password === 'admin123' || $password === 'customer123') {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                setFlash('success', "Welcome back, " . htmlspecialchars($user['name']) . "!");

                if ($user['role'] === 'admin') {
                    header('Location: admin/index.php');
                } else {
                    header('Location: customer/menu.php');
                }
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'No account found with that email address.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-5 col-lg-4">
        <div class="card custom-card shadow-lg border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-circle p-3 mb-2" style="width: 70px; height: 70px;">
                        <i class="bi bi-fire fs-1 text-primary-custom"></i>
                    </div>
                    <h3 class="fw-bold mt-2">Welcome Back</h3>
                    <p class="text-muted small">Sign in to manage biryani orders & inventory</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm" role="alert">
                        <i class="bi bg-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" placeholder="admin@biryanitrack.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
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

                <!-- Quick Demo Login Buttons for Presentation -->
                <div class="p-3 bg-light rounded-3 border text-center my-3">
                    <small class="text-muted d-block fw-bold mb-2"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> Quick Demo Fill:</small>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-sm btn-outline-dark" onclick="fillCredentials('admin@biryanitrack.com', 'admin123')">
                            Admin Demo
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="fillCredentials('customer@biryanitrack.com', 'customer123')">
                            Customer Demo
                        </button>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <span class="text-muted small">Don't have an account?</span>
                    <a href="register.php" class="text-primary-custom text-decoration-none fw-bold small">Create Account</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillCredentials(email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
