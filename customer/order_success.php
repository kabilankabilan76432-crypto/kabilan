<?php
// BiryaniTrack - Order Confirmation Success Page
$pageTitle = 'Order Placed - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

$orderNo = $_GET['order'] ?? '';
$order = Order::findByOrderNumber($orderNo);

if (!$order) {
    header('Location: menu.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6 text-center">
            <div class="card custom-card shadow-lg p-4 p-md-5">
                <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle p-4 mb-3 mx-auto" style="width: 90px; height: 90px;">
                    <i class="bi bi-check-circle-fill fs-1"></i>
                </div>

                <h2 class="fw-bold text-success">Order Placed Successfully!</h2>
                <p class="text-muted mb-4">Your order reference number is <span class="badge bg-warning text-dark fs-6 px-3 py-2"><?php echo htmlspecialchars($order['order_number']); ?></span></p>

                <div class="p-3 bg-light rounded text-start mb-4 border">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Customer:</span>
                        <span class="fw-bold"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Amount:</span>
                        <span class="fw-bold text-warning fs-5"><?php echo formatCurrency($order['total_amount']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Payment Method:</span>
                        <span class="fw-semibold"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Current Status:</span>
                        <span><?php echo getOrderStatusBadge($order['order_status']); ?></span>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <a href="track.php?order=<?php echo urlencode($order['order_number']); ?>" class="btn btn-primary-custom btn-lg shadow">
                        <i class="bi bi-geo-alt me-2"></i> Track Live Order Status
                    </a>
                    <a href="menu.php" class="btn btn-outline-secondary">
                        Back to Menu
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
