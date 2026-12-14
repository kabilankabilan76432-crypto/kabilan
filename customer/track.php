<?php
// Royal Biryani Palace (BiryaniTrack) - Live Customer Order Tracking & Staff Update Feed
$pageTitle = 'Track Order - Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

$searchOrderNo = trim($_GET['order'] ?? '');
$order = !empty($searchOrderNo) ? Order::findByOrderNumber($searchOrderNo) : null;

$user = currentUser();
$myOrders = ($user && !isStaff()) ? Order::getCustomerOrders($user['id']) : [];

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . getAppUrl();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="text-center mb-4">
        <h2 class="fw-bold"><i class="bi bi-geo-alt-fill text-orange me-2"></i> Live Biryani Order Tracking</h2>
        <p class="text-muted small">See live kitchen &amp; staff updates from order acceptance to doorstep delivery</p>
    </div>

    <!-- Search Box -->
    <div class="row justify-content-center mb-4">
        <div class="col-md-7 col-lg-5">
            <form method="GET" action="track.php" class="card p-2 custom-card shadow">
                <div class="input-group">
                    <input type="text" name="order" class="form-control form-control-lg border-0" placeholder="Enter Order ID (e.g. BT-20260805-001)" required value="<?php echo htmlspecialchars($searchOrderNo); ?>">
                    <button class="btn btn-primary-custom px-4" type="submit"><i class="bi bi-search me-1"></i> Track</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$order && !empty($myOrders)): ?>
        <div class="row justify-content-center mb-4">
            <div class="col-lg-8">
                <div class="card custom-card p-3 shadow-sm">
                    <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-orange me-1"></i> Your Recent Orders (Click to Track Live)</h6>
                    <div class="list-group list-group-flush">
                        <?php foreach (array_slice($myOrders, 0, 5) as $mo): ?>
                            <a href="track.php?order=<?php echo urlencode($mo['order_number']); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="fw-bold text-orange"><?php echo htmlspecialchars($mo['order_number']); ?></span>
                                    <small class="text-muted ms-2"><?php echo formatDateTime($mo['created_at']); ?></small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold"><?php echo formatCurrency($mo['total_amount']); ?></span>
                                    <?php echo getOrderStatusBadge($mo['order_status']); ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($order):
        $status = normalizeOrderStatus($order['order_status']);
        $isPrebook = (($order['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking');
        $steps = $isPrebook
            ? ['Order Placed', 'Order Accepted', 'Preparing Food', 'Table Ready', 'Served']
            : ['Order Placed', 'Order Accepted', 'Preparing Food', 'Out for Delivery', 'Delivered'];
        $currentIdx = array_search($status, $steps, true);
        if ($currentIdx === false) {
            // Map cross-mode final statuses safely
            if ($isPrebook && $status === 'Out for Delivery') $currentIdx = 3;
            elseif ($isPrebook && $status === 'Delivered') $currentIdx = 4;
            else $currentIdx = -1;
        }
        $isPaid = ($order['payment_status'] === 'Paid');
        $receiptText = buildShareReceiptText($order, $baseUrl);
        $waPhone = formatWhatsAppPhone($order['customer_phone']);
        $whatsappUrl = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($receiptText);
        $smsUrl = 'sms:' . $order['customer_phone'] . '?body=' . rawurlencode($receiptText);
    ?>
        <div class="card custom-card shadow-lg mb-5"
             id="trackingCard"
             data-order-number="<?php echo htmlspecialchars($order['order_number']); ?>"
             data-status="<?php echo htmlspecialchars($status); ?>"
             data-pay-status="<?php echo htmlspecialchars($order['payment_status']); ?>"
             data-updated-at="<?php echo htmlspecialchars($order['updated_at'] ?? ''); ?>">
            <div class="card-header bg-brand-black text-white p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div>
                    <span class="text-white-50 small d-block">
                        <?php echo $isPrebook ? '<span class="badge bg-warning text-dark me-1">DINE-IN PRE-BOOKING</span>' : ''; ?>
                        Order Reference ID
                    </span>
                    <h4 class="fw-bold text-gold mb-0"><?php echo htmlspecialchars($order['order_number']); ?></h4>
                    <small class="text-white-50">Last Staff Update: <span id="lastUpdatedText"><?php echo formatDateTime($order['updated_at'] ?? $order['created_at']); ?></span></small>
                </div>
                <div class="mt-2 mt-md-0 text-md-end">
                    <span class="badge bg-secondary p-2 mb-1 d-inline-block"><?php echo formatDateTime($order['created_at']); ?></span>
                    <span id="liveStatusBadge"><?php echo getOrderStatusBadge($status); ?></span>
                </div>
            </div>

            <div class="card-body p-4 p-md-5">
                <?php if ($status === 'Awaiting Payment'): ?>
                    <div class="alert alert-warning text-center p-4">
                        <i class="bi bi-qr-code-scan fs-1 d-block mb-2"></i>
                        <h4 class="fw-bold">Payment Verification Pending</h4>
                        <p class="mb-3">Complete your Google Pay / UPI payment to confirm this order.</p>
                        <a href="payment.php?order=<?php echo urlencode($order['order_number']); ?>&auto_gpay=1" class="btn btn-primary-custom">Complete Payment Now</a>
                    </div>
                <?php elseif (in_array($status, ['Rejected', 'Cancelled'], true)): ?>
                    <div class="alert alert-danger text-center p-4 shadow-sm">
                        <i class="bi bi-x-octagon-fill fs-1 d-block mb-2"></i>
                        <h4 class="fw-bold">Order <?php echo htmlspecialchars($status); ?></h4>
                        <p class="mb-0">This order was <?php echo strtolower(htmlspecialchars($status)); ?>. Please contact <?php echo RESTAURANT_PHONE; ?> for assistance.</p>
                    </div>
                <?php else: ?>
                    <!-- 5-Stage Progress Timeline -->
                    <div class="timeline-steps">
                        <?php
                        $stepMeta = $isPrebook ? [
                            ['Order Placed',   'bi-receipt',             'Pre-booking received'],
                            ['Order Accepted', 'bi-hand-thumbs-up-fill', 'Table & order confirmed'],
                            ['Preparing Food', 'bi-fire',                'Cooking fresh for arrival'],
                            ['Table Ready',    'bi-cup-hot-fill',        'Hot Biryani & table ready!'],
                            ['Served',         'bi-house-heart-fill',    'Enjoy dining at our hotel!'],
                        ] : [
                            ['Order Placed',     'bi-receipt',             'Received by restaurant'],
                            ['Order Accepted',   'bi-hand-thumbs-up-fill', 'Accepted by staff'],
                            ['Preparing Food',   'bi-fire',                'Dum cooking in kitchen'],
                            ['Out for Delivery', 'bi-truck',               'Rider on the way'],
                            ['Delivered',        'bi-house-heart-fill',    'Enjoy your Biryani!'],
                        ];
                        foreach ($stepMeta as $idx => $meta):
                            $cls = '';
                            if ($currentIdx > $idx || ($currentIdx === 4 && $idx === 4)) {
                                $cls = 'completed';
                            } elseif ($currentIdx === $idx) {
                                $cls = 'active';
                            }
                        ?>
                            <div class="step-item <?php echo $cls; ?>" data-step-index="<?php echo $idx; ?>">
                                <div class="step-icon"><i class="bi <?php echo $meta[1]; ?>"></i></div>
                                <div>
                                    <h6 class="fw-bold mb-1"><?php echo $meta[0]; ?></h6>
                                    <small class="text-muted"><?php echo $meta[2]; ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-center text-muted small mb-0"><i class="bi bi-arrow-repeat me-1"></i> Live tracking auto-refreshes every 5 seconds when staff updates your order</p>
                <?php endif; ?>

                <?php if ($isPrebook):
                    $trackMeta = getPrebookingTimingMeta($order['visit_date'] ?? '', $order['visit_time'] ?? '', $normStatus);
                ?>
                    <div class="mt-4 p-3 rounded-3 border border-warning" style="background: rgba(212, 175, 55, 0.12);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                            <h6 class="fw-bold text-gold mb-0"><i class="bi bi-calendar2-check-fill me-2"></i> Your Hotel Dine-In Pre-Booking Pass</h6>
                            <div class="d-flex gap-2 align-items-center">
                                <span class="badge <?php echo $trackMeta['badge_class']; ?>"><?php echo htmlspecialchars($trackMeta['urgency_text']); ?></span>
                                <?php if (!empty($order['assigned_table'])): ?>
                                    <span class="badge bg-success fs-6">Assigned Table: <?php echo htmlspecialchars($order['assigned_table']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row g-2 small">
                            <div class="col-sm-3"><strong>Date:</strong> <?php echo htmlspecialchars($order['visit_date'] ?? ''); ?></div>
                            <div class="col-sm-3"><strong>Arrival:</strong> <?php echo htmlspecialchars(formatVisitTimeDisplay($order['visit_time'] ?? '')); ?></div>
                            <div class="col-sm-3"><strong>Kitchen Prep:</strong> <?php echo htmlspecialchars($trackMeta['prep_start_label']); ?></div>
                            <div class="col-sm-3"><strong>Guests:</strong> <?php echo intval($order['guest_count'] ?? 1); ?> (<?php echo htmlspecialchars($order['table_preference'] ?? 'Standard'); ?>)</div>
                            <div class="col-12 text-muted"><i class="bi bi-geo-alt-fill text-orange me-1"></i> <strong>Hotel Address:</strong> <?php echo RESTAURANT_NAME; ?>, <?php echo RESTAURANT_ADDRESS; ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Staff / Kitchen & Rider Update Feed -->
                <div class="mt-4 p-3 rounded-3 bg-light border">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0"><i class="bi bi-broadcast text-orange me-2"></i> Live Staff &amp; Delivery Updates</h6>
                        <?php if (!empty($order['delivery']['driver_name']) && $order['delivery']['driver_name'] !== 'Pending Assignment'): ?>
                            <span class="badge bg-dark text-gold"><i class="bi bi-person-badge me-1"></i> Rider: <?php echo htmlspecialchars($order['delivery']['driver_name']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($order['delivery']['notes'])): ?>
                        <div class="alert alert-info py-2 px-3 small mb-2">
                            <strong>Latest Kitchen/Delivery Note:</strong> <?php echo htmlspecialchars($order['delivery']['notes']); ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order['updates'])): ?>
                        <ul class="list-unstyled mb-0 small">
                            <?php foreach (array_slice($order['updates'], 0, 6) as $upd): ?>
                                <li class="py-1 border-top d-flex justify-content-between gap-2">
                                    <span><strong class="text-orange"><?php echo htmlspecialchars($upd['title'] ?? $upd['type']); ?>:</strong> <?php echo htmlspecialchars($upd['message']); ?></span>
                                    <span class="text-muted flex-shrink-0"><?php echo formatDateTime($upd['created_at']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <small class="text-muted">Waiting for kitchen staff status updates...</small>
                    <?php endif; ?>
                </div>

                <?php if ($isPaid): ?>
                    <div class="mt-4 p-3 rounded-3 bg-success bg-opacity-10 border border-success">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <div>
                                <h6 class="fw-bold text-success mb-1"><i class="bi bi-receipt me-1"></i> Order Paid — Share Receipt to <?php echo htmlspecialchars($order['customer_phone']); ?></h6>
                                <small class="text-muted">Share your itemized paid receipt directly to the mentioned mobile number.</small>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="<?php echo htmlspecialchars($whatsappUrl); ?>" target="_blank" class="btn btn-success btn-sm fw-bold">
                                    <i class="bi bi-whatsapp me-1"></i> WhatsApp Receipt
                                </a>
                                <a href="<?php echo htmlspecialchars($smsUrl); ?>" class="btn btn-outline-dark btn-sm fw-bold">
                                    <i class="bi bi-chat-dots me-1"></i> SMS Receipt
                                </a>
                                <button type="button" class="btn btn-outline-primary btn-sm fw-bold resend-receipt-btn" data-order="<?php echo htmlspecialchars($order['order_number']); ?>">
                                    <i class="bi bi-send-check me-1"></i> Send SMS Alert
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <hr class="my-4">

                <div class="row g-4">
                    <div class="col-md-7">
                        <h5 class="fw-bold mb-3"><i class="bi bi-basket-fill me-2 text-orange"></i> Ordered Items</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Qty</th>
                                        <th>Price</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order['items'] as $item): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></td>
                                            <td><?php echo intval($item['quantity']); ?></td>
                                            <td><?php echo formatCurrency($item['unit_price']); ?></td>
                                            <td class="text-end fw-bold text-orange"><?php echo formatCurrency($item['subtotal']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <a href="../reports/invoice.php?order=<?php echo urlencode($order['order_number']); ?>" target="_blank" class="btn btn-sm btn-outline-dark mt-2">
                            <i class="bi bi-printer me-1"></i> View / Print Tax Invoice
                        </a>
                    </div>

                    <div class="col-md-5">
                        <div class="p-4 bg-light rounded-3 border">
                            <h5 class="fw-bold mb-3"><i class="bi bi-person-fill me-2 text-orange"></i> Delivery &amp; Payment</h5>
                            <p class="mb-1 small"><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p class="mb-1 small"><strong>Mobile:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                            <p class="mb-2 small"><strong>Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                            <p class="mb-1 small"><strong>Payment:</strong> <?php echo htmlspecialchars($order['payment_method']); ?> <span id="livePayBadge"><?php echo getPaymentStatusBadge($order['payment_status']); ?></span></p>
                            <?php if (!empty($order['payment_ref'])): ?>
                                <p class="mb-2 small"><strong>Transaction Ref:</strong> <code><?php echo htmlspecialchars($order['payment_ref']); ?></code></p>
                            <?php endif; ?>

                            <hr>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Subtotal:</span>
                                <span><?php echo formatCurrency($order['subtotal']); ?></span>
                            </div>
                            <?php if (floatval($order['discount_amount'] ?? 0) > 0): ?>
                                <div class="d-flex justify-content-between small mb-1 text-success">
                                    <span>Discount (<?php echo htmlspecialchars($order['coupon_code']); ?>):</span>
                                    <span>-<?php echo formatCurrency($order['discount_amount']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">GST (5%):</span>
                                <span><?php echo formatCurrency($order['tax_amount']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Delivery:</span>
                                <span><?php echo floatval($order['delivery_charge'] ?? 0) == 0 ? 'FREE' : formatCurrency($order['delivery_charge']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between fs-5 fw-bold pt-2 border-top">
                                <span>Grand Total:</span>
                                <span class="text-orange"><?php echo formatCurrency($order['total_amount']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif (!empty($searchOrderNo)): ?>
        <div class="alert alert-warning text-center py-4">
            <i class="bi bi-exclamation-triangle fs-1 d-block mb-2"></i>
            <h5>No Order Found with ID "<?php echo htmlspecialchars($searchOrderNo); ?>"</h5>
            <p class="mb-0">Please check your Order ID and try again.</p>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const resendBtn = document.querySelector('.resend-receipt-btn');
    if (resendBtn) {
        resendBtn.addEventListener('click', function() {
            fetch('../api/orders.php?action=share_receipt', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'order_number=' + encodeURIComponent(this.dataset.order)
            })
            .then(r => r.json())
            .then(res => {
                showToast(res.message || 'Receipt sent!', res.success ? 'success' : 'danger');
            });
        });
    }

    const card = document.getElementById('trackingCard');
    if (!card) return;

    const orderNo = card.dataset.orderNumber;
    const currentStatus = card.dataset.status;
    const currentPayStatus = card.dataset.payStatus;
    const currentUpdatedAt = card.dataset.updatedAt;

    if (['Delivered', 'Served', 'Cancelled', 'Rejected'].includes(currentStatus) && currentPayStatus === 'Paid') return;

    setInterval(() => {
        fetch('../api/orders.php?action=track&order=' + encodeURIComponent(orderNo))
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data) {
                    const newStatus = res.data.normalized_status || res.data.order_status;
                    const newPay = res.data.payment_status;
                    const newUpdated = res.data.updated_at || '';
                    if (newStatus !== currentStatus || newPay !== currentPayStatus || newUpdated !== currentUpdatedAt) {
                        window.location.reload();
                    }
                }
            })
            .catch(() => {});
    }, 5000);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
