<?php
// BiryaniTrack - Admin Order Management & Invoice Trigger
$pageTitle = 'Orders Management - BiryaniTrack Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireAdmin();

// Handle Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order_status') {
    $orderId   = intval($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['new_status'] ?? '');
    $pStatus   = trim($_POST['payment_status'] ?? '');

    if ($orderId > 0 && !empty($newStatus)) {
        Order::updateStatus($orderId, $newStatus, $pStatus);
        setFlash('success', "Order status updated to {$newStatus}.");
        header('Location: orders.php');
        exit;
    }
}

$statusFilter = $_GET['status'] ?? 'all';
$searchQuery  = $_GET['search'] ?? '';
$dateFrom     = $_GET['date_from'] ?? null;
$dateTo       = $_GET['date_to'] ?? null;

$orders = Order::getAllOrders($statusFilter, $searchQuery, $dateFrom, $dateTo);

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-cart-check text-warning me-2"></i> All Customer Orders</h2>
                    <p class="text-muted small mb-0">Track order lifecycle stages, payment status, & print customer invoices</p>
                </div>
            </div>

            <!-- Filters Bar -->
            <form method="GET" action="orders.php" class="card custom-card p-3 mb-4 shadow-sm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Order Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                            <option value="Received" <?php echo $statusFilter === 'Received' ? 'selected' : ''; ?>>Received</option>
                            <option value="Preparing" <?php echo $statusFilter === 'Preparing' ? 'selected' : ''; ?>>Kitchen Preparing</option>
                            <option value="Ready" <?php echo $statusFilter === 'Ready' ? 'selected' : ''; ?>>Ready</option>
                            <option value="Out for Delivery" <?php echo $statusFilter === 'Out for Delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                            <option value="Delivered" <?php echo $statusFilter === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="Cancelled" <?php echo $statusFilter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Search Keyword</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Order No / Name / Phone" value="<?php echo htmlspecialchars($searchQuery); ?>">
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
                        <button type="submit" class="btn btn-primary-custom btn-sm w-100"><i class="bi bi-filter me-1"></i> Apply Filter</button>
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
                                    <th class="ps-4">Order No</th>
                                    <th>Customer Info</th>
                                    <th>Total Amount</th>
                                    <th>Order Status</th>
                                    <th>Payment</th>
                                    <th>Date</th>
                                    <th class="pe-4 text-end">Manage Status & Invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $ord): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary"><?php echo htmlspecialchars($ord['order_number']); ?></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($ord['customer_phone']); ?></small>
                                        </td>
                                        <td class="fw-bold text-warning"><?php echo formatCurrency($ord['total_amount']); ?></td>
                                        <td><?php echo getOrderStatusBadge($ord['order_status']); ?></td>
                                        <td><?php echo getPaymentStatusBadge($ord['payment_status']); ?></td>
                                        <td><small><?php echo formatDateTime($ord['created_at']); ?></small></td>
                                        <td class="pe-4 text-end">
                                            <!-- Quick Status Update Form -->
                                            <form method="POST" action="orders.php" class="d-inline-flex gap-1 align-items-center">
                                                <input type="hidden" name="action" value="update_order_status">
                                                <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                
                                                <select name="new_status" class="form-select form-select-sm" style="width: 140px;">
                                                    <?php foreach (['Received', 'Preparing', 'Ready', 'Out for Delivery', 'Delivered', 'Cancelled'] as $st): ?>
                                                        <option value="<?php echo $st; ?>" <?php echo $ord['order_status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                                    <?php endforeach; ?>
                                                </select>

                                                <select name="payment_status" class="form-select form-select-sm" style="width: 100px;">
                                                    <option value="Pending" <?php echo $ord['payment_status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="Paid" <?php echo $ord['payment_status'] === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                                </select>

                                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Save Status"><i class="bi bi-check-lg"></i></button>
                                            </form>

                                            <!-- Invoice Print Link -->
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
