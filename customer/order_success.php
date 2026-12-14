<?php
// Royal Biryani Palace (BiryaniTrack) - Order Confirmation & Paid Receipt Sharing Page
$pageTitle = 'Order Confirmed - Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Notification.php';

$orderNo = $_GET['order'] ?? '';
$order = Order::findByOrderNumber($orderNo);

if (!$order) {
    header('Location: menu.php');
    exit;
}

if ($order['order_status'] === 'Awaiting Payment') {
    header('Location: payment.php?order=' . urlencode($order['order_number']));
    exit;
}

$notifLogs = Notification::getOrderNotificationLogs($order['order_number']);
$isPaid = ($order['payment_status'] === 'Paid');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . getAppUrl();
$receiptText = buildShareReceiptText($order, $baseUrl);
$waPhone = formatWhatsAppPhone($order['customer_phone']);
$whatsappUrl = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($receiptText);
$smsUrl = 'sms:' . $order['customer_phone'] . '?body=' . rawurlencode($receiptText);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-7">
            <div class="card custom-card shadow-lg p-4 p-md-5 text-center">
                <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle p-4 mb-3 mx-auto" style="width: 90px; height: 90px;">
                    <i class="bi bi-check-circle-fill fs-1"></i>
                </div>

                <h2 class="fw-bold text-success">
                    <?php echo (($order['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking') ? 'Hotel Dine-In Pre-Booking Confirmed!' : 'Order Confirmed!'; ?>
                </h2>
                <p class="text-muted mb-4">
                    Your Order ID is
                    <span class="badge bg-warning text-dark fs-6 px-3 py-2 ms-1"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </p>

                <?php if (($order['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                    <div class="p-4 rounded-3 border border-warning text-start mb-4" style="background: rgba(212, 175, 55, 0.12);">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-gold mb-0"><i class="bi bi-calendar2-check-fill me-2"></i> Hotel Dine-In Pre-Booking Pass</h6>
                            <span class="badge bg-warning text-dark">DINE-IN</span>
                        </div>
                        <div class="row g-2 small">
                            <div class="col-6"><strong>Visit Date:</strong> <?php echo htmlspecialchars($order['visit_date'] ?? ''); ?></div>
                            <div class="col-6"><strong>Arrival Time:</strong> <?php echo htmlspecialchars(formatVisitTimeDisplay($order['visit_time'] ?? '')); ?></div>
                            <div class="col-6"><strong>Guests:</strong> <?php echo intval($order['guest_count'] ?? 1); ?> Persons</div>
                            <div class="col-6"><strong>Seating:</strong> <?php echo htmlspecialchars($order['table_preference'] ?? 'Standard'); ?></div>
                            <?php if (!empty($order['assigned_table'])): ?>
                                <div class="col-12 text-success fw-bold"><strong>Assigned Table:</strong> <?php echo htmlspecialchars($order['assigned_table']); ?></div>
                            <?php endif; ?>
                            <div class="col-12 text-muted mt-1"><i class="bi bi-geo-alt-fill text-orange me-1"></i> <strong>Hotel Venue:</strong> <?php echo RESTAURANT_NAME; ?>, <?php echo RESTAURANT_ADDRESS; ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="p-4 bg-light rounded-3 text-start mb-4 border">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Customer:</span>
                        <span class="fw-bold"><?php echo htmlspecialchars($order['customer_name']); ?> (<?php echo htmlspecialchars($order['customer_phone']); ?>)</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted"><?php echo (($order['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking') ? 'Hotel Venue / Info:' : 'Delivery Address:'; ?></span>
                        <span class="fw-semibold text-end" style="max-width: 60%;"><?php echo htmlspecialchars($order['delivery_address']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Payment Method:</span>
                        <span class="fw-semibold"><?php echo htmlspecialchars($order['payment_method']); ?> <?php echo getPaymentStatusBadge($order['payment_status']); ?></span>
                    </div>
                    <?php if (!empty($order['payment_ref'])): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">UPI Transaction Ref:</span>
                            <span class="fw-bold text-success"><?php echo htmlspecialchars($order['payment_ref']); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Amount:</span>
                        <span class="fw-bold text-orange fs-5"><?php echo formatCurrency($order['total_amount']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Current Status:</span>
                        <span><?php echo getOrderStatusBadge($order['order_status']); ?></span>
                    </div>
                </div>

                <?php if ($isPaid): ?>
                    <div class="p-4 rounded-3 bg-success bg-opacity-10 border border-success text-start mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-success mb-0">
                                <i class="bi bi-receipt-cutoff me-1"></i> Paid Receipt Sent to <?php echo htmlspecialchars($order['customer_phone']); ?>
                            </h6>
                            <span class="badge bg-success">PAID</span>
                        </div>
                        <p class="small text-muted mb-3">
                            Your itemized receipt has been dispatched to your mentioned mobile number. Share or save a copy anytime:
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?php echo htmlspecialchars($whatsappUrl); ?>" target="_blank" class="btn btn-success btn-sm fw-bold">
                                <i class="bi bi-whatsapp me-1"></i> Share to <?php echo htmlspecialchars($order['customer_phone']); ?> (WhatsApp)
                            </a>
                            <a href="<?php echo htmlspecialchars($smsUrl); ?>" class="btn btn-outline-dark btn-sm fw-bold">
                                <i class="bi bi-chat-dots me-1"></i> Send via SMS App
                            </a>
                            <button type="button" class="btn btn-outline-primary btn-sm fw-bold resend-receipt-btn" data-order="<?php echo htmlspecialchars($order['order_number']); ?>">
                                <i class="bi bi-send-check me-1"></i> Resend Mobile Receipt
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm copy-receipt-btn">
                                <i class="bi bi-clipboard me-1"></i> Copy Receipt
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($notifLogs)): ?>
                    <div class="p-3 rounded-3 bg-light border text-start mb-4">
                        <h6 class="fw-bold mb-2"><i class="bi bi-bell-fill text-orange me-1"></i> Notifications Dispatched (SMS / Email)</h6>
                        <?php foreach ($notifLogs as $nl): ?>
                            <div class="small border-top pt-2 mt-2">
                                <span class="badge bg-dark text-gold me-1"><?php echo htmlspecialchars($nl['channel']); ?></span>
                                <span class="text-muted">to <?php echo htmlspecialchars($nl['recipient']); ?>:</span>
                                <div class="text-dark mt-1" style="white-space: pre-line;"><?php echo htmlspecialchars($nl['message']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="d-grid gap-2">
                    <a href="track.php?order=<?php echo urlencode($order['order_number']); ?>" class="btn btn-primary-custom btn-lg shadow">
                        <i class="bi bi-geo-alt-fill me-2"></i> Track Live Order Status
                    </a>
                    <div class="d-flex gap-2">
                        <a href="../reports/invoice.php?order=<?php echo urlencode($order['order_number']); ?>" target="_blank" class="btn btn-outline-dark flex-fill">
                            <i class="bi bi-printer me-1"></i> Print Invoice
                        </a>
                        <a href="menu.php" class="btn btn-outline-custom flex-fill">
                            <i class="bi bi-journal-text me-1"></i> Order More
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const receiptText = <?php echo json_encode($receiptText); ?>;
    const copyBtn = document.querySelector('.copy-receipt-btn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(receiptText);
            }
            showToast('Paid receipt copied to clipboard!', 'success');
        });
    }

    const resendBtn = document.querySelector('.resend-receipt-btn');
    if (resendBtn) {
        resendBtn.addEventListener('click', function() {
            const ord = this.dataset.order;
            fetch('../api/orders.php?action=share_receipt', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'order_number=' + encodeURIComponent(ord)
            })
            .then(r => r.json())
            .then(res => {
                showToast(res.message || 'Receipt dispatched!', res.success ? 'success' : 'danger');
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
