<?php
// BiryaniTrack - Kitchen Staff Order Queue List
$pageTitle = 'Order Queue - BiryaniTrack Staff';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireStaff();

$orders = Order::getAllOrders('all');

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4 px-4">
    <div class="row">
        <div class="col-md-3 col-lg-2 mb-4">
            <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1"><i class="bi bi-list-check text-warning me-2"></i> All Orders Queue</h3>
                    <p class="text-muted small mb-0">Kitchen staff order processing history</p>
                </div>
                <div>
                    <input type="text" id="tableSearchInput" class="form-control" placeholder="Search orders...">
                </div>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 searchable-table">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Order No</th>
                                    <th>Customer</th>
                                    <th>Total Amount</th>
                                    <th>Order Status</th>
                                    <th>Payment Status</th>
                                    <th>Date</th>
                                    <th class="pe-4 text-end">Action</th>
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
                                            <a href="../customer/track.php?order=<?php echo urlencode($ord['order_number']); ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                                                <i class="bi bi-eye"></i> Details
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
