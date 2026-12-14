<?php
// Royal Biryani Palace (BiryaniTrack) - Dedicated Staff & Admin Dine-In Pre-Booking Timing Schedule
$pageTitle = 'Pre-Booking Timing Schedule - Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireStaff();

$viewFilter = $_GET['view'] ?? 'active';
if (!in_array($viewFilter, ['active', 'all', 'completed'], true)) {
    $viewFilter = 'active';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_prebooking') {
    $orderId       = intval($_POST['order_id'] ?? 0);
    $newStatus     = trim($_POST['new_status'] ?? '');
    $pStatus       = trim($_POST['payment_status'] ?? '');
    $staffNote     = trim($_POST['staff_note'] ?? '');
    $assignedTable = trim($_POST['assigned_table'] ?? '');

    if ($orderId > 0 && !empty($newStatus)) {
        if (in_array($newStatus, ['Served', 'Delivered'], true) && empty($pStatus)) {
            $pStatus = 'Paid';
        }
        Order::updateStatus(
            $orderId,
            $newStatus,
            $pStatus ?: null,
            $staffNote,
            $assignedTable !== '' ? $assignedTable : null
        );
        setFlash('success', "Pre-booking updated to {$newStatus}. Customer live pass & prep status updated.");
        header('Location: prebookings.php?view=' . urlencode($viewFilter));
        exit;
    }
}

$allPrebookings = Order::getAllOrders('all', '', null, null, 'Dine-In Pre-Booking');
$activeCount = 0;
$urgentCount = 0;
$expectedGuests = 0;
$readyOrPreppingCount = 0;
$filteredOrders = [];

foreach ($allPrebookings as $pb) {
    $norm = normalizeOrderStatus($pb['order_status']);
    $meta = getPrebookingTimingMeta($pb['visit_date'] ?? '', $pb['visit_time'] ?? '', $norm);
    $pb['_timing'] = $meta;
    $pb['_norm_status'] = $norm;

    $isClosed = in_array($norm, ['Served', 'Delivered', 'Cancelled', 'Rejected'], true);
    if (!$isClosed && $norm !== 'Awaiting Payment') {
        $activeCount++;
        $expectedGuests += intval($pb['guest_count'] ?? 1);
        if ($meta['is_urgent']) {
            $urgentCount++;
        }
        if (in_array($norm, ['Preparing Food', 'Table Ready'], true)) {
            $readyOrPreppingCount++;
        }
    }

    if ($viewFilter === 'active' && ($isClosed || $norm === 'Awaiting Payment')) {
        continue;
    }
    if ($viewFilter === 'completed' && !in_array($norm, ['Served', 'Delivered'], true)) {
        continue;
    }
    $filteredOrders[] = $pb;
}

usort($filteredOrders, function ($a, $b) {
    return $a['_timing']['sort_key'] <=> $b['_timing']['sort_key'];
});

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
                    <h3 class="fw-bold mb-1"><i class="bi bi-calendar2-check-fill text-gold me-2"></i> Hotel Dine-In Pre-Booking Timing Schedule</h3>
                    <p class="text-muted small mb-0">Sorted by customer arrival time so the kitchen starts Dum Biryani 25 minutes ahead and serves fresh on arrival</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <a href="index.php" class="btn btn-outline-custom btn-sm"><i class="bi bi-display me-1"></i> KDS Board</a>
                    <button class="btn btn-gold btn-sm fw-bold" onclick="window.location.reload()"><i class="bi bi-arrow-clockwise me-1"></i> Refresh Timings</button>
                </div>
            </div>

            <!-- Timing KPI Strip -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card p-3 border-start border-4 border-warning">
                        <small class="text-muted text-uppercase fw-bold">Upcoming Active</small>
                        <h3 class="fw-bold mb-0 mt-1 text-gold"><?php echo $activeCount; ?></h3>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card p-3 border-start border-4 border-danger">
                        <small class="text-muted text-uppercase fw-bold">Prep Now / Urgent</small>
                        <h3 class="fw-bold mb-0 mt-1 text-danger"><?php echo $urgentCount; ?></h3>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card p-3 border-start border-4 border-info">
                        <small class="text-muted text-uppercase fw-bold">Expected Guests</small>
                        <h3 class="fw-bold mb-0 mt-1"><?php echo $expectedGuests; ?></h3>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card p-3 border-start border-4 border-success">
                        <small class="text-muted text-uppercase fw-bold">Cooking / Table Ready</small>
                        <h3 class="fw-bold mb-0 mt-1 text-success"><?php echo $readyOrPreppingCount; ?></h3>
                    </div>
                </div>
            </div>

            <!-- Filter Tabs & Search -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <div class="btn-group">
                    <a href="prebookings.php?view=active" class="btn btn-sm <?php echo $viewFilter === 'active' ? 'btn-primary-custom' : 'btn-outline-secondary'; ?>">Active &amp; Upcoming</a>
                    <a href="prebookings.php?view=all" class="btn btn-sm <?php echo $viewFilter === 'all' ? 'btn-primary-custom' : 'btn-outline-secondary'; ?>">All Pre-Bookings</a>
                    <a href="prebookings.php?view=completed" class="btn btn-sm <?php echo $viewFilter === 'completed' ? 'btn-primary-custom' : 'btn-outline-secondary'; ?>">Served &amp; Completed</a>
                </div>
                <div style="min-width: 250px;">
                    <input type="text" id="tableSearchInput" class="form-control form-control-sm" placeholder="Search order ID, guest, table...">
                </div>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 searchable-table">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Arrival &amp; Kitchen Prep Timing</th>
                                    <th>Order &amp; Items</th>
                                    <th>Guest &amp; Table</th>
                                    <th>Amount &amp; Payment</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-end">Assign Table &amp; Update Timing Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($filteredOrders)): ?>
                                    <?php foreach ($filteredOrders as $ord):
                                        $meta = $ord['_timing'];
                                        $normStatus = $ord['_norm_status'];
                                        $items = Order::getOrderItems($ord['id']);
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
                                                <span class="badge <?php echo $meta['badge_class']; ?> mb-1"><?php echo htmlspecialchars($meta['urgency_text']); ?></span>
                                                <div class="fw-bold text-gold"><?php echo htmlspecialchars($meta['visit_display']); ?></div>
                                                <small class="text-muted d-block">
                                                    <i class="bi bi-alarm me-1"></i> Start Prep: <strong><?php echo htmlspecialchars($meta['prep_start_label']); ?></strong>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-orange"><?php echo htmlspecialchars($ord['order_number']); ?></div>
                                                <small class="text-muted d-block">
                                                    <?php
                                                    $itemLabels = array_map(function ($it) {
                                                        return intval($it['quantity']) . 'x ' . $it['item_name'];
                                                    }, $items);
                                                    echo htmlspecialchars(implode(', ', $itemLabels));
                                                    ?>
                                                </small>
                                                <?php if (!empty($ord['notes'])): ?>
                                                    <small class="text-danger d-block"><i class="bi bi-exclamation-circle me-1"></i> <?php echo htmlspecialchars($ord['notes']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($ord['customer_phone']); ?> &bull; <?php echo intval($ord['guest_count'] ?? 1); ?> Guests</small>
                                                <small class="text-gold d-block"><?php echo htmlspecialchars($ord['table_preference'] ?? 'Standard'); ?></small>
                                                <?php if (!empty($ord['assigned_table'])): ?>
                                                    <span class="badge bg-success mt-1"><?php echo htmlspecialchars($ord['assigned_table']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?php echo formatCurrency($ord['total_amount']); ?></div>
                                                <div class="mt-1"><?php echo getPaymentStatusBadge($ord['payment_status']); ?></div>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($ord['payment_method']); ?></small>
                                            </td>
                                            <td><?php echo getOrderStatusBadge($normStatus); ?></td>
                                            <td class="pe-4 text-end">
                                                <form method="POST" action="prebookings.php?view=<?php echo urlencode($viewFilter); ?>" class="d-inline-flex flex-wrap gap-1 align-items-center justify-content-end">
                                                    <input type="hidden" name="action" value="update_prebooking">
                                                    <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                    <input type="text" name="assigned_table" class="form-control form-control-sm" style="width: 110px;" placeholder="Table #" value="<?php echo htmlspecialchars($ord['assigned_table'] ?? ''); ?>">
                                                    <select name="new_status" class="form-select form-select-sm" style="width: 145px;">
                                                        <?php foreach (['Order Placed', 'Order Accepted', 'Preparing Food', 'Table Ready', 'Served', 'Cancelled'] as $st): ?>
                                                            <option value="<?php echo $st; ?>" <?php echo $normStatus === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <select name="payment_status" class="form-select form-select-sm" style="width: 110px;">
                                                        <option value="">Pay Unchanged</option>
                                                        <option value="Paid" <?php echo $isPaid ? 'selected' : ''; ?>>Mark Paid</option>
                                                        <option value="Pending">Pending</option>
                                                    </select>
                                                    <input type="text" name="staff_note" class="form-control form-control-sm" style="width: 150px;" placeholder="Live update note...">
                                                    <button type="submit" class="btn btn-sm btn-primary-custom">Update</button>
                                                    <?php if ($waUrl): ?>
                                                        <a href="<?php echo htmlspecialchars($waUrl); ?>" target="_blank" class="btn btn-sm btn-success" title="Share Paid Receipt via WhatsApp">
                                                            <i class="bi bi-whatsapp"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            No Dine-In Pre-Bookings match this view.
                                        </td>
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
