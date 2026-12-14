<?php
// Royal Biryani Palace (BiryaniTrack) - Admin & Staff Portal Sidebar Navigation
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

$appUrl = getAppUrl();
$currentScript = basename($_SERVER['SCRIPT_NAME']);
?>

<div class="sidebar-wrapper p-3 d-flex flex-column h-100">
    <div class="mb-4 text-center border-bottom border-secondary pb-3">
        <h5 class="fw-bold mb-0 text-gold">
            <i class="bi bi-shield-lock me-1"></i>
            <?php echo isAdmin() ? 'Admin Control' : 'Kitchen Staff'; ?>
        </h5>
        <small class="text-white-50 d-block mt-1"><?php echo htmlspecialchars(currentUser()['name']); ?></small>
    </div>

    <ul class="nav nav-pills flex-column mb-auto">
        <?php if (isAdmin()): ?>
            <li class="nav-item">
                <a href="<?php echo $appUrl; ?>/admin/index.php" class="sidebar-link <?php echo $currentScript === 'index.php' ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard &amp; Sales
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/orders.php" class="sidebar-link <?php echo $currentScript === 'orders.php' ? 'active' : ''; ?>">
                    <i class="bi bi-cart-check me-2"></i> Customer Orders
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/staff/prebookings.php" class="sidebar-link <?php echo $currentScript === 'prebookings.php' ? 'active' : ''; ?>">
                    <i class="bi bi-calendar2-check me-2"></i> Pre-Booking Schedule
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/menu.php" class="sidebar-link <?php echo $currentScript === 'menu.php' ? 'active' : ''; ?>">
                    <i class="bi bi-journal-text me-2"></i> Menu &amp; Prices
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/offers.php" class="sidebar-link <?php echo $currentScript === 'offers.php' ? 'active' : ''; ?>">
                    <i class="bi bi-tags me-2"></i> Offers &amp; Coupons
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/inventory.php" class="sidebar-link <?php echo $currentScript === 'inventory.php' ? 'active' : ''; ?>">
                    <i class="bi bi-boxes me-2"></i> Ingredient Inventory
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/delivery.php" class="sidebar-link <?php echo $currentScript === 'delivery.php' ? 'active' : ''; ?>">
                    <i class="bi bi-truck me-2"></i> Delivery Tracking
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/customers.php" class="sidebar-link <?php echo $currentScript === 'customers.php' ? 'active' : ''; ?>">
                    <i class="bi bi-people me-2"></i> Customers
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/notifications.php" class="sidebar-link <?php echo $currentScript === 'notifications.php' ? 'active' : ''; ?>">
                    <i class="bi bi-bell me-2"></i> SMS &amp; Email Alerts
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/reports.php" class="sidebar-link <?php echo $currentScript === 'reports.php' ? 'active' : ''; ?>">
                    <i class="bi bi-file-earmark-bar-graph me-2"></i> Sales Reports
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/analytics.php" class="sidebar-link <?php echo $currentScript === 'analytics.php' ? 'active' : ''; ?>">
                    <i class="bi bi-graph-up-arrow me-2"></i> Visual Analytics
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/admin/users.php" class="sidebar-link <?php echo $currentScript === 'users.php' ? 'active' : ''; ?>">
                    <i class="bi bi-person-gear me-2"></i> User Accounts
                </a>
            </li>
        <?php else: ?>
            <li class="nav-item">
                <a href="<?php echo $appUrl; ?>/staff/index.php" class="sidebar-link <?php echo $currentScript === 'index.php' ? 'active' : ''; ?>">
                    <i class="bi bi-display me-2"></i> Kitchen Order Display
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/staff/prebookings.php" class="sidebar-link <?php echo $currentScript === 'prebookings.php' ? 'active' : ''; ?>">
                    <i class="bi bi-calendar2-check me-2"></i> Pre-Booking Schedule
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/staff/orders.php" class="sidebar-link <?php echo $currentScript === 'orders.php' ? 'active' : ''; ?>">
                    <i class="bi bi-list-check me-2"></i> Order Queue
                </a>
            </li>
            <li>
                <a href="<?php echo $appUrl; ?>/staff/inventory.php" class="sidebar-link <?php echo $currentScript === 'inventory.php' ? 'active' : ''; ?>">
                    <i class="bi bi-boxes me-2"></i> Stock Status
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <div class="pt-3 border-top border-secondary mt-auto">
        <a href="<?php echo $appUrl; ?>/logout.php" class="btn btn-outline-danger w-100 btn-sm fw-bold">
            <i class="bi bi-box-arrow-right me-1"></i> Logout
        </a>
    </div>
</div>
