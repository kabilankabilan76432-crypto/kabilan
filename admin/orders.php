<?php
// Royal Biryani Palace (BiryaniTrack) - Admin Order Management (Accept/Reject, Status & Payment View)
$pageTitle = 'Orders Management - Royal Biryani Palace Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_order_status') {
        $orderId       = intval($_POST['order_id'] ?? 0);
        $newStatus     = trim($_POST['new_status'] ?? '');
        $pStatus       = trim($_POST['payment_status'] ?? '');
        $staffNote     = trim($_POST['staff_note'] ?? '');
        $assignedTable = trim($_POST['assigned_table'] ?? '');

        if ($orderId > 0 && !empty($newStatus)) {
            Order::updateStatus($orderId, $newStatus, $pStatus ?: null, $staffNote, $assignedTable !== '' ? $assignedTable : null);
            setFlash('success', "Order status updated to {$newStatus} and customer notified.");
        }
    }

    if ($action === 'accept_order') {
        $orderId = intval($_POST['order_id'] ?? 0);
        if ($orderId > 0) {
            Order::updateStatus($orderId, 'Order Accepted');
            setFlash('success', "Order accepted! Customer has been notified.");
        }
    }

    if ($action === 'reject_order') {
        $orderId = intval($_POST['order_id'] ?? 0);
        if ($orderId > 0) {
            Order::updateStatus($orderId, 'Rejected');
            setFlash('warning', "Order rejected and customer notified.");
        }
    }

    header('Location: orders.php');
    exit;
}

$statusFilter = $_GET['status'] ?? 'all';
$typeFilter   = $_GET['order_type'] ?? 'all';
$searchQuery  = $_GET['search'] ?? '';
$dateFrom     = $_GET['date_from'] ?? null;
$dateTo       = $_GET['date_to'] ?? null;

$orders = Order::getAllOrders($statusFilter, $searchQuery, $dateFrom, $dateTo, $typeFilter);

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-cart-check text-orange me-2"></i> Customer Orders &amp; Payments</h2>
                    <p class="text-muted small mb-0">Accept or reject incoming orders, update live delivery status, and verify payment status</p>
                </div>
            </div>

            <!-- Filters Bar -->
            <form method="GET" action="orders.php" class="card custom-card p-3 mb-4 shadow-sm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Booking Type</label>
                        <select name="order_type" class="form-select form-select-sm">
                            <option value="all" <?php echo $typeFilter === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="Delivery" <?php echo $typeFilter === 'Delivery' ? 'selected' : ''; ?>>Delivery</option>
                            <option value="Dine-In Pre-Booking" <?php echo $typeFilter === 'Dine-In Pre-Booking' ? 'selected' : ''; ?>>Dine-In Pre-Booking</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Order Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                            <?php foreach (['Order Placed', 'Order Accepted', 'Preparing Food', 'Table Ready', 'Out for Delivery', 'Delivered', 'Served', 'Rejected', 'Cancelled', 'Awaiting Payment'] as $st): ?>
                                <option value="<?php echo $st; ?>" <?php echo $statusFilter === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Search Keyword</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Order ID / Name / Phone" value="<?php echo htmlspecialchars($searchQuery); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">From Date</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($dateFrom ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">To Date</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($dateTo ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-custom btn-sm w-100"><i class="bi bi-filter me-1"></i> Filter</button>
                    </div>
                </div>
            </form>

            <!-- Orders Table -->
            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Order ID &amp; Items</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Payment Status</th>
                                    <th>Order Status</th>
                                    <th class="pe-4 text-end">Accept / Reject / Update</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $ord):
                                    $normStatus = normalizeOrderStatus($ord['order_status']);
                                    $items = Order::getOrderItems($ord['id']);
                                ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-orange">
                                                <?php echo htmlspecialchars($ord['order_number']); ?>
                                                <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                                                    <span class="badge bg-warning text-dark ms-1">DINE-IN PRE-BOOK</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted d-block"><?php echo formatDateTime($ord['created_at']); ?></small>
                                            <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'):
                                                $admMeta = getPrebookingTimingMeta($ord['visit_date'] ?? '', $ord['visit_time'] ?? '', $normStatus);
                                            ?>
                                                <small class="text-gold d-block">
                                                    <i class="bi bi-calendar2-check me-1"></i><?php echo htmlspecialchars($admMeta['visit_display']); ?> &bull; Prep: <?php echo htmlspecialchars($admMeta['prep_start_label']); ?> (<?php echo intval($ord['guest_count'] ?? 1); ?> Guests, <?php echo htmlspecialchars($ord['table_preference'] ?? ''); ?>)
                                                    <?php if (!empty($ord['assigned_table'])): ?> &bull; <strong><?php echo htmlspecialchars($ord['assigned_table']); ?></strong><?php endif; ?>
                                                    <span class="badge <?php echo $admMeta['badge_class']; ?> ms-1"><?php echo htmlspecialchars($admMeta['urgency_text']); ?></span>
                                                </small>
                                            <?php endif; ?>
                                            <small class="text-muted">
                                                <?php
                                                $itemLabels = array_map(function ($it) {
                                                    return intval($it['quantity']) . 'x ' . $it['item_name'];
                                                }, $items);
                                                echo htmlspecialchars(implode(', ', $itemLabels));
                                                ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($ord['customer_phone']); ?></small>
                                            <small class="text-muted"><?php echo htmlspecialchars($ord['delivery_address']); ?></small>
                                        </td>
                                        <td class="fw-bold"><?php echo formatCurrency($ord['total_amount']); ?></td>
                                        <td>
                                            <?php echo getPaymentStatusBadge($ord['payment_status']); ?>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($ord['payment_method']); ?></small>
                                            <?php if (!empty($ord['payment_ref'])): ?>
                                                <small class="text-success d-block">Ref: <code><?php echo htmlspecialchars($ord['payment_ref']); ?></code></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo getOrderStatusBadge($normStatus); ?></td>
                                        <td class="pe-4 text-end">
                                            <?php if ($normStatus === 'Order Placed'): ?>
                                                <div class="d-inline-flex gap-1 mb-1">
                                                    <form method="POST" action="orders.php" class="d-inline">
                                                        <input type="hidden" name="action" value="accept_order">
                                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-success fw-bold" title="Accept Order">
                                                            <i class="bi bi-check-circle me-1"></i> Accept
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="orders.php" class="d-inline" onsubmit="return confirm('Reject this order?');">
                                                        <input type="hidden" name="action" value="reject_order">
                                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Reject Order">
                                                            <i class="bi bi-x-circle me-1"></i> Reject
                                                        </button>
                                                    </form>
                                                </div>
                                                <br>
                                            <?php endif; ?>

                                            <form method="POST" action="orders.php" class="d-inline-flex gap-1 align-items-center">
                                                <input type="hidden" name="action" value="update_order_status">
                                                <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">

                                                <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                                                    <input type="text" name="assigned_table" class="form-control form-control-sm" style="width: 90px;" placeholder="Table #" value="<?php echo htmlspecialchars($ord['assigned_table'] ?? ''); ?>">
                                                <?php endif; ?>

                                                <input type="text" name="staff_note" class="form-control form-control-sm" style="width: 135px;" placeholder="Update note...">

                                                <select name="new_status" class="form-select form-select-sm" style="width: 150px;">
                                                    <?php foreach (['Order Placed', 'Order Accepted', 'Preparing Food', 'Table Ready', 'Out for Delivery', 'Delivered', 'Served', 'Rejected', 'Cancelled'] as $st): ?>
                                                        <option value="<?php echo $st; ?>" <?php echo $normStatus === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                                    <?php endforeach; ?>
                                                </select>

                                                <select name="payment_status" class="form-select form-select-sm" style="width: 100px;">
                                                    <?php foreach (['Pending', 'Paid', 'Failed', 'Refunded'] as $ps): ?>
                                                        <option value="<?php echo $ps; ?>" <?php echo $ord['payment_status'] === $ps ? 'selected' : ''; ?>><?php echo $ps; ?></option>
                                                    <?php endforeach; ?>
                                                </select>

                                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Save Status"><i class="bi bi-check-lg"></i></button>
                                            </form>

                                            <?php if ($ord['payment_status'] === 'Paid'):
                                                $fullOrder = Order::findById($ord['id']);
                                                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                                                $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . getAppUrl();
                                                $waShare = 'https://wa.me/' . formatWhatsAppPhone($ord['customer_phone']) . '?text=' . rawurlencode(buildShareReceiptText($fullOrder, $baseUrl));
                                            ?>
                                                <a href="<?php echo htmlspecialchars($waShare); ?>" target="_blank" class="btn btn-sm btn-success ms-1" title="Share Paid Receipt to Mobile">
                                                    <i class="bi bi-whatsapp"></i>
                                                </a>
                                            <?php endif; ?>

                                            <a href="../reports/invoice.php?order=<?php echo urlencode($ord['order_number']); ?>" class="btn btn-sm btn-outline-secondary ms-1" target="_blank" title="Print Invoice">
                                                <i class="bi bi-printer"></i>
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
