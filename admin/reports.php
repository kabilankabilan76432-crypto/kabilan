<?php
// BiryaniTrack - Sales & Inventory Reports Generator
$pageTitle = 'Sales & Inventory Reports - BiryaniTrack Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Report.php';

requireAdmin();

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to'] ?? date('Y-m-d');

$salesReport = Report::getSalesReport($dateFrom, $dateTo);
$topSelling  = Report::getTopSellingBiryani(10);
$inventoryUsage = Report::getInventoryUsageReport();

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-file-earmark-bar-graph text-warning me-2"></i> Sales & Inventory Usage Reports</h2>
                    <p class="text-muted small mb-0">Generate comprehensive daily/monthly sales metrics and ingredient consumption reports</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <a href="../reports/export_excel.php?date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>" class="btn btn-success btn-sm fw-bold">
                        <i class="bi bi-file-earmark-excel me-1"></i> Export to Excel (CSV)
                    </a>
                    <button class="btn btn-outline-dark btn-sm fw-bold" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i> Print PDF Report
                    </button>
                </div>
            </div>

            <!-- Date Range Selector Form -->
            <form method="GET" action="reports.php" class="card custom-card p-3 mb-4 shadow-sm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Report Start Date</label>
                        <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Report End Date</label>
                        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary-custom w-100 fw-bold"><i class="bi bi-bar-chart me-1"></i> Generate Report</button>
                    </div>
                </div>
            </form>

            <!-- Sales Summary Table -->
            <div class="card custom-card shadow-sm mb-5 printable-invoice">
                <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                    <i class="bi bi-calendar-range me-2 text-warning"></i> Daily Sales Breakdown (<?php echo $dateFrom; ?> to <?php echo $dateTo; ?>)
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Sales Date</th>
                                    <th>Total Orders</th>
                                    <th>Delivered</th>
                                    <th>Cancelled</th>
                                    <th>Total Revenue</th>
                                    <th>Avg Order Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $grandTotalRevenue = 0;
                                $grandTotalOrders = 0;
                                foreach ($salesReport as $row): 
                                    $grandTotalRevenue += floatval($row['total_revenue']);
                                    $grandTotalOrders  += intval($row['total_orders']);
                                ?>
                                    <tr>
                                        <td class="ps-4 fw-bold"><?php echo date('d M Y', strtotime($row['sales_date'])); ?></td>
                                        <td class="fw-bold"><?php echo $row['total_orders']; ?></td>
                                        <td><span class="badge bg-success"><?php echo $row['completed_orders']; ?></span></td>
                                        <td><span class="badge bg-danger"><?php echo $row['cancelled_orders']; ?></span></td>
                                        <td class="fw-bold text-success fs-6"><?php echo formatCurrency($row['total_revenue']); ?></td>
                                        <td><?php echo formatCurrency($row['avg_order_value']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-dark fw-bold">
                                <tr>
                                    <td class="ps-4">Grand Total Summary</td>
                                    <td><?php echo $grandTotalOrders; ?> Orders</td>
                                    <td colspan="2"></td>
                                    <td class="text-warning fs-5" colspan="2"><?php echo formatCurrency($grandTotalRevenue); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Top Selling Biryanis & Inventory Usage Row -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="card custom-card shadow-sm h-100">
                        <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                            <i class="bi bi-trophy text-warning me-2"></i> Top Selling Biryani Items
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Item Name</th>
                                            <th>Category</th>
                                            <th>Qty Sold</th>
                                            <th>Total Sales</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($topSelling as $top): ?>
                                            <tr>
                                                <td class="ps-3 fw-bold"><?php echo htmlspecialchars($top['item_name']); ?></td>
                                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($top['category']); ?></span></td>
                                                <td class="fw-bold text-primary"><?php echo $top['total_qty_sold']; ?> Servings</td>
                                                <td class="fw-bold text-warning"><?php echo formatCurrency($top['total_revenue']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card custom-card shadow-sm h-100">
                        <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                            <i class="bi bi-box-seam text-warning me-2"></i> Ingredient Consumption & Usage
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Ingredient</th>
                                            <th>Current Stock</th>
                                            <th>Total Deducted</th>
                                            <th>Wastage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($inventoryUsage as $iu): ?>
                                            <tr>
                                                <td class="ps-3 fw-bold"><?php echo htmlspecialchars($iu['item_name']); ?></td>
                                                <td><span class="badge bg-success"><?php echo floatval($iu['current_stock']) . ' ' . $iu['unit_of_measure']; ?></span></td>
                                                <td class="fw-bold text-danger"><?php echo floatval($iu['total_deducted']) . ' ' . $iu['unit_of_measure']; ?></td>
                                                <td class="text-muted"><?php echo floatval($iu['total_wasted']) . ' ' . $iu['unit_of_measure']; ?></td>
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
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
