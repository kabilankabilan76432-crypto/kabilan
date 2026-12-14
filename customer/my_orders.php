<?php
// Royal Biryani Palace (BiryaniTrack) - Customer Previous Orders Page
$pageTitle = 'Previous Orders - Royal Biryani Palace';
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
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-clock-history text-orange me-2"></i> My Previous Orders</h2>
            <p class="text-muted small mb-0">View order history, payment status, invoices, and track live delivery</p>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="menu.php" class="btn btn-primary-custom btn-sm"><i class="bi bi-bag-plus me-1"></i> Order Again</a>
        </div>
    </div>

    <?php if (!empty($orders)): ?>
        <div class="card custom-card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th class="ps-4">Order ID</th>
                                <th>Date &amp; Time</th>
                                <th>Payment</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="pe-4 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="fw-bold text-orange"><?php echo htmlspecialchars($ord['order_number']); ?></span>
                                        <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                                            <span class="badge bg-warning text-dark ms-1">Dine-In Pre-Book</span>
                                            <small class="d-block text-muted">Visit: <?php echo htmlspecialchars($ord['visit_date'] ?? ''); ?> at <?php echo htmlspecialchars(formatVisitTimeDisplay($ord['visit_time'] ?? '')); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?php echo formatDateTime($ord['created_at']); ?></small></td>
                                    <td>
                                        <?php echo getPaymentStatusBadge($ord['payment_status']); ?>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($ord['payment_method']); ?></small>
                                    </td>
                                    <td class="fw-bold"><?php echo formatCurrency($ord['total_amount']); ?></td>
                                    <td><?php echo getOrderStatusBadge($ord['order_status']); ?></td>
                                    <td class="pe-4 text-end">
                                        <?php if ($ord['order_status'] === 'Awaiting Payment'): ?>
                                            <a href="payment.php?order=<?php echo urlencode($ord['order_number']); ?>" class="btn btn-sm btn-warning text-dark fw-bold">
                                                <i class="bi bi-qr-code-scan me-1"></i> Complete UPI Pay
                                            </a>
                                        <?php else: ?>
                                            <a href="track.php?order=<?php echo urlencode($ord['order_number']); ?>" class="btn btn-sm btn-outline-custom">
                                                <i class="bi bi-geo-alt me-1"></i> Track
                                            </a>
                                            <a href="../reports/invoice.php?order=<?php echo urlencode($ord['order_number']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary ms-1" title="Print Invoice">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        <?php endif; ?>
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
            <h5 class="fw-bold mt-3">No Previous Orders Found</h5>
            <p class="text-muted mb-4">You haven't placed any biryani orders yet.</p>
            <a href="menu.php" class="btn btn-primary-custom px-4 py-2"><i class="bi bi-journal-text me-1"></i> Explore Menu</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
