<?php
// Royal Biryani Palace (BiryaniTrack) - Admin Menu Items, Price Editor & Image Upload
$pageTitle = 'Menu Management - Royal Biryani Palace Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Menu.php';
require_once __DIR__ . '/../models/Inventory.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_menu_item') {
        $name           = trim($_POST['name'] ?? '');
        $category       = trim($_POST['category'] ?? 'Chicken Biryani');
        $price          = floatval($_POST['price'] ?? 0);
        $description    = trim($_POST['description'] ?? '');
        $imageUrl       = trim($_POST['image_url'] ?? '');
        $isAvailable    = isset($_POST['is_available']) ? 1 : 0;
        $isBestseller   = isset($_POST['is_bestseller']) ? 1 : 0;
        $isTodaysSpec   = isset($_POST['is_todays_special']) ? 1 : 0;

        $uploadedPath = Menu::uploadMenuImage('image_file');
        if ($uploadedPath) {
            $imageUrl = $uploadedPath;
        }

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
            Menu::create($name, $category, $price, $description, $imageUrl, $isAvailable, $recipes, $isBestseller, $isTodaysSpec);
            setFlash('success', "Food item '{$name}' added to the menu.");
        } else {
            setFlash('danger', 'Please provide a valid item name and price.');
        }
    }

    if ($action === 'edit_menu_item') {
        $id           = intval($_POST['menu_id'] ?? 0);
        $name         = trim($_POST['name'] ?? '');
        $category     = trim($_POST['category'] ?? 'Chicken Biryani');
        $price        = floatval($_POST['price'] ?? 0);
        $description  = trim($_POST['description'] ?? '');
        $imageUrl     = trim($_POST['image_url'] ?? '');
        $isAvailable  = isset($_POST['is_available']) ? 1 : 0;
        $isBestseller = isset($_POST['is_bestseller']) ? 1 : 0;
        $isTodaysSpec = isset($_POST['is_todays_special']) ? 1 : 0;

        $uploadedPath = Menu::uploadMenuImage('image_file');
        if ($uploadedPath) {
            $imageUrl = $uploadedPath;
        }

        if ($id > 0 && !empty($name) && $price > 0) {
            Menu::update($id, $name, $category, $price, $description, $imageUrl, $isAvailable, null, $isBestseller, $isTodaysSpec);
            setFlash('success', "Updated '{$name}' (Price: " . formatCurrency($price) . ").");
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
            Menu::delete($id, true);
            setFlash('warning', "Menu item deleted permanently.");
        }
    }

    header('Location: menu.php');
    exit;
}

$menuItems = Menu::getAllItems('all');
$allIngredients = Inventory::getAllItems();
$categories = getMenuCategoriesList();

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-journal-text text-orange me-2"></i> Menu, Prices &amp; Image Manager</h2>
                    <p class="text-muted small mb-0">Add dishes, edit food prices, upload food images, tag specials, and delete items</p>
                </div>
                <div class="mt-2 mt-md-0">
                    <button class="btn btn-primary-custom btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addMenuModal">
                        <i class="bi bi-plus-lg me-1"></i> Add New Food Item
                    </button>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($menuItems as $item):
                    $recipes = Menu::getRecipesForItem($item['id']);
                ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="card custom-card h-100 shadow-sm">
                            <div class="menu-card-img-wrap">
                                <img src="<?php echo htmlspecialchars(resolveMenuImage($item['image_url'])); ?>"
                                     class="menu-card-img"
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     onerror="this.src='../assets/images/biryani-placeholder.svg'">
                                <span class="position-absolute top-0 end-0 badge bg-dark m-2 px-2 py-1 opacity-90">
                                    <?php echo htmlspecialchars($item['category']); ?>
                                </span>
                                <?php if (!empty($item['is_todays_special'])): ?>
                                    <span class="position-absolute top-0 start-0 badge bg-warning text-dark m-2">Today's Special</span>
                                <?php elseif (!empty($item['is_bestseller'])): ?>
                                    <span class="position-absolute top-0 start-0 badge bg-danger m-2">Best Seller</span>
                                <?php endif; ?>
                            </div>

                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <span class="price-tag flex-shrink-0"><?php echo formatCurrency($item['price']); ?></span>
                                </div>
                                <p class="text-muted small flex-grow-1"><?php echo htmlspecialchars($item['description']); ?></p>

                                <div class="p-2 bg-light rounded border mb-3">
                                    <small class="fw-bold text-dark d-block mb-1"><i class="bi bi-diagram-3-fill text-orange me-1"></i> Recipe Ingredients:</small>
                                    <?php if (!empty($recipes)): ?>
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($recipes as $r): ?>
                                                <li class="d-flex justify-content-between text-muted">
                                                    <span>&bull; <?php echo htmlspecialchars($r['item_name']); ?></span>
                                                    <span class="fw-semibold text-dark"><?php echo floatval($r['quantity_required']) . ' ' . $r['unit_of_measure']; ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <small class="text-muted">No recipe mapped.</small>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                                    <div class="d-flex gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary edit-menu-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editMenuModal"
                                                data-id="<?php echo $item['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>"
                                                data-category="<?php echo htmlspecialchars($item['category'], ENT_QUOTES); ?>"
                                                data-price="<?php echo $item['price']; ?>"
                                                data-description="<?php echo htmlspecialchars($item['description'] ?? '', ENT_QUOTES); ?>"
                                                data-image="<?php echo htmlspecialchars($item['image_url'] ?? '', ENT_QUOTES); ?>"
                                                data-available="<?php echo intval($item['is_available']); ?>"
                                                data-bestseller="<?php echo intval($item['is_bestseller'] ?? 0); ?>"
                                                data-special="<?php echo intval($item['is_todays_special'] ?? 0); ?>">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </button>

                                        <form method="POST" action="menu.php" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_availability">
                                            <input type="hidden" name="menu_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $item['is_available'] ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                                <?php echo $item['is_available'] ? 'In Stock' : 'Hidden'; ?>
                                            </button>
                                        </form>
                                    </div>

                                    <form method="POST" action="menu.php" class="d-inline" onsubmit="return confirm('Permanently delete this menu item?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="menu_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Item"><i class="bi bi-trash"></i></button>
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

<!-- Modal: Add New Food Item -->
<div class="modal fade" id="addMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="menu.php" enctype="multipart/form-data" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="add_menu_item">
            <div class="modal-header bg-brand-black text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-gold me-2"></i> Add New Food Item</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-md-7 mb-3">
                        <label class="form-label fw-semibold">Food Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Special Zafrani Chicken Dum Biryani" required>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="form-label fw-semibold">Category *</label>
                        <select name="category" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Price (₹) *</label>
                        <input type="number" step="0.01" min="1" name="price" class="form-control" placeholder="380.00" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Upload Food Image</label>
                        <input type="file" name="image_file" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Or Image URL</label>
                        <input type="text" name="image_url" class="form-control" placeholder="https://...">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Appetizing description of ingredients & spices..."></textarea>
                </div>

                <div class="d-flex flex-wrap gap-4 mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_available" id="addAvail" checked>
                        <label class="form-check-label fw-semibold" for="addAvail">Available for Order</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_bestseller" id="addBest">
                        <label class="form-check-label fw-semibold" for="addBest">Mark as Best Seller</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_todays_special" id="addSpec">
                        <label class="form-check-label fw-semibold" for="addSpec">Mark as Today's Special</label>
                    </div>
                </div>

                <hr>
                <h6 class="fw-bold mb-2 text-orange"><i class="bi bi-box-seam me-1"></i> Recipe Ingredient Deduction (Optional)</h6>
                <div id="recipeRowsContainer">
                    <div class="row g-2 mb-2 recipe-row">
                        <div class="col-md-7">
                            <select name="recipe_inventory_id[]" class="form-select">
                                <option value="">-- Select Raw Ingredient --</option>
                                <?php foreach ($allIngredients as $ing): ?>
                                    <option value="<?php echo $ing['id']; ?>"><?php echo htmlspecialchars($ing['item_name']); ?> (<?php echo $ing['unit_of_measure']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="number" step="0.001" name="recipe_qty[]" class="form-control" placeholder="Qty per dish">
                        </div>
                        <div class="col-md-1 text-end">
                            <button type="button" class="btn btn-outline-danger remove-recipe-row"><i class="bi bi-x"></i></button>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-1" id="addRecipeRowBtn">
                    <i class="bi bi-plus me-1"></i> Add Ingredient
                </button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom fw-bold">Save Food Item</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Food Item & Price -->
<div class="modal fade" id="editMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="menu.php" enctype="multipart/form-data" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="edit_menu_item">
            <input type="hidden" name="menu_id" id="editMenuId">
            <div class="modal-header bg-brown-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-gold me-2"></i> Edit Food Item &amp; Price</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-md-7 mb-3">
                        <label class="form-label fw-semibold">Food Name *</label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="form-label fw-semibold">Category *</label>
                        <select name="category" id="editCategory" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Price (₹) *</label>
                        <input type="number" step="0.01" min="1" name="price" id="editPrice" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Upload New Image</label>
                        <input type="file" name="image_file" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Current / External Image URL</label>
                        <input type="text" name="image_url" id="editImage" class="form-control">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" id="editDescription" class="form-control" rows="2"></textarea>
                </div>

                <div class="d-flex flex-wrap gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_available" id="editAvailable">
                        <label class="form-check-label fw-semibold" for="editAvailable">Available</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_bestseller" id="editBestseller">
                        <label class="form-check-label fw-semibold" for="editBestseller">Best Seller</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_todays_special" id="editSpecial">
                        <label class="form-check-label fw-semibold" for="editSpecial">Today's Special</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom fw-bold">Update Dish</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('recipeRowsContainer');
    const addBtn = document.getElementById('addRecipeRowBtn');

    if (addBtn && container) {
        addBtn.addEventListener('click', function() {
            const firstRow = container.querySelector('.recipe-row');
            const newRow = firstRow.cloneNode(true);
            newRow.querySelector('select').value = '';
            newRow.querySelector('input').value = '';
            container.appendChild(newRow);
        });

        container.addEventListener('click', function(e) {
            if (e.target.closest('.remove-recipe-row') && container.querySelectorAll('.recipe-row').length > 1) {
                e.target.closest('.recipe-row').remove();
            }
        });
    }

    document.querySelectorAll('.edit-menu-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editMenuId').value = this.dataset.id;
            document.getElementById('editName').value = this.dataset.name;
            document.getElementById('editCategory').value = this.dataset.category;
            document.getElementById('editPrice').value = this.dataset.price;
            document.getElementById('editDescription').value = this.dataset.description;
            document.getElementById('editImage').value = this.dataset.image;
            document.getElementById('editAvailable').checked = this.dataset.available === '1';
            document.getElementById('editBestseller').checked = this.dataset.bestseller === '1';
            document.getElementById('editSpecial').checked = this.dataset.special === '1';
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
