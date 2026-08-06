<?php
// BiryaniTrack - Visual Analytics & SDG 12 Food Waste Reduction Dashboard
$pageTitle = 'Visual Analytics - BiryaniTrack Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Report.php';

requireAdmin();

$salesTrend = Report::getSalesTrendChartData(14);
$topBiryani = Report::getTopSellingBiryani(6);
$inventoryUsage = Report::getInventoryUsageReport();
$sdgMetrics = Report::getSDGWasteReductionMetrics();

// Formulate Top Biryani labels and data for Doughnut chart
$topLabels = array_column($topBiryani, 'item_name');
$topData   = array_column($topBiryani, 'total_qty_sold');

// Formulate Inventory usage labels and data for Bar chart
$invLabels = array_column($inventoryUsage, 'item_name');
$invStock  = array_column($inventoryUsage, 'current_stock');
$invMin    = array_column($inventoryUsage, 'min_stock_level');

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-graph-up-arrow text-warning me-2"></i> Visual Analytics & SDG 12 Dashboard</h2>
                    <p class="text-muted small mb-0">Interactive Chart.js visualizations for revenue growth, biryani popularity, & responsible food production</p>
                </div>
            </div>

            <!-- SDG 12 Impact Metrics Banner -->
            <div class="card custom-card bg-dark text-white p-4 mb-4 shadow-lg position-relative overflow-hidden">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <span class="badge bg-warning text-dark mb-2 px-3 py-2 fw-bold"><i class="bi bi-globe me-1"></i> Sustainability Impact</span>
                        <h4 class="fw-bold mb-2"><?php echo htmlspecialchars($sdgMetrics['sdg_goal']); ?></h4>
                        <p class="text-white-50 small mb-0">
                            By automating recipe portion control (e.g. 0.25kg Basmati Rice & 0.30kg Chicken per biryani portion), BiryaniTrack prevents over-purchasing and minimizes food waste across the kitchen supply chain.
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <div class="d-inline-block text-center p-3 bg-white bg-opacity-10 rounded border border-secondary">
                            <h2 class="fw-bold text-warning mb-0"><?php echo $sdgMetrics['resource_efficiency_score']; ?>%</h2>
                            <small class="text-white-50">Kitchen Resource Efficiency</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Analytics Charts Grid -->
            <div class="row g-4 mb-4">
                <!-- 14-Day Sales & Order Velocity Trend Line Chart -->
                <div class="col-lg-8">
                    <div class="card custom-card shadow-sm h-100">
                        <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                            <i class="bi bi-graph-up text-warning me-2"></i> 14-Day Sales Revenue & Order Velocity
                        </div>
                        <div class="card-body p-3" style="height: 320px;">
                            <canvas id="analyticsSalesChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Most Ordered Biryani Doughnut Chart -->
                <div class="col-lg-4">
                    <div class="card custom-card shadow-sm h-100">
                        <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                            <i class="bi bi-pie-chart-fill text-warning me-2"></i> Top Selling Biryani Share
                        </div>
                        <div class="card-body p-3" style="height: 320px;">
                            <canvas id="analyticsTopBiryaniChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inventory Consumption Bar Chart -->
            <div class="card custom-card shadow-sm mb-4">
                <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                    <i class="bi bi-bar-chart-line-fill text-warning me-2"></i> Ingredient Stock Levels vs. Minimum Alert Thresholds
                </div>
                <div class="card-body p-3" style="height: 320px;">
                    <canvas id="analyticsInventoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Line Chart
    initSalesTrendChart(
        'analyticsSalesChart',
        <?php echo json_encode($salesTrend['labels']); ?>,
        <?php echo json_encode($salesTrend['revenue']); ?>,
        <?php echo json_encode($salesTrend['orders']); ?>
    );

    // Initialize Doughnut Chart
    initTopBiryaniChart(
        'analyticsTopBiryaniChart',
        <?php echo json_encode($topLabels); ?>,
        <?php echo json_encode($topData); ?>
    );

    // Initialize Bar Chart
    initInventoryUsageChart(
        'analyticsInventoryChart',
        <?php echo json_encode($invLabels); ?>,
        <?php echo json_encode($invStock); ?>,
        <?php echo json_encode($invMin); ?>
    );
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
