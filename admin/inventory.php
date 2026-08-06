<?php
// BiryaniTrack - Admin Ingredient Inventory Management
$pageTitle = 'Inventory Management - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Inventory.php';

requireAdmin();

// Handle Actions (Add, Update Stock, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item') {
        $name     = trim($_POST['item_name'] ?? '');
        $stock    = floatval($_POST['current_stock'] ?? 0);
        $minLevel = floatval($_POST['min_stock_level'] ?? 5);
        $unit     = trim($_POST['unit_of_measure'] ?? 'kg');
        $cost     = floatval($_POST['cost_per_unit'] ?? 0);

        if (!empty($name)) {
            Inventory::create($name, $stock, $minLevel, $unit, $cost);
            setFlash('success', "Ingredient '{$name}' added to inventory successfully.");
        }
    }

    if ($action === 'adjust_stock') {
        $id     = intval($_POST['inventory_id'] ?? 0);
        $change = floatval($_POST['quantity_change'] ?? 0);
        $type   = trim($_POST['adjust_type'] ?? 'Refill');
        $notes  = trim($_POST['notes'] ?? '');

        if ($id > 0 && $change > 0) {
            Inventory::adjustStock($id, $change, $type, null, $notes);
            setFlash('success', "Stock adjustment logged successfully.");
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['inventory_id'] ?? 0);
        if ($id > 0) {
            Inventory::delete($id);
            setFlash('warning', "Inventory item deleted.");
        }
    }

    header('Location: inventory.php');
    exit;
}

$lowFilter = isset($_GET['low']) && $_GET['low'] == '1';
$searchQuery = $_GET['search'] ?? '';

$inventory = Inventory::getAllItems($searchQuery, $lowFilter);
$transactions = Inventory::getTransactionHistory(null, 30);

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-boxes text-warning me-2"></i> Raw Ingredient Inventory</h2>
                    <p class="text-muted small mb-0">Track rice, chicken, mutton, ghee, & spice stock levels with automated recipe deduction</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <button class="btn btn-primary-custom btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">
                        <i class="bi bi-plus-lg me-1"></i> Add New Ingredient
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#historyModal">
                        <i class="bi bi-clock-history me-1"></i> Transaction History
                    </button>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="btn-group btn-group-sm">
                    <a href="inventory.php" class="btn <?php echo !$lowFilter ? 'btn-dark' : 'btn-outline-dark'; ?>">All Items</a>
                    <a href="inventory.php?low=1" class="btn <?php echo $lowFilter ? 'btn-danger' : 'btn-outline-danger'; ?>">Low Stock Alerts</a>
                </div>
                <div style="width: 280px;">
                    <input type="text" id="tableSearchInput" class="form-control form-control-sm" placeholder="Search inventory...">
                </div>
            </div>

            <!-- Inventory Table -->
            <div class="card custom-card shadow-sm mb-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 searchable-table">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Ingredient Name</th>
                                    <th>Current Stock</th>
                                    <th>Minimum Level</th>
                                    <th>Unit Cost</th>
                                    <th>Status</th>
                                    <th>Last Updated</th>
                                    <th class="pe-4 text-end">Actions</th>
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
                                        <td><?php echo formatCurrency($item['cost_per_unit']); ?> / <?php echo htmlspecialchars($item['unit_of_measure']); ?></td>
                                        <td>
                                            <?php if ($isLow): ?>
                                                <span class="badge bg-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Low Stock</span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Sufficient</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small class="text-muted"><?php echo formatDateTime($item['last_updated']); ?></small></td>
                                        <td class="pe-4 text-end">
                                            <button class="btn btn-sm btn-outline-success open-adjust-modal" 
                                                    data-id="<?php echo $item['id']; ?>" 
                                                    data-name="<?php echo htmlspecialchars($item['item_name']); ?>"
                                                    data-unit="<?php echo htmlspecialchars($item['unit_of_measure']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#adjustModal">
                                                <i class="bi bi-plus-minus me-1"></i> Restock
                                            </button>
                                            
                                            <form method="POST" action="inventory.php" class="d-inline" onsubmit="return confirm('Delete this ingredient?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="inventory_id" value="<?php echo $item['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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

<!-- Modal: Add New Ingredient -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="inventory.php" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="add_item">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-warning me-2"></i> Add New Ingredient</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Ingredient Name *</label>
                    <input type="text" name="item_name" class="form-control" placeholder="e.g. Saffron / Basmati Rice" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Initial Stock *</label>
                        <input type="number" step="0.01" name="current_stock" class="form-control" required value="10.00">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Min Alert Level *</label>
                        <input type="number" step="0.01" name="min_stock_level" class="form-control" required value="5.00">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Unit of Measure *</label>
                        <select name="unit_of_measure" class="form-select" required>
                            <option value="kg">Kilogram (kg)</option>
                            <option value="L">Liters (L)</option>
                            <option value="g">Grams (g)</option>
                            <option value="pcs">Pieces / Count (pcs)</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Cost per Unit (₹)</label>
                        <input type="number" step="0.01" name="cost_per_unit" class="form-control" value="100.00">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom fw-bold">Save Ingredient</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Restock / Adjust Stock -->
<div class="modal fade" id="adjustModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="inventory.php" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="adjust_stock">
            <input type="hidden" name="inventory_id" id="adjustInventoryId">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-minus text-warning me-2"></i> Stock Adjustment for <span id="adjustItemName"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Adjustment Type *</label>
                    <select name="adjust_type" class="form-select" required>
                        <option value="Refill">Refill / Restock (Add Stock)</option>
                        <option value="Wastage">Wastage / Spoilage (Deduct Stock)</option>
                        <option value="Adjustment">Manual Inventory Count</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Quantity Change (<span id="adjustUnitName"></span>) *</label>
                    <input type="number" step="0.01" name="quantity_change" class="form-control" placeholder="Enter amount" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Notes / Vendor Invoice Reference</label>
                    <input type="text" name="notes" class="form-control" placeholder="e.g. Supplier delivery invoice #992">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success fw-bold">Apply Stock Change</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Stock Transaction Audit History -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content custom-card border-0">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-clock-history text-warning me-2"></i> Stock Transaction Audit Log</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 overflow-auto" style="max-height: 60vh;">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Ingredient</th>
                            <th>Type</th>
                            <th>Qty</th>
                            <th>Stock Change</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="ps-3"><small><?php echo formatDateTime($t['created_at']); ?></small></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($t['item_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $t['transaction_type'] === 'Refill' ? 'success' : ($t['transaction_type'] === 'Wastage' ? 'danger' : 'primary'); ?>">
                                        <?php echo htmlspecialchars($t['transaction_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo floatval($t['quantity']) . ' ' . $t['unit_of_measure']; ?></td>
                                <td><small class="text-muted"><?php echo floatval($t['previous_stock']); ?> &rarr; <?php echo floatval($t['new_stock']); ?></small></td>
                                <td><small><?php echo htmlspecialchars($t['reference_order_no'] ?: $t['notes']); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.open-adjust-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('adjustInventoryId').value = this.dataset.id;
            document.getElementById('adjustItemName').innerText = this.dataset.name;
            document.getElementById('adjustUnitName').innerText = this.dataset.unit;
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
