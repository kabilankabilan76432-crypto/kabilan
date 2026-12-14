<?php
// Royal Biryani Palace (BiryaniTrack) - Kitchen Display System (KDS) & Live Staff Updater
$pageTitle = 'Kitchen Display System - Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireStaff();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderId       = intval($_POST['order_id'] ?? 0);
    $newStatus     = trim($_POST['new_status'] ?? '');
    $pStatus       = trim($_POST['payment_status'] ?? '');
    $staffNote     = trim($_POST['staff_note'] ?? '');
    $assignedTable = trim($_POST['assigned_table'] ?? '');

    if ($orderId > 0 && !empty($newStatus)) {
        if (in_array($newStatus, ['Delivered', 'Served'], true) && empty($pStatus)) {
            $pStatus = 'Paid';
        }
        Order::updateStatus($orderId, $newStatus, $pStatus ?: null, $staffNote, $assignedTable !== '' ? $assignedTable : null);
        setFlash('success', "Order status updated to {$newStatus} and customer tracking updated!");
        header('Location: index.php');
        exit;
    }
}

$placedOrders    = array_merge(Order::getAllOrders('Order Placed'), Order::getAllOrders('Order Accepted'));
$preparingOrders = Order::getAllOrders('Preparing Food');
$deliveryOrders  = array_merge(Order::getAllOrders('Out for Delivery'), Order::getAllOrders('Table Ready'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4 px-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-display text-orange me-2"></i> Kitchen Display System (KDS)</h2>
            <p class="text-muted small mb-0">Live order queue — updates appear immediately on the customer's tracking screen</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="orders.php" class="btn btn-outline-custom btn-sm"><i class="bi bi-list-check me-1"></i> Full Order Queue</a>
            <button class="btn btn-outline-secondary btn-sm" onclick="window.location.reload()"><i class="bi bi-arrow-clockwise me-1"></i> Refresh</button>
            <a href="inventory.php" class="btn btn-gold btn-sm fw-bold"><i class="bi bi-boxes me-1"></i> Kitchen Stock</a>
        </div>
    </div>

    <div class="row g-4">
        <!-- 1. Placed / Accepted -->
        <div class="col-lg-4">
            <div class="card custom-card bg-light border-warning h-100">
                <div class="card-header bg-warning text-dark fw-bold fs-5 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-inbox-fill me-2"></i> 1. Placed / Accepted</span>
                    <span class="badge bg-dark text-warning rounded-pill"><?php echo count($placedOrders); ?></span>
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 75vh;">
                    <?php if (!empty($placedOrders)): ?>
                        <?php foreach ($placedOrders as $ord):
                            $items = Order::getOrderItems($ord['id']);
                            $normStatus = normalizeOrderStatus($ord['order_status']);
                        ?>
                            <div class="card mb-3 shadow-sm border-start border-4 border-warning">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-orange">
                                            <?php echo htmlspecialchars($ord['order_number']); ?>
                                            <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                                                <span class="badge bg-warning text-dark ms-1">PRE-BOOK</span>
                                            <?php endif; ?>
                                        </h6>
                                        <?php echo getOrderStatusBadge($normStatus); ?>
                                    </div>
                                    <?php if (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                                        <div class="small text-warning fw-semibold mb-2">
                                            <i class="bi bi-calendar2-check me-1"></i> <?php echo htmlspecialchars($ord['visit_date'] ?? ''); ?> @ <?php echo htmlspecialchars($ord['visit_time'] ?? ''); ?> &bull; <?php echo intval($ord['guest_count'] ?? 1); ?> Guests (<?php echo htmlspecialchars($ord['table_preference'] ?? ''); ?>)
                                        </div>
                                    <?php endif; ?>
                                    <p class="mb-2 small text-muted">
                                        <i class="bi bi-person me-1"></i> <?php echo htmlspecialchars($ord['customer_name']); ?> (<?php echo htmlspecialchars($ord['customer_phone']); ?>)
                                        &bull; <?php echo getPaymentStatusBadge($ord['payment_status']); ?>
                                    </p>

                                    <div class="bg-white p-2 rounded border mb-3">
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($items as $it): ?>
                                                <li class="fw-bold text-dark"><?php echo intval($it['quantity']); ?>x <?php echo htmlspecialchars($it['item_name']); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>

                                    <?php if (!empty($ord['notes'])): ?>
                                        <small class="text-danger d-block mb-2"><i class="bi bi-exclamation-circle me-1"></i> Note: <?php echo htmlspecialchars($ord['notes']); ?></small>
                                    <?php endif; ?>

                                    <form method="POST" action="index.php">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                        <input type="text" name="staff_note" class="form-control form-control-sm mb-2 staff-note-input" placeholder="Optional live update note for customer...">
                                        <?php if ($normStatus === 'Order Placed'): ?>
                                            <input type="hidden" name="new_status" value="Order Accepted">
                                            <button type="submit" class="btn btn-success w-100 fw-bold shadow-sm">
                                                <i class="bi bi-hand-thumbs-up-fill me-1"></i> Accept Order
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="new_status" value="Preparing Food">
                                            <button type="submit" class="btn btn-warning w-100 fw-bold shadow-sm">
                                                <i class="bi bi-fire me-1"></i> Start Preparing Food
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-muted py-4 small">No new orders waiting in queue.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. Preparing Food -->
        <div class="col-lg-4">
            <div class="card custom-card bg-light border-primary h-100">
                <div class="card-header bg-primary text-white fw-bold fs-5 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-fire me-2"></i> 2. Preparing Food</span>
                    <span class="badge bg-light text-primary rounded-pill"><?php echo count($preparingOrders); ?></span>
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 75vh;">
                    <?php if (!empty($preparingOrders)): ?>
                        <?php foreach ($preparingOrders as $ord):
                            $items = Order::getOrderItems($ord['id']);
                            $isPrebook = (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking');
                        ?>
                            <div class="card mb-3 shadow-sm border-start border-4 border-primary">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-primary">
                                            <?php echo htmlspecialchars($ord['order_number']); ?>
                                            <?php if ($isPrebook): ?><span class="badge bg-warning text-dark ms-1">PRE-BOOK</span><?php endif; ?>
                                        </h6>
                                        <span class="badge bg-primary">Cooking</span>
                                    </div>
                                    <?php if ($isPrebook): ?>
                                        <div class="small text-warning fw-semibold mb-2">
                                            <i class="bi bi-calendar2-check me-1"></i> <?php echo htmlspecialchars($ord['visit_date'] ?? ''); ?> @ <?php echo htmlspecialchars($ord['visit_time'] ?? ''); ?> &bull; <?php echo intval($ord['guest_count'] ?? 1); ?> Guests
                                        </div>
                                    <?php endif; ?>
                                    <div class="bg-white p-2 rounded border mb-3">
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($items as $it): ?>
                                                <li class="fw-bold text-dark"><?php echo intval($it['quantity']); ?>x <?php echo htmlspecialchars($it['item_name']); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>

                                    <form method="POST" action="index.php">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo $isPrebook ? 'Table Ready' : 'Out for Delivery'; ?>">
                                        <?php if ($isPrebook): ?>
                                            <input type="text" name="assigned_table" class="form-control form-control-sm mb-2 staff-note-input" placeholder="Assign Table # (e.g. Table #4)" value="<?php echo htmlspecialchars($ord['assigned_table'] ?? ''); ?>">
                                        <?php endif; ?>
                                        <input type="text" name="staff_note" class="form-control form-control-sm mb-2 staff-note-input" placeholder="<?php echo $isPrebook ? 'e.g. Table set & handi ready!' : 'e.g. Packed hot, rider leaving now...'; ?>">
                                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">
                                            <i class="bi <?php echo $isPrebook ? 'bi-cup-hot-fill' : 'bi-truck'; ?> me-1"></i>
                                            <?php echo $isPrebook ? 'Mark Table & Food Ready' : 'Dispatch Out for Delivery'; ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-muted py-4 small">No orders currently preparing.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 3. Out for Delivery / Table Ready -->
        <div class="col-lg-4">
            <div class="card custom-card bg-light border-success h-100">
                <div class="card-header bg-success text-white fw-bold fs-5 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-truck me-2"></i> 3. Delivery / Table Ready</span>
                    <span class="badge bg-light text-success rounded-pill"><?php echo count($deliveryOrders); ?></span>
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 75vh;">
                    <?php if (!empty($deliveryOrders)): ?>
                        <?php foreach ($deliveryOrders as $ord):
                            $isPrebook = (($ord['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking');
                        ?>
                            <div class="card mb-3 shadow-sm border-start border-4 border-success">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-success">
                                            <?php echo htmlspecialchars($ord['order_number']); ?>
                                            <?php if ($isPrebook): ?><span class="badge bg-warning text-dark ms-1">DINE-IN</span><?php endif; ?>
                                        </h6>
                                        <?php echo getPaymentStatusBadge($ord['payment_status']); ?>
                                    </div>
                                    <?php if ($isPrebook): ?>
                                        <p class="mb-1 small text-warning fw-semibold">
                                            <i class="bi bi-cup-hot-fill me-1"></i> Table: <?php echo htmlspecialchars($ord['assigned_table'] ?: 'Ready'); ?> &bull; <?php echo htmlspecialchars($ord['visit_date'] ?? ''); ?> @ <?php echo htmlspecialchars($ord['visit_time'] ?? ''); ?>
                                        </p>
                                    <?php else: ?>
                                        <p class="mb-2 small text-muted"><i class="bi bi-geo-alt me-1"></i> <?php echo htmlspecialchars($ord['delivery_address']); ?></p>
                                    <?php endif; ?>
                                    <p class="mb-3 small fw-semibold"><?php echo htmlspecialchars($ord['customer_name']); ?> &bull; <?php echo htmlspecialchars($ord['customer_phone']); ?></p>

                                    <form method="POST" action="index.php">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo $isPrebook ? 'Served' : 'Delivered'; ?>">
                                        <input type="hidden" name="payment_status" value="Paid">
                                        <input type="text" name="staff_note" class="form-control form-control-sm mb-2 staff-note-input" placeholder="<?php echo $isPrebook ? 'e.g. Guest seated & served hot!' : 'e.g. Handed over at doorstep'; ?>">
                                        <button type="submit" class="btn btn-success w-100 fw-bold shadow-sm">
                                            <i class="bi bi-check-circle-fill me-1"></i>
                                            <?php echo $isPrebook ? 'Mark Served &amp; Paid (Send Receipt)' : 'Mark Delivered &amp; Paid (Send Receipt)'; ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-muted py-4 small">No orders out for delivery.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh KDS every 15 seconds unless staff is typing a note
setInterval(() => {
    const activeEl = document.activeElement;
    if (activeEl && activeEl.classList.contains('staff-note-input')) return;
    window.location.reload();
}, 15000);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
