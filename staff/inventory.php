<?php
// BiryaniTrack - Staff Kitchen Stock View
$pageTitle = 'Kitchen Stock - BiryaniTrack Staff';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Inventory.php';

requireStaff();

$inventory = Inventory::getAllItems();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4 px-4">
    <div class="row">
        <div class="col-md-3 col-lg-2 mb-4">
            <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="mb-4">
                <h3 class="fw-bold mb-1"><i class="bi bi-boxes text-warning me-2"></i> Kitchen Available Stock</h3>
                <p class="text-muted small mb-0">Live stock levels of raw ingredients for Biryani preparation</p>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Ingredient Name</th>
                                    <th>Current Stock Available</th>
                                    <th>Minimum Alert Level</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory as $item): 
                                    $isLow = floatval($item['current_stock']) <= floatval($item['min_stock_level']);
                                ?>
                                    <tr>
                                        <td class="ps-4 fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></td>
                                        <td class="fs-5 fw-bold <?php echo $isLow ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo floatval($item['current_stock']) . ' ' . htmlspecialchars($item['unit_of_measure']); ?>
                                        </td>
                                        <td class="text-muted">
                                            <?php echo floatval($item['min_stock_level']) . ' ' . htmlspecialchars($item['unit_of_measure']); ?>
                                        </td>
                                        <td>
                                            <?php if ($isLow): ?>
                                                <span class="badge bg-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Low Stock Alert</span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Sufficient</span>
                                            <?php endif; ?>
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
