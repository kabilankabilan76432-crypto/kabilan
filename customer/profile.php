<?php
// Royal Biryani Palace (BiryaniTrack) - Customer Profile & Saved Delivery Address
$pageTitle = 'My Profile - Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Customer.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Notification.php';

requireLogin();

$sessionUser = currentUser();
$userId = $sessionUser['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $name    = trim($_POST['name'] ?? '');
            $phone   = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
            $email   = trim($_POST['email'] ?? '');
            $address = trim($_POST['address'] ?? '');

            if (empty($name) || empty($phone) || empty($email) || empty($address)) {
                $error = 'All profile and delivery address fields are required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                // Check if email/phone belongs to another user
                $db = getDB();
                $chk = $db->prepare("SELECT id FROM users WHERE (email = :email OR phone = :phone) AND id != :id LIMIT 1");
                $chk->execute([':email' => $email, ':phone' => $phone, ':id' => $userId]);
                if ($chk->fetch()) {
                    $error = 'That email or mobile number is already used by another account.';
                } else {
                    User::updateProfile($userId, $name, $email, $phone, $address);
                    $_SESSION['user_name']  = $name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_phone'] = $phone;
                    setFlash('success', 'Profile and saved delivery address updated!');
                    header('Location: profile.php');
                    exit;
                }
            }
        }

        if ($action === 'change_password') {
            $currentPw = $_POST['current_password'] ?? '';
            $newPw     = $_POST['new_password'] ?? '';
            $confirmPw = $_POST['confirm_password'] ?? '';

            $dbUser = User::findByEmail($sessionUser['email']);
            if (!$dbUser || !password_verify($currentPw, $dbUser['password'])) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($newPw) < 6) {
                $error = 'New password must be at least 6 characters.';
            } elseif ($newPw !== $confirmPw) {
                $error = 'New passwords do not match.';
            } else {
                User::updatePassword($userId, $newPw);
                setFlash('success', 'Password changed successfully.');
                header('Location: profile.php');
                exit;
            }
        }

        if ($action === 'mark_notifications_read') {
            Notification::markAllAsRead($userId, false);
            setFlash('info', 'All notifications marked as read.');
            header('Location: profile.php#notifications');
            exit;
        }
    }
}

$profile = User::findById($userId);
$customerRecord = Customer::findByUserId($userId);
$recentOrders = Order::getCustomerOrders($userId);
$myNotifications = Notification::getUserNotifications($userId, 15);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-person-badge text-orange me-2"></i> My Profile &amp; Delivery Address</h2>
            <p class="text-muted small mb-0">Manage your contact info, saved delivery address, and notifications</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex gap-2">
            <a href="my_orders.php" class="btn btn-outline-custom btn-sm"><i class="bi bi-clock-history me-1"></i> All Previous Orders</a>
            <a href="menu.php" class="btn btn-primary-custom btn-sm"><i class="bi bi-bag-plus me-1"></i> Order Biryani</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger shadow-sm mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Profile & Address Form -->
        <div class="col-lg-7">
            <div class="card custom-card shadow-sm mb-4">
                <div class="card-header bg-brown-dark text-white p-3 fw-bold">
                    <i class="bi bi-geo-alt-fill text-gold me-2"></i> Account &amp; Saved Delivery Address
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name *</label>
                                <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Mobile Number *</label>
                                <input type="tel" name="phone" class="form-control" required value="<?php echo htmlspecialchars($profile['phone'] ?? ($customerRecord['phone'] ?? '')); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Email Address *</label>
                                <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Saved Delivery Address *</label>
                                <textarea name="address" class="form-control" rows="3" required placeholder="House/Flat No, Street, Landmark, Area, PIN"><?php echo htmlspecialchars($profile['address'] ?? ($customerRecord['address'] ?? '')); ?></textarea>
                                <small class="text-muted">This address will auto-fill during checkout for faster ordering.</small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom mt-4 fw-bold">
                            <i class="bi bi-save me-1"></i> Save Profile &amp; Address
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card custom-card shadow-sm">
                <div class="card-header bg-brand-black text-white p-3 fw-bold">
                    <i class="bi bi-shield-lock-fill text-gold me-2"></i> Security &amp; Password
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                        <input type="hidden" name="action" value="change_password">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required minlength="6">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-custom btn-sm mt-3">Update Password</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Account Summary & Notifications -->
        <div class="col-lg-5">
            <div class="card custom-card shadow-sm mb-4 p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-bag-heart text-orange me-2"></i> Order Summary</h5>
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="p-3 rounded bg-light border">
                            <h3 class="fw-bold text-orange mb-0"><?php echo count($recentOrders); ?></h3>
                            <small class="text-muted">Total Orders</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded bg-light border">
                            <h3 class="fw-bold text-success mb-0"><?php echo formatCurrency($customerRecord['total_purchases'] ?? 0); ?></h3>
                            <small class="text-muted">Total Spent</small>
                        </div>
                    </div>
                </div>
            </div>

            <div id="notifications" class="card custom-card shadow-sm">
                <div class="card-header bg-brown-dark text-white p-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-bell-fill text-gold me-2"></i> My Notifications</span>
                    <?php if (!empty($myNotifications)): ?>
                        <form method="POST" action="profile.php">
                            <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                            <input type="hidden" name="action" value="mark_notifications_read">
                            <button type="submit" class="btn btn-sm btn-outline-warning py-0 px-2">Mark All Read</button>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="card-body p-3" style="max-height: 360px; overflow-y: auto;">
                    <?php if (!empty($myNotifications)): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($myNotifications as $n): ?>
                                <li class="list-group-item px-0 <?php echo !$n['is_read'] ? 'fw-semibold' : 'text-muted'; ?>">
                                    <div class="d-flex justify-content-between">
                                        <small class="text-orange fw-bold"><?php echo htmlspecialchars($n['title'] ?? $n['type']); ?></small>
                                        <small class="text-muted" style="font-size: 0.72rem;"><?php echo formatDateTime($n['created_at']); ?></small>
                                    </div>
                                    <p class="small mb-1"><?php echo htmlspecialchars($n['message']); ?></p>
                                    <?php if (!empty($n['order_number'])): ?>
                                        <a href="track.php?order=<?php echo urlencode($n['order_number']); ?>" class="small text-decoration-none">Track <?php echo htmlspecialchars($n['order_number']); ?> &rarr;</a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-center text-muted small py-3 mb-0">No notifications yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
