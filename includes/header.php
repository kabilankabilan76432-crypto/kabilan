<?php
// BiryaniTrack - Global Navigation Header
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Notification.php';

$appUrl = getAppUrl();
$user = currentUser();
$flash = getFlash();

// Fetch unread notifications count for admin/staff
$unreadCount = 0;
if (isStaff()) {
    $notifications = Notification::getUnreadNotifications(5);
    $unreadCount = count($notifications);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'BiryaniTrack - Real-Time Order & Inventory System'; ?></title>
    
    <!-- Google Fonts & Bootstrap 5 CSS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo $appUrl; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center fw-bold fs-4" href="<?php echo $appUrl; ?>/index.php">
            <span class="d-inline-flex align-items-center justify-content-center bg-warning text-dark rounded-circle me-2" style="width: 36px; height: 36px;">
                <i class="bi bi-fire"></i>
            </span>
            <span>Biryani<span class="text-warning">Track</span></span>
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
                    <a class="nav-link" href="<?php echo $appUrl; ?>/customer/menu.php"><i class="bi bi-journal-text me-1"></i> Biryani Menu</a>
                </li>
                
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $appUrl; ?>/customer/track.php"><i class="bi bi-geo-alt me-1"></i> Track Order</a>
                    </li>
                <?php endif; ?>

                <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link text-warning fw-bold" href="<?php echo $appUrl; ?>/admin/index.php">
                            <i class="bi bi-speedometer2 me-1"></i> Admin Portal
                        </a>
                    </li>
                <?php elseif (isStaff()): ?>
                    <li class="nav-item">
                        <a class="nav-link text-warning fw-bold" href="<?php echo $appUrl; ?>/staff/index.php">
                            <i class="bi bi-display me-1"></i> Kitchen KDS
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <!-- Dark / Light Theme Toggle -->
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle p-2" id="themeToggleBtn" title="Toggle Light/Dark Mode">
                    <i class="bi bi-moon-stars-fill text-light"></i>
                </button>

                <!-- Notifications Dropdown (for Staff/Admin) -->
                <?php if (isStaff()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-light btn-sm position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-bell-fill"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $unreadCount; ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg" style="width: 320px;">
                            <li class="dropdown-header d-flex justify-content-between align-items-center">
                                <span class="fw-bold"><i class="bi bi-bell me-1"></i> Notifications</span>
                                <span class="badge bg-warning text-dark"><?php echo $unreadCount; ?> new</span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (!empty($notifications)): ?>
                                <?php foreach ($notifications as $notif): ?>
                                    <li class="px-3 py-2 border-bottom">
                                        <small class="fw-bold text-warning d-block"><?php echo htmlspecialchars($notif['type']); ?></small>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($notif['message']); ?></small>
                                        <small class="text-muted" style="font-size: 0.75rem;"><?php echo formatDateTime($notif['created_at']); ?></small>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="px-3 py-2 text-center text-muted"><small>No new alerts.</small></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- User Profile / Auth Buttons -->
                <?php if (isLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-warning btn-sm dropdown-toggle fw-bold text-dark px-3 rounded-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i> <?php echo htmlspecialchars($user['name']); ?>
                            <span class="badge bg-dark text-warning ms-1"><?php echo ucfirst($user['role']); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <?php if (isAdmin()): ?>
                                <li><a class="dropdown-link dropdown-item" href="<?php echo $appUrl; ?>/admin/index.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                                <li><a class="dropdown-link dropdown-item" href="<?php echo $appUrl; ?>/admin/reports.php"><i class="bi bi-file-earmark-bar-graph me-2"></i> Sales Reports</a></li>
                            <?php elseif (isStaff()): ?>
                                <li><a class="dropdown-link dropdown-item" href="<?php echo $appUrl; ?>/staff/index.php"><i class="bi bi-display me-2"></i> Kitchen Display</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-link dropdown-item" href="<?php echo $appUrl; ?>/customer/my_orders.php"><i class="bi bi-clock-history me-2"></i> My Order History</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger fw-semibold" href="<?php echo $appUrl; ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Sign Out</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?php echo $appUrl; ?>/login.php" class="btn btn-outline-light btn-sm fw-semibold px-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                    </a>
                    <a href="<?php echo $appUrl; ?>/register.php" class="btn btn-primary-custom btn-sm fw-semibold px-3">
                        Register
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
