<?php
// Royal Biryani Palace (BiryaniTrack) - Kitchen Staff Order Queue & Live Status Updater
$pageTitle = 'Order Queue - Royal Biryani Palace Staff';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireStaff();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_order_status') {
    $orderId       = intval($_POST['order_id'] ?? 0);
    $newStatus     = trim($_POST['new_status'] ?? '');
    $pStatus       = trim($_POST['payment_status'] ?? '');
    $staffNote     = trim($_POST['staff_note'] ?? '');
    $assignedTable = trim($_POST['assigned_table'] ?? '');

    if ($orderId > 0 && !empty($newStatus)) {
        Order::updateStatus($orderId, $newStatus, $pStatus ?: null, $staffNote, $assignedTable !== '' ? $assignedTable : null);
        setFlash('success', "Order updated to {$newStatus}. Customer tracking & mobile receipt updated if Paid.");
        header('Location: orders.php');
        exit;
    }
}

$orders = Order::getAllOrders('all');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . getAppUrl();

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
                    <h3 class="fw-bold mb-1"><i class="bi bi-list-check text-orange me-2"></i> Staff Order Queue &amp; Live Tracking Updates</h3>
                    <p class="text-muted small mb-0">Update any order stage, add live notes for customers, mark payments Paid, and share receipts</p>
                </div>
                <div class="mt-2 mt-md-0">
                    <input type="text" id="tableSearchInput" class="form-control form-control-sm" placeholder="Search order, customer, phone...">
                </div>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 searchable-table">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th class="pe-4 text-end">Staff Live Update &amp; Share Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $ord):
                                    $normStatus = normalizeOrderStatus($ord['order_status']);
                                    $isPaid = ($ord['payment_status'] === 'Paid');
                                    $fullOrd = $isPaid ? Order::findById($ord['id']) : null;
                                    $waUrl = '';
                                    if ($fullOrd) {
                                        $rcpt = buildShareReceiptText($fullOrd, $baseUrl);
                                        $waUrl = 'https://wa.me/' . formatWhatsAppPhone($ord['customer_phone']) . '?text=' . rawurlencode($rcpt);
                                    }
                                ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-orange">
                                                <?php echo htmlspecialchars($ord['order_number']); ?>
                                                <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                                                    <span class="badge bg-warning text-dark ms-1">PRE-BOOK</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted d-block"><?php echo formatDateTime($ord['created_at']); ?></small>
                                            <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'):
                                                $stMeta = getPrebookingTimingMeta($ord['visit_date'] ?? '', $ord['visit_time'] ?? '', $normStatus);
                                            ?>
                                                <small class="text-gold d-block">
                                                    <i class="bi bi-calendar2-check me-1"></i><?php echo htmlspecialchars($stMeta['visit_display']); ?> &bull; Prep: <?php echo htmlspecialchars($stMeta['prep_start_label']); ?> (<?php echo intval($ord['guest_count'] ?? 1); ?>G)
                                                    <?php if (!empty($ord['assigned_table'])): ?> &bull; <strong><?php echo htmlspecialchars($ord['assigned_table']); ?></strong><?php endif; ?>
                                                    <span class="badge <?php echo $stMeta['badge_class']; ?> ms-1"><?php echo htmlspecialchars($stMeta['urgency_text']); ?></span>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($ord['customer_phone']); ?></small>
                                        </td>
                                        <td class="fw-bold"><?php echo formatCurrency($ord['total_amount']); ?></td>
                                        <td><?php echo getOrderStatusBadge($normStatus); ?></td>
                                        <td><?php echo getPaymentStatusBadge($ord['payment_status']); ?></td>
                                        <td class="pe-4 text-end">
                                            <form method="POST" action="orders.php" class="d-inline-flex flex-wrap gap-1 align-items-center justify-content-end">
                                                <input type="hidden" name="action" value="update_order_status">
                                                <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">

                                                <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                                                    <input type="text" name="assigned_table" class="form-control form-control-sm" style="width: 95px;" placeholder="Table #" value="<?php echo htmlspecialchars($ord['assigned_table'] ?? ''); ?>">
                                                <?php endif; ?>

                                                <input type="text" name="staff_note" class="form-control form-control-sm" style="width: 155px;" placeholder="Live update note...">

                                                <select name="new_status" class="form-select form-select-sm" style="width: 145px;">
                                                    <?php foreach (['Order Placed', 'Order Accepted', 'Preparing Food', 'Table Ready', 'Out for Delivery', 'Delivered', 'Served', 'Rejected', 'Cancelled'] as $st): ?>
                                                        <option value="<?php echo $st; ?>" <?php echo $normStatus === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                                    <?php endforeach; ?>
                                                </select>

                                                <select name="payment_status" class="form-select form-select-sm" style="width: 100px;">
                                                    <?php foreach (['Pending', 'Paid', 'Failed', 'Refunded'] as $ps): ?>
                                                        <option value="<?php echo $ps; ?>" <?php echo $ord['payment_status'] === $ps ? 'selected' : ''; ?>><?php echo $ps; ?></option>
                                                    <?php endforeach; ?>
                                                </select>

                                                <button type="submit" class="btn btn-sm btn-primary-custom" title="Save & Notify Customer">
                                                    <i class="bi bi-check-lg"></i> Update
                                                </button>
                                            </form>

                                            <?php if ($isPaid && $waUrl): ?>
                                                <a href="<?php echo htmlspecialchars($waUrl); ?>" target="_blank" class="btn btn-sm btn-success ms-1" title="Share Paid Receipt to Mobile">
                                                    <i class="bi bi-whatsapp"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="../customer/track.php?order=<?php echo urlencode($ord['order_number']); ?>" class="btn btn-sm btn-outline-secondary ms-1" target="_blank" title="Customer Tracking View">
                                                <i class="bi bi-geo-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
