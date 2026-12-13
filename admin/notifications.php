<?php
// Royal Biryani Palace (BiryaniTrack) - Admin Notifications, SMS & Email Logs
$pageTitle = 'Notifications & Alerts - Royal Biryani Palace Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Notification.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all_read') {
    Notification::markAllAsRead(null, true);
    setFlash('info', 'All admin notifications marked as read.');
    header('Location: notifications.php');
    exit;
}

$adminAlerts = Notification::getUnreadNotifications(20, null, true);
$dispatchLogs = Notification::getAllLogs(80);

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-bell-fill text-orange me-2"></i> Notifications, SMS &amp; Email Dispatch Logs</h2>
                    <p class="text-muted small mb-0">Monitor real-time order confirmations, payment success alerts, and status SMS/emails</p>
                </div>
                <form method="POST" action="notifications.php" class="mt-2 mt-md-0">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn btn-outline-custom btn-sm"><i class="bi bi-check2-all me-1"></i> Mark Alerts Read</button>
                </form>
            </div>

            <?php if (!empty($adminAlerts)): ?>
                <div class="card custom-card shadow-sm mb-4">
                    <div class="card-header bg-brown-dark text-white p-3 fw-bold">
                        <i class="bi bi-exclamation-circle text-gold me-2"></i> Unread Restaurant Alerts (<?php echo count($adminAlerts); ?>)
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($adminAlerts as $al): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-warning text-dark me-2"><?php echo htmlspecialchars($al['type']); ?></span>
                                    <span><?php echo htmlspecialchars($al['message']); ?></span>
                                </div>
                                <small class="text-muted"><?php echo formatDateTime($al['created_at']); ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card custom-card shadow-sm">
                <div class="card-header bg-brand-black text-white p-3 fw-bold">
                    <i class="bi bi-envelope-paper-fill text-gold me-2"></i> Customer SMS &amp; Email Notification Log
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Channel</th>
                                    <th>Order ID</th>
                                    <th>Recipient</th>
                                    <th>Subject &amp; Message</th>
                                    <th>Status</th>
                                    <th class="pe-4">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($dispatchLogs)): ?>
                                    <?php foreach ($dispatchLogs as $log): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <span class="badge bg-<?php echo $log['channel'] === 'SMS' ? 'info text-dark' : 'primary'; ?>">
                                                    <i class="bi bi-<?php echo $log['channel'] === 'SMS' ? 'chat-dots' : 'envelope'; ?> me-1"></i>
                                                    <?php echo htmlspecialchars($log['channel']); ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold text-orange"><?php echo htmlspecialchars($log['order_number'] ?: 'Account'); ?></td>
                                            <td><?php echo htmlspecialchars($log['recipient']); ?></td>
                                            <td>
                                                <div class="fw-semibold small"><?php echo htmlspecialchars($log['subject']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($log['message']); ?></small>
                                            </td>
                                            <td><span class="badge bg-success"><?php echo htmlspecialchars($log['status']); ?></span></td>
                                            <td class="pe-4"><small><?php echo formatDateTime($log['created_at']); ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No SMS or Email notifications dispatched yet. Place an order to trigger live notifications!</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
