<?php
// BiryaniTrack - Customer Order History Page
$pageTitle = 'My Order History - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireLogin();

$user = currentUser();
$orders = Order::getCustomerOrders($user['id']);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold"><i class="bi bi-clock-history text-warning me-2"></i> My Biryani Order History</h2>
        <p class="text-muted small">View all your previous orders and live status updates</p>
    </div>

    <?php if (!empty($orders)): ?>
        <div class="card custom-card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th class="ps-4">Order Number</th>
                                <th>Date & Time</th>
                                <th>Total Amount</th>
                                <th>Payment</th>
                                <th>Order Status</th>
                                <th class="pe-4 text-end">Track</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-primary"><?php echo htmlspecialchars($ord['order_number']); ?></td>
                                    <td><?php echo formatDateTime($ord['created_at']); ?></td>
                                    <td class="fw-bold text-warning"><?php echo formatCurrency($ord['total_amount']); ?></td>
                                    <td><?php echo getPaymentStatusBadge($ord['payment_status']); ?></td>
                                    <td><?php echo getOrderStatusBadge($ord['order_status']); ?></td>
                                    <td class="pe-4 text-end">
                                        <a href="track.php?order=<?php echo urlencode($ord['order_number']); ?>" class="btn btn-sm btn-outline-custom">
                                            <i class="bi bi-geo-alt me-1"></i> Track Order
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="bi bi-journal-x fs-1 text-muted"></i>
            <h5 class="fw-bold mt-3">No Past Orders Found</h5>
            <p class="text-muted mb-4">You haven't placed any biryani orders yet.</p>
            <a href="menu.php" class="btn btn-primary-custom px-4 py-2"><i class="bi bi-journal-text me-1"></i> Order Now</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
