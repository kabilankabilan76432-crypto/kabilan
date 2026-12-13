<?php
// Royal Biryani Palace (BiryaniTrack) - Administrator Master Control Dashboard
$pageTitle = 'Admin Dashboard - Royal Biryani Palace';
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
$chartData = Report::getSalesTrendChartData(7);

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-speedometer2 text-orange me-2"></i> Restaurant Control Dashboard</h2>
                    <p class="text-muted small mb-0">Live telemetry for total sales, revenue, customer orders, offers, and kitchen inventory</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
                    <a href="menu.php" class="btn btn-outline-custom btn-sm"><i class="bi bi-plus-circle me-1"></i> Manage Menu</a>
                    <a href="offers.php" class="btn btn-gold btn-sm"><i class="bi bi-tags me-1"></i> Manage Offers</a>
                    <a href="reports.php" class="btn btn-primary-custom btn-sm shadow-sm"><i class="bi bi-file-earmark-bar-graph me-1"></i> Sales Reports</a>
                </div>
            </div>

            <!-- KPI Cards Grid -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-success">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Total Lifetime Revenue</small>
                                <h3 class="fw-bold mb-0 mt-1 text-success"><?php echo formatCurrency($stats['total_revenue']); ?></h3>
                            </div>
                            <div class="kpi-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-warning">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Monthly Revenue</small>
                                <h3 class="fw-bold mb-0 mt-1 text-orange"><?php echo formatCurrency($stats['monthly_revenue']); ?></h3>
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
                                <small class="text-muted fw-bold d-block text-uppercase">Today's Revenue</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo formatCurrency($stats['today_revenue']); ?></h3>
                            </div>
                            <div class="kpi-icon bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-currency-rupee"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-warning">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Total Sales Orders</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo intval($stats['total_orders']); ?></h3>
                            </div>
                            <div class="kpi-icon bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-bag-check-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card custom-card kpi-card kpi-info">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted fw-bold d-block text-uppercase">Active / Pending</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo intval($stats['pending_orders']); ?></h3>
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
                                <small class="text-muted fw-bold d-block text-uppercase">Delivered Orders</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo intval($stats['completed_orders']); ?></h3>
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
                                <small class="text-muted fw-bold d-block text-uppercase">Rejected / Cancelled</small>
                                <h3 class="fw-bold mb-0 mt-1"><?php echo intval($stats['cancelled_orders']); ?></h3>
                            </div>
                            <div class="kpi-icon bg-danger bg-opacity-10 text-danger">
                                <i class="bi bi-x-circle-fill"></i>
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
                <div class="col-lg-8">
                    <div class="card custom-card shadow-sm h-100">
                        <div class="card-header bg-brand-black text-white p-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold"><i class="bi bi-graph-up text-gold me-2"></i> 7-Day Sales &amp; Order Velocity</span>
                            <a href="analytics.php" class="btn btn-sm btn-outline-warning">Full Analytics</a>
                        </div>
                        <div class="card-body p-3" style="height: 300px;">
                            <canvas id="dashboardSalesChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card custom-card shadow-sm h-100 border-danger">
                        <div class="card-header bg-danger text-white p-3 fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-bell-fill me-2"></i> Low Stock Alerts</span>
                            <span class="badge bg-white text-danger"><?php echo count($lowStockAlerts); ?></span>
                        </div>
                        <div class="card-body p-3 overflow-auto" style="max-height: 300px;">
                            <?php if (!empty($lowStockAlerts)): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($lowStockAlerts as $item): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <div>
                                                <h6 class="my-0 fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                                                <small class="text-muted">Min: <?php echo $item['min_stock_level'] . ' ' . $item['unit_of_measure']; ?></small>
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
                                    <small class="fw-bold">All ingredient stock levels are healthy!</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders Table -->
            <div class="card custom-card shadow-sm">
                <div class="card-header bg-brown-dark text-white p-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-cart-check text-gold me-2"></i> Recent Customer Orders</span>
                    <a href="orders.php" class="btn btn-sm btn-gold fw-bold">Manage All Orders</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Order Status</th>
                                    <th>Payment</th>
                                    <th>Date</th>
                                    <th class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($recentOrders, 0, 8) as $ord): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-orange"><?php echo htmlspecialchars($ord['order_number']); ?></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($ord['customer_phone']); ?></small>
                                        </td>
                                        <td class="fw-bold"><?php echo formatCurrency($ord['total_amount']); ?></td>
                                        <td><?php echo getOrderStatusBadge($ord['order_status']); ?></td>
                                        <td>
                                            <?php echo getPaymentStatusBadge($ord['payment_status']); ?>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($ord['payment_method']); ?></small>
                                        </td>
                                        <td><small><?php echo formatDateTime($ord['created_at']); ?></small></td>
                                        <td class="pe-4 text-end">
                                            <a href="orders.php?search=<?php echo urlencode($ord['order_number']); ?>" class="btn btn-sm btn-outline-custom">Manage</a>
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
