<?php
$pageTitle = 'Create Account - Royal Biryani Palace';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Notification.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $name            = trim($_POST['name'] ?? '');
        $phone           = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
        $email           = trim($_POST['email'] ?? '');
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $address         = trim($_POST['address'] ?? '');

        if (empty($name) || empty($phone) || empty($email) || empty($password)) {
            $error = 'Please complete all required fields (Name, Mobile Number, Email, and Password).';
        } elseif (!preg_match('/^[0-9+\-]{10,15}$/', $phone)) {
            $error = 'Please enter a valid 10-digit mobile number.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            $db = getDB();
            $checkStmt = $db->prepare("SELECT id FROM users WHERE email = :email OR phone = :phone LIMIT 1");
            $checkStmt->execute([':email' => $email, ':phone' => $phone]);
            if ($checkStmt->fetch()) {
                $error = 'An account with this email or mobile number already exists.';
            } else {
                $userId = User::create($name, $email, $password, 'customer', $phone, $address);
                if ($userId) {
                    Notification::create(
                        'Welcome',
                        "Welcome to Royal Biryani Palace, {$name}! Save your delivery address anytime in your profile.",
                        $userId,
                        null,
                        'Welcome to Royal Biryani Palace!'
                    );
                    Notification::sendDispatch(
                        'Email',
                        $email,
                        'Welcome to Royal Biryani Palace!',
                        "Hi {$name},\nYour customer account is ready! Log in anytime using your email ({$email}) or mobile ({$phone}) to order fresh Dum Biryani.",
                        $userId
                    );
                    setFlash('success', 'Account created successfully! Please sign in with your email or mobile number.');
                    header('Location: login.php');
                    exit;
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card custom-card shadow-lg border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="brand-logo-wrap mx-auto mb-3" style="width: 58px; height: 58px;">
                            <i class="bi bi-person-plus-fill fs-3 text-dark"></i>
                        </div>
                        <h3 class="fw-bold">Create Customer Account</h3>
                        <p class="text-muted small">Register with your name, mobile number, email &amp; password</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger shadow-sm" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" placeholder="e.g. Ramesh Kumar" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label fw-semibold">Mobile Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" placeholder="e.g. 9876543210" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label fw-semibold">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Min 6 characters" required minlength="6">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label fw-semibold">Confirm Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Repeat password" required minlength="6">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="address" class="form-label fw-semibold">Delivery Address (Optional, can save later)</label>
                            <textarea class="form-control" id="address" name="address" rows="2" placeholder="House/Flat No, Street, Landmark, Area"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-2 fs-6 fw-bold shadow-sm mb-3">
                            <i class="bi bi-person-check-fill me-1"></i> Create Account
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted small">Already have an account?</span>
                        <a href="login.php" class="text-orange text-decoration-none fw-bold small">Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
