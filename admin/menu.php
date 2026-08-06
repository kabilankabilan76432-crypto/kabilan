<?php
// BiryaniTrack - Admin Menu Items & Recipe Ingredient Mapper
$pageTitle = 'Menu Management - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Menu.php';
require_once __DIR__ . '/../models/Inventory.php';

requireAdmin();

// Process Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_menu_item') {
        $name        = trim($_POST['name'] ?? '');
        $category    = trim($_POST['category'] ?? 'Biryani');
        $price       = floatval($_POST['price'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $imageUrl    = trim($_POST['image_url'] ?? '');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        // Process Recipe Ingredient Array
        $recipes = [];
        if (!empty($_POST['recipe_inventory_id'])) {
            foreach ($_POST['recipe_inventory_id'] as $idx => $invId) {
                $qty = floatval($_POST['recipe_qty'][$idx] ?? 0);
                if ($invId && $qty > 0) {
                    $recipes[] = ['inventory_id' => $invId, 'quantity_required' => $qty];
                }
            }
        }

        if (!empty($name) && $price > 0) {
            Menu::create($name, $category, $price, $description, $imageUrl, $isAvailable, $recipes);
            setFlash('success', "Biryani menu item '{$name}' created with recipe ingredient mapping.");
        }
    }

    if ($action === 'toggle_availability') {
        $id = intval($_POST['menu_id'] ?? 0);
        if ($id > 0) {
            Menu::toggleAvailability($id);
            setFlash('info', "Item availability updated.");
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['menu_id'] ?? 0);
        if ($id > 0) {
            Menu::delete($id);
            setFlash('warning', "Menu item disabled.");
        }
    }

    header('Location: menu.php');
    exit;
}

$menuItems = Menu::getAllItems('all');
$allIngredients = Inventory::getAllItems();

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-journal-text text-warning me-2"></i> Menu & Recipe Management</h2>
                    <p class="text-muted small mb-0">Manage Biryani menu items, prices, availability, and ingredient recipe proportions</p>
                </div>
                <div>
                    <button class="btn btn-primary-custom btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addMenuModal">
                        <i class="bi bi-plus-lg me-1"></i> Add New Biryani Dish
                    </button>
                </div>
            </div>

            <!-- Menu Items Grid -->
            <div class="row g-4">
                <?php foreach ($menuItems as $item): 
                    $recipes = Menu::getRecipesForItem($item['id']);
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card custom-card h-100 shadow-sm">
                            <div class="position-relative">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="card-img-top menu-card-img" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <span class="position-absolute top-0 end-0 badge bg-dark m-2 px-3 py-2 opacity-90">
                                    <?php echo htmlspecialchars($item['category']); ?>
                                </span>
                            </div>

                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <span class="price-tag"><?php echo formatCurrency($item['price']); ?></span>
                                </div>
                                <p class="text-muted small flex-grow-1"><?php echo htmlspecialchars($item['description']); ?></p>

                                <!-- Recipe Ingredients Proportions Box -->
                                <div class="p-2 bg-light rounded border mb-3">
                                    <small class="fw-bold text-dark d-block mb-1"><i class="bi bi-diagram-3-fill text-warning me-1"></i> Recipe Deduction Map (per dish):</small>
                                    <?php if (!empty($recipes)): ?>
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($recipes as $r): ?>
                                                <li class="d-flex justify-content-between text-muted">
                                                    <span>• <?php echo htmlspecialchars($r['item_name']); ?></span>
                                                    <span class="fw-semibold text-dark"><?php echo floatval($r['quantity_required']) . ' ' . $r['unit_of_measure']; ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <small class="text-muted italic">No ingredient recipe mapped yet.</small>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <form method="POST" action="menu.php" class="d-inline">
                                        <input type="hidden" name="action" value="toggle_availability">
                                        <input type="hidden" name="menu_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn btn-sm <?php echo $item['is_available'] ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                            <i class="bi bi-toggle-on me-1"></i> <?php echo $item['is_available'] ? 'Available' : 'Disabled'; ?>
                                        </button>
                                    </form>

                                    <form method="POST" action="menu.php" class="d-inline" onsubmit="return confirm('Disable this menu item?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="menu_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add New Menu Item with Recipe Mapper -->
<div class="modal fade" id="addMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="menu.php" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="add_menu_item">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-warning me-2"></i> Add Biryani Dish & Recipe Ingredients</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label fw-semibold">Dish Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Special Zafrani Chicken Dum Biryani" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Category *</label>
                        <select name="category" class="form-select" required>
                            <option value="Biryani">Biryani</option>
                            <option value="Starters">Starters</option>
                            <option value="Sides">Sides</option>
                            <option value="Desserts">Desserts</option>
                            <option value="Beverages">Beverages</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Selling Price (₹) *</label>
                        <input type="number" step="0.01" name="price" class="form-control" placeholder="380.00" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Image URL</label>
                        <input type="url" name="image_url" class="form-control" placeholder="https://..." value="https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=600&q=80">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Brief appetizing description of spices and preparation..."></textarea>
                </div>

                <hr>

                <!-- Dynamic Recipe Ingredients Proportions Builder -->
                <h6 class="fw-bold mb-3 text-warning"><i class="bi bi-box-seam me-2"></i> Ingredient Recipe Automation (Per Unit Deduction)</h6>
                <div id="recipeRowsContainer">
                    <div class="row g-2 mb-2 recipe-row">
                        <div class="col-md-7">
                            <select name="recipe_inventory_id[]" class="form-select">
                                <option value="">-- Select Raw Ingredient --</option>
                                <?php foreach ($allIngredients as $ing): ?>
                                    <option value="<?php echo $ing['id']; ?>"><?php echo htmlspecialchars($ing['item_name']); ?> (Unit: <?php echo $ing['unit_of_measure']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="number" step="0.001" name="recipe_qty[]" class="form-control" placeholder="Qty per dish (e.g. 0.25)">
                        </div>
                        <div class="col-md-1 text-end">
                            <button type="button" class="btn btn-outline-danger remove-recipe-row"><i class="bi bi-x"></i></button>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="addRecipeRowBtn">
                    <i class="bi bi-plus me-1"></i> Add Another Ingredient
                </button>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom fw-bold">Create Biryani Dish</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('recipeRowsContainer');
    const addBtn = document.getElementById('addRecipeRowBtn');

    addBtn.addEventListener('click', function() {
        const firstRow = container.querySelector('.recipe-row');
        const newRow = firstRow.cloneNode(true);
        newRow.querySelector('select').value = '';
        newRow.querySelector('input').value = '';
        container.appendChild(newRow);
    });

    container.addEventListener('click', function(e) {
        if (e.target.closest('.remove-recipe-row')) {
            if (container.querySelectorAll('.recipe-row').length > 1) {
                e.target.closest('.recipe-row').remove();
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
