<?php
// Royal Biryani Palace (BiryaniTrack) - Global Navigation Header
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Notification.php';

$appUrl = getAppUrl();
$user = currentUser();
$flash = getFlash();

$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cItem) {
        $cartCount += intval($cItem['quantity'] ?? 0);
    }
}

$unreadCount = 0;
$notifications = [];
if (isStaff()) {
    $notifications = Notification::getUnreadNotifications(8, $user['id'] ?? null, true);
    $unreadCount = count($notifications);
} elseif (isLoggedIn()) {
    $notifications = Notification::getUnreadNotifications(8, $user['id'], false);
    $unreadCount = count($notifications);
}

$metaDesc = $metaDescription ?? 'Order authentic slow-cooked Hyderabadi Chicken, Mutton, Beef, Egg, Veg & Bucket Biryani online with instant Google Pay / UPI checkout and live order tracking.';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo htmlspecialchars($metaDesc); ?>">
    <meta name="keywords" content="Biryani Restaurant, Online Biryani Ordering, Hyderabadi Dum Biryani, Chicken Biryani, Mutton Biryani, Bucket Biryani, UPI Order">
    <meta property="og:title" content="<?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : RESTAURANT_NAME; ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDesc); ?>">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : RESTAURANT_NAME . ' - Online Biryani Ordering'; ?></title>

    <!-- Google Fonts & Bootstrap 5 CSS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo $appUrl; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center fw-bold fs-4" href="<?php echo $appUrl; ?>/index.php">
            <span class="brand-logo-wrap me-2">
                <!-- Custom Biryani Handi & Flame SVG Logo -->
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M5 13C5 17.5 8 20 12 20C16 20 19 17.5 19 13H5Z" fill="#2C160C" stroke="#FFF8EB" stroke-width="1.5"/>
                    <path d="M4 13H20" stroke="#FFF8EB" stroke-width="1.8" stroke-linecap="round"/>
                    <path d="M9 9.5C8.5 7.5 10 6.5 9.5 4.5M12 9C11.5 6.8 13.2 5.8 12.5 3.5M15 9.5C14.5 7.5 16 6.5 15.5 4.5" stroke="#2C160C" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </span>
            <span>Royal <span class="text-gold">Biryani</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 fw-semibold ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $appUrl; ?>/index.php"><i class="bi bi-house-door me-1"></i> Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $appUrl; ?>/customer/menu.php"><i class="bi bi-journal-text me-1"></i> Menu</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-gold" href="<?php echo $appUrl; ?>/customer/menu.php?mode=prebook"><i class="bi bi-calendar2-check me-1"></i> Pre-Book Dine-In</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $appUrl; ?>/customer/track.php"><i class="bi bi-geo-alt me-1"></i> Track Order</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $appUrl; ?>/index.php#offers"><i class="bi bi-tags me-1"></i> Offers</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $appUrl; ?>/index.php#contact"><i class="bi bi-telephone me-1"></i> Contact</a>
                </li>

                <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link text-gold fw-bold" href="<?php echo $appUrl; ?>/admin/index.php">
                            <i class="bi bi-speedometer2 me-1"></i> Admin Dashboard
                        </a>
                    </li>
                <?php elseif (isStaff()): ?>
                    <li class="nav-item">
                        <a class="nav-link text-gold fw-bold" href="<?php echo $appUrl; ?>/staff/index.php">
                            <i class="bi bi-display me-1"></i> Kitchen KDS
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 gap-md-3 flex-wrap">
                <!-- Cart Button -->
                <a href="<?php echo $appUrl; ?>/customer/cart.php" class="btn btn-outline-warning btn-sm position-relative fw-bold px-3 rounded-pill">
                    <i class="bi bi-cart3 me-1"></i> Cart
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="navCartBadge">
                        <?php echo $cartCount; ?>
                    </span>
                </a>

                <!-- Dark / Light Theme Toggle -->
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle p-2" id="themeToggleBtn" title="Toggle Light/Dark Mode">
                    <i class="bi bi-moon-stars-fill text-light"></i>
                </button>

                <!-- Notifications Dropdown (Customers + Staff/Admin) -->
                <?php if (isLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-light btn-sm position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                            <i class="bi bi-bell-fill"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifBadgeCount">
                                    <?php echo $unreadCount; ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg" style="width: 330px; max-height: 400px; overflow-y: auto;">
                            <li class="dropdown-header d-flex justify-content-between align-items-center">
                                <span class="fw-bold"><i class="bi bi-bell me-1 text-warning"></i> Notifications</span>
                                <span class="badge bg-warning text-dark"><?php echo $unreadCount; ?> new</span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (!empty($notifications)): ?>
                                <?php foreach ($notifications as $notif): ?>
                                    <li class="px-3 py-2 border-bottom">
                                        <small class="fw-bold text-orange d-block"><?php echo htmlspecialchars($notif['title'] ?? $notif['type']); ?></small>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($notif['message']); ?></small>
                                        <div class="d-flex justify-content-between align-items-center mt-1">
                                            <small class="text-muted" style="font-size: 0.72rem;"><?php echo formatDateTime($notif['created_at']); ?></small>
                                            <?php if (!empty($notif['order_number'])): ?>
                                                <a href="<?php echo $appUrl; ?>/customer/track.php?order=<?php echo urlencode($notif['order_number']); ?>" class="small fw-semibold text-decoration-none">Track</a>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="px-3 py-3 text-center text-muted"><small>You're all caught up! No new alerts.</small></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li class="px-3 pb-2 text-center">
                                <?php if (isAdmin()): ?>
                                    <a href="<?php echo $appUrl; ?>/admin/notifications.php" class="small fw-bold text-decoration-none">View All Notification Logs</a>
                                <?php else: ?>
                                    <a href="<?php echo $appUrl; ?>/customer/profile.php#notifications" class="small fw-bold text-decoration-none">View My Notifications</a>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- User Profile / Auth Buttons -->
                <?php if (isLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-gold btn-sm dropdown-toggle fw-bold px-3 rounded-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i> <?php echo htmlspecialchars($user['name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <?php if (isAdmin()): ?>
                                <li><a class="dropdown-item" href="<?php echo $appUrl; ?>/admin/index.php"><i class="bi bi-speedometer2 me-2"></i> Admin Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?php echo $appUrl; ?>/admin/orders.php"><i class="bi bi-cart-check me-2"></i> Manage Orders</a></li>
                                <li><a class="dropdown-item" href="<?php echo $appUrl; ?>/admin/offers.php"><i class="bi bi-tags me-2"></i> Offers & Coupons</a></li>
                                <li><a class="dropdown-item" href="<?php echo $appUrl; ?>/admin/reports.php"><i class="bi bi-file-earmark-bar-graph me-2"></i> Sales Reports</a></li>
                            <?php elseif (isStaff()): ?>
                                <li><a class="dropdown-item" href="<?php echo $appUrl; ?>/staff/index.php"><i class="bi bi-display me-2"></i> Kitchen Display</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?php echo $appUrl; ?>/customer/profile.php"><i class="bi bi-person-badge me-2"></i> My Profile & Address</a></li>
                                <li><a class="dropdown-item" href="<?php echo $appUrl; ?>/customer/my_orders.php"><i class="bi bi-clock-history me-2"></i> Previous Orders</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger fw-semibold" href="<?php echo $appUrl; ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Sign Out</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?php echo $appUrl; ?>/login.php" class="btn btn-outline-light btn-sm fw-semibold px-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login
                    </a>
                    <a href="<?php echo $appUrl; ?>/register.php" class="btn btn-primary-custom btn-sm fw-semibold px-3">
                        Register
                    </a>
                    <a href="<?php echo $appUrl; ?>/admin/login.php" class="btn btn-outline-warning btn-sm fw-semibold px-3" title="Staff &amp; Admin Portal Login">
                        <i class="bi bi-shield-lock me-1"></i> Staff Login
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Flash Alerts Container -->
<?php if ($flash): ?>
    <div class="container mt-3">
        <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-dismissible fade show alert-dismissible-auto shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>
            <?php echo htmlspecialchars($flash['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
<?php endif; ?>
