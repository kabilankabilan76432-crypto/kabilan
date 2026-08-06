<?php
// BiryaniTrack - Real-Time Order Tracking Page
$pageTitle = 'Track Order - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

$searchOrderNo = $_GET['order'] ?? '';
$order = null;
if (!empty($searchOrderNo)) {
    $order = Order::findByOrderNumber(trim($searchOrderNo));
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="text-center mb-4">
        <h2 class="fw-bold"><i class="bi bi-geo-alt text-warning me-2"></i> Real-Time Biryani Order Tracking</h2>
        <p class="text-muted small">Monitor your order status live from kitchen preparation to doorstep delivery</p>
    </div>

    <!-- Search Box -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-6 col-lg-5">
            <form method="GET" action="track.php" class="card p-2 custom-card shadow">
                <div class="input-group">
                    <input type="text" name="order" class="form-control form-control-lg border-0" placeholder="Enter Order No (e.g. BT-20260805-001)" required value="<?php echo htmlspecialchars($searchOrderNo); ?>">
                    <button class="btn btn-primary-custom px-4" type="submit"><i class="bi bi-search me-1"></i> Track</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($order): 
        $status = $order['order_status'];
        $steps = ['Received', 'Preparing', 'Ready', 'Out for Delivery', 'Delivered'];
        $currentIdx = array_search($status, $steps);
        if ($currentIdx === false && $status === 'Cancelled') {
            $currentIdx = -1;
        }
    ?>
        <div class="card custom-card shadow-lg mb-5">
            <div class="card-header bg-dark text-white p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div>
                    <span class="text-muted small d-block">Order Reference Number</span>
                    <h4 class="fw-bold text-warning mb-0"><?php echo htmlspecialchars($order['order_number']); ?></h4>
                </div>
                <div class="mt-2 mt-md-0 text-md-end">
                    <span class="badge bg-secondary p-2 mb-1 d-block"><?php echo formatDateTime($order['created_at']); ?></span>
                    <?php echo getOrderStatusBadge($status); ?>
                </div>
            </div>

            <div class="card-body p-4 p-md-5">
                <?php if ($status === 'Cancelled'): ?>
                    <div class="alert alert-danger text-center p-4 shadow-sm">
                        <i class="bi bi-x-circle-fill fs-1 d-block mb-2"></i>
                        <h4 class="fw-bold">Order Cancelled</h4>
                        <p class="mb-0">This order was cancelled. If you have questions, please contact our support team.</p>
                    </div>
                <?php else: ?>
                    <!-- Step Progress Timeline -->
                    <div class="timeline-steps">
                        <div class="step-item <?php echo $currentIdx >= 0 ? 'completed active' : ''; ?>">
                            <div class="step-icon"><i class="bi bi-inbox-fill"></i></div>
                            <h6 class="fw-bold mb-1">Received</h6>
                            <small class="text-muted">Order Confirmed</small>
                        </div>
                        <div class="step-item <?php echo $currentIdx >= 1 ? ($currentIdx === 1 ? 'active' : 'completed') : ''; ?>">
                            <div class="step-icon"><i class="bi bi-fire"></i></div>
                            <h6 class="fw-bold mb-1">Preparing</h6>
                            <small class="text-muted">Kitchen Cooking</small>
                        </div>
                        <div class="step-item <?php echo $currentIdx >= 2 ? ($currentIdx === 2 ? 'active' : 'completed') : ''; ?>">
                            <div class="step-icon"><i class="bi bi-bag-check-fill"></i></div>
                            <h6 class="fw-bold mb-1">Ready</h6>
                            <small class="text-muted">Packed & Hot</small>
                        </div>
                        <div class="step-item <?php echo $currentIdx >= 3 ? ($currentIdx === 3 ? 'active' : 'completed') : ''; ?>">
                            <div class="step-icon"><i class="bi bi-truck"></i></div>
                            <h6 class="fw-bold mb-1">On the Way</h6>
                            <small class="text-muted">Out for Delivery</small>
                        </div>
                        <div class="step-item <?php echo $currentIdx >= 4 ? 'completed active' : ''; ?>">
                            <div class="step-icon"><i class="bi bi-house-door-fill"></i></div>
                            <h6 class="fw-bold mb-1">Delivered</h6>
                            <small class="text-muted">Enjoy your Biryani!</small>
                        </div>
                    </div>
                <?php endif; ?>

                <hr class="my-4">

                <!-- Order Breakdown -->
                <div class="row g-4">
                    <div class="col-md-7">
                        <h5 class="fw-bold mb-3"><i class="bi bi-basket me-2 text-warning"></i> Ordered Biryani Items</h5>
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
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td><?php echo formatCurrency($item['unit_price']); ?></td>
                                            <td class="text-end fw-bold text-warning"><?php echo formatCurrency($item['subtotal']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="p-4 bg-light rounded border">
                            <h5 class="fw-bold mb-3"><i class="bi bi-person me-2 text-primary"></i> Delivery Info</h5>
                            <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                            <p class="mb-3"><strong>Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                            
                            <hr>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Subtotal:</span>
                                <span><?php echo formatCurrency($order['subtotal']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Tax (5% GST):</span>
                                <span><?php echo formatCurrency($order['tax_amount']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between fs-5 fw-bold text-dark pt-2 border-top">
                                <span>Grand Total:</span>
                                <span class="text-warning"><?php echo formatCurrency($order['total_amount']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif (!empty($searchOrderNo)): ?>
        <div class="alert alert-warning text-center py-4">
            <i class="bi bi-exclamation-triangle fs-1 d-block mb-2"></i>
            <h5>No Order Found with Number "<?php echo htmlspecialchars($searchOrderNo); ?>"</h5>
            <p class="mb-0">Please check your order reference number and try again.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
