<?php
// BiryaniTrack - Administrator Master Control Dashboard
$pageTitle = 'Admin Dashboard - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Inventory.php';
require_once __DIR__ . '/../models/Report.php';

requireAdmin();

$stats = Order::getDashboardStats();
$lowStockAlerts = Inventory::getLowStockAlerts();
$recentOrders = Order::getAllOrders('all', '', null, null);
$topBiryani = Report::getTopSellingBiryani(5);

// Fetch Chart data for 7-day trend
$chartData = Report::getSalesTrendChartData(7);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4 px-4">
    <div class="row">
        <!-- Sidebar Column -->
        <div class="col-md-3 col-lg-2 mb-4">
            <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Main Content Area -->
        <div class="col-md-9 col-lg-10">
            <!-- Header -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
                <div>
                    <h2 class="fw-bold mb-1"><i class="bi bi-speedometer2 text-warning me-2"></i> Restaurant Control Dashboard</h2>
                    <p class="text-muted small mb-0">Real-time telemetry for biryani orders, revenue, & ingredient inventory</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <a href="reports.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> Reports & Exports</a>
                    <a href="inventory.php" class="btn btn-primary-custom btn-sm shadow-sm"><i class="bi bi-plus-circle me-1"></i> Restock Inventory</a>
                </div>
            </div>

            <!-- KPI Cards Grid (8 Core Metrics) -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-warning">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Today's Orders</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo $stats['today_orders']; ?></h3>
                            </div>
                            <div class="kpi-icon bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-basket-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-info">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Pending Orders</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo $stats['pending_orders']; ?></h3>
                            </div>
                            <div class="kpi-icon bg-info bg-opacity-10 text-info">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-success">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Completed Orders</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo $stats['completed_orders']; ?></h3>
                            </div>
                            <div class="kpi-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-danger">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Cancelled Orders</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo $stats['cancelled_orders']; ?></h3>
                            </div>
                            <div class="kpi-icon bg-danger bg-opacity-10 text-danger">
                                <i class="bi bi-x-circle-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-success">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Today's Revenue</small>
                                <h3 class="fw-bold mb-0 mt-1 text-success"><?php echo formatCurrency($stats['today_revenue']); ?></h3>
                            </div>
                            <div class="kpi-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-currency-rupee"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-warning">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Monthly Revenue</small>
                                <h3 class="fw-bold mb-0 mt-1 text-warning"><?php echo formatCurrency($stats['monthly_revenue']); ?></h3>
                            </div>
                            <div class="kpi-icon bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-info">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Available Inventory</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo count(Inventory::getAllItems()); ?> Items</h3>
                            </div>
                            <div class="kpi-icon bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-boxes"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-danger">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Low Stock Alert</small>
                                <h3 class="fw-bold mb-0 mt-1 text-danger"><?php echo count($lowStockAlerts); ?> Items</h3>
                            </div>
                            <div class="kpi-icon bg-danger bg-opacity-10 text-danger">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts & Low Stock Alerts Row -->
            <div class="row g-4 mb-4">
                <!-- 7-Day Revenue & Orders Line Chart -->
                <div class="col-lg-8">
                    <div class="card custom-card shadow-sm h-100">
                        <div class="card-header bg-dark text-white p-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold"><i class="bi bi-graph-up text-warning me-2"></i> 7-Day Sales & Order Velocity Trend</span>
                            <a href="analytics.php" class="btn btn-sm btn-outline-light">Full Analytics</a>
                        </div>
                        <div class="card-body p-3" style="height: 300px;">
                            <canvas id="dashboardSalesChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Real-Time Alert Panel -->
                <div class="col-lg-4">
                    <div class="card custom-card shadow-sm h-100 border-danger">
                        <div class="card-header bg-danger text-white p-3 fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-bell-fill me-2"></i> Low Stock Threshold Alerts</span>
                            <span class="badge bg-white text-danger"><?php echo count($lowStockAlerts); ?></span>
                        </div>
                        <div class="card-body p-3 overflow-auto" style="max-height: 300px;">
                            <?php if (!empty($lowStockAlerts)): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($lowStockAlerts as $item): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <div>
                                                <h6 class="my-0 fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                                                <small class="text-muted">Min Threshold: <?php echo $item['min_stock_level'] . ' ' . $item['unit_of_measure']; ?></small>
                                            </div>
                                            <span class="badge bg-danger fs-6">
                                                <?php echo floatval($item['current_stock']) . ' ' . $item['unit_of_measure']; ?>
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="text-center py-4 text-success">
                                    <i class="bi bi-check-circle-fill fs-1 d-block mb-2"></i>
                                    <small class="fw-bold">All stock levels are above minimum threshold!</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders Table -->
            <div class="card custom-card shadow-sm">
                <div class="card-header bg-dark text-white p-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-cart-check text-warning me-2"></i> Recent Biryani Orders</span>
                    <a href="orders.php" class="btn btn-sm btn-warning text-dark fw-bold">View All Orders</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Order No</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Timestamp</th>
                                    <th class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($recentOrders, 0, 6) as $ord): ?>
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
                                                <i class="bi bi-eye"></i> Track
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    initSalesTrendChart(
        'dashboardSalesChart', 
        <?php echo json_encode($chartData['labels']); ?>, 
        <?php echo json_encode($chartData['revenue']); ?>, 
        <?php echo json_encode($chartData['orders']); ?>
    );
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
