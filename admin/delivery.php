<?php
// BiryaniTrack - Delivery Logs & Logistics Management
$pageTitle = 'Delivery Tracking - BiryaniTrack Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireAdmin();

// Handle Delivery Driver Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_driver') {
    $orderId = intval($_POST['order_id'] ?? 0);
    $driver  = trim($_POST['driver_name'] ?? '');
    $status  = trim($_POST['delivery_status'] ?? 'Out for Delivery');

    if ($orderId > 0 && !empty($driver)) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE delivery_logs SET driver_name = :driver, delivery_status = :status WHERE order_id = :oid");
        $stmt->execute([':driver' => $driver, ':status' => $status, ':oid' => $orderId]);
        
        Order::updateStatus($orderId, $status);
        setFlash('success', "Delivery assigned to rider '{$driver}'.");
        header('Location: delivery.php');
        exit;
    }
}

$db = getDB();
$stmt = $db->query("
    SELECT d.*, o.order_number, o.customer_name, o.customer_phone, o.delivery_address, o.total_amount, o.order_status
    FROM delivery_logs d
    JOIN orders o ON d.order_id = o.id
    ORDER BY o.created_at DESC
");
$deliveryLogs = $stmt->fetchAll();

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-truck text-warning me-2"></i> Delivery Logistics Logs</h2>
                    <p class="text-muted small mb-0">Track driver dispatch, estimated delivery times, and rider assignments</p>
                </div>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Order No</th>
                                    <th>Customer & Address</th>
                                    <th>Assigned Rider</th>
                                    <th>Delivery Status</th>
                                    <th>Last Updated</th>
                                    <th class="pe-4 text-end">Driver Assignment</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($deliveryLogs as $log): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary"><?php echo htmlspecialchars($log['order_number']); ?></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($log['customer_name']); ?> (<?php echo htmlspecialchars($log['customer_phone']); ?>)</div>
                                            <small class="text-muted"><?php echo htmlspecialchars($log['delivery_address']); ?></small>
                                        </td>
                                        <td class="fw-bold text-dark">
                                            <i class="bi bi-person-badge text-warning me-1"></i> <?php echo htmlspecialchars($log['driver_name']); ?>
                                        </td>
                                        <td><?php echo getOrderStatusBadge($log['delivery_status']); ?></td>
                                        <td><small class="text-muted"><?php echo formatDateTime($log['updated_at']); ?></small></td>
                                        <td class="pe-4 text-end">
                                            <form method="POST" action="delivery.php" class="d-inline-flex gap-1">
                                                <input type="hidden" name="action" value="assign_driver">
                                                <input type="hidden" name="order_id" value="<?php echo $log['order_id']; ?>">
                                                <input type="text" name="driver_name" class="form-control form-control-sm" placeholder="Rider Name" value="<?php echo htmlspecialchars($log['driver_name'] !== 'Pending Assignment' ? $log['driver_name'] : ''); ?>" required style="width: 140px;">
                                                <select name="delivery_status" class="form-select form-select-sm" style="width: 130px;">
                                                    <option value="Out for Delivery">Out for Delivery</option>
                                                    <option value="Delivered">Delivered</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary-custom"><i class="bi bi-send"></i></button>
                                            </form>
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
