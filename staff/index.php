<?php
// BiryaniTrack - Kitchen Display System (KDS) & Staff Order Queue
$pageTitle = 'Kitchen Display System - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireStaff();

// Handle Status Change Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderId   = intval($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['new_status'] ?? '');
    if ($orderId > 0 && !empty($newStatus)) {
        $pStatus = ($newStatus === 'Delivered') ? 'Paid' : null;
        Order::updateStatus($orderId, $newStatus, $pStatus);
        setFlash('success', "Order status updated to {$newStatus}. Inventory auto-deducted if applicable.");
        header('Location: index.php');
        exit;
    }
}

$pendingOrders = Order::getAllOrders('Received');
$preparingOrders = Order::getAllOrders('Preparing');
$readyOrders = Order::getAllOrders('Ready');

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4 px-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-display text-warning me-2"></i> Kitchen Display System (KDS)</h2>
            <p class="text-muted small mb-0">Live order queue for kitchen chefs & packaging staff</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <button class="btn btn-outline-secondary" onclick="window.location.reload()"><i class="bi bi-arrow-clockwise me-1"></i> Refresh Queue</button>
            <a href="inventory.php" class="btn btn-warning text-dark fw-bold"><i class="bi bi-boxes me-1"></i> View Kitchen Stock</a>
        </div>
    </div>

    <!-- KDS Kanban Columns -->
    <div class="row g-4">
        <!-- 1. Received / Pending Column -->
        <div class="col-lg-4">
            <div class="card custom-card bg-light border-warning h-100">
                <div class="card-header bg-warning text-dark fw-bold fs-5 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-inbox-fill me-2"></i> 1. New Orders Received</span>
                    <span class="badge bg-dark text-warning rounded-pill"><?php echo count($pendingOrders); ?></span>
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 75vh;">
                    <?php if (!empty($pendingOrders)): ?>
                        <?php foreach ($pendingOrders as $ord): 
                            $items = Order::getOrderItems($ord['id']);
                        ?>
                            <div class="card mb-3 shadow-sm border-start border-4 border-warning">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-primary"><?php echo htmlspecialchars($ord['order_number']); ?></h6>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($ord['created_at'])); ?></small>
                                    </div>
                                    <p class="mb-2 small text-muted"><i class="bi bi-person me-1"></i> <?php echo htmlspecialchars($ord['customer_name']); ?> (<?php echo htmlspecialchars($ord['customer_phone']); ?>)</p>
                                    
                                    <div class="bg-white p-2 rounded border mb-3">
                                        <strong class="small d-block mb-1 text-dark">Items to Prepare:</strong>
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($items as $it): ?>
                                                <li class="d-flex justify-content-between">
                                                    <span class="fw-bold text-dark"><?php echo intval($it['quantity']); ?>x <?php echo htmlspecialchars($it['item_name']); ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>

                                    <?php if (!empty($ord['notes'])): ?>
                                        <small class="text-danger d-block mb-2"><i class="bi bi-exclamation-circle me-1"></i> Note: <?php echo htmlspecialchars($ord['notes']); ?></small>
                                    <?php endif; ?>

                                    <form method="POST" action="index.php">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                        <input type="hidden" name="new_status" value="Preparing">
                                        <button type="submit" class="btn btn-warning w-100 fw-bold shadow-sm">
                                            <i class="bi bi-fire me-1"></i> Start Cooking (Deduct Stock)
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-muted py-4 small">No new pending orders in queue.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. Kitchen Preparing Column -->
        <div class="col-lg-4">
            <div class="card custom-card bg-light border-primary h-100">
                <div class="card-header bg-primary text-white fw-bold fs-5 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-fire me-2"></i> 2. Kitchen Cooking</span>
                    <span class="badge bg-light text-primary rounded-pill"><?php echo count($preparingOrders); ?></span>
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 75vh;">
                    <?php if (!empty($preparingOrders)): ?>
                        <?php foreach ($preparingOrders as $ord): 
                            $items = Order::getOrderItems($ord['id']);
                        ?>
                            <div class="card mb-3 shadow-sm border-start border-4 border-primary">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-primary"><?php echo htmlspecialchars($ord['order_number']); ?></h6>
                                        <span class="badge bg-primary">Cooking in Progress</span>
                                    </div>
                                    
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
                                        <input type="hidden" name="new_status" value="Ready">
                                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">
                                            <i class="bi bi-bag-check me-1"></i> Mark Order Ready
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-muted py-4 small">No orders currently cooking.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 3. Ready for Delivery Column -->
        <div class="col-lg-4">
            <div class="card custom-card bg-light border-success h-100">
                <div class="card-header bg-success text-white fw-bold fs-5 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bag-check-fill me-2"></i> 3. Order Ready & Packed</span>
                    <span class="badge bg-light text-success rounded-pill"><?php echo count($readyOrders); ?></span>
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 75vh;">
                    <?php if (!empty($readyOrders)): ?>
                        <?php foreach ($readyOrders as $ord): 
                            $items = Order::getOrderItems($ord['id']);
                        ?>
                            <div class="card mb-3 shadow-sm border-start border-4 border-success">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-success"><?php echo htmlspecialchars($ord['order_number']); ?></h6>
                                        <span class="badge bg-success">Ready</span>
                                    </div>
                                    <p class="mb-2 small text-muted"><i class="bi bi-geo-alt me-1"></i> <?php echo htmlspecialchars($ord['delivery_address']); ?></p>

                                    <form method="POST" action="index.php">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                        <input type="hidden" name="new_status" value="Out for Delivery">
                                        <button type="submit" class="btn btn-success w-100 fw-bold shadow-sm">
                                            <i class="bi bi-truck me-1"></i> Handover to Driver
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-muted py-4 small">No orders packed waiting dispatch.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
