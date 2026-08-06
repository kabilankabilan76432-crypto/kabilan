<?php
// BiryaniTrack - Customer Menu & Ordering Page
$pageTitle = 'Biryani Menu - BiryaniTrack';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Menu.php';

$categoryFilter = $_GET['category'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

$menuItems = Menu::getAllItems('active', $categoryFilter);
$categories = Menu::getCategories();

// Filter by search query if present
if (!empty($searchQuery)) {
    $menuItems = array_filter($menuItems, function($item) use ($searchQuery) {
        return stripos($item['name'], $searchQuery) !== false || stripos($item['description'], $searchQuery) !== false;
    });
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Header Banner -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-journal-text text-warning me-2"></i> Authentic Biryani Menu</h2>
            <p class="text-muted small mb-0">Prepared fresh with aromatic basmati rice & hand-blended spices</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="cart.php" class="btn btn-primary-custom position-relative shadow">
                <i class="bi bi-cart-fill me-2"></i> View Cart & Checkout
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark border border-light" id="cartBadgeCount">
                    <?php echo isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0; ?>
                </span>
            </a>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-7">
            <div class="d-flex flex-wrap gap-2">
                <a href="menu.php" class="btn btn-sm <?php echo $categoryFilter === 'all' ? 'btn-primary-custom' : 'btn-outline-secondary'; ?>">
                    All Categories
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="menu.php?category=<?php echo urlencode($cat); ?>" class="btn btn-sm <?php echo $categoryFilter === $cat ? 'btn-primary-custom' : 'btn-outline-secondary'; ?>">
                        <?php echo htmlspecialchars($cat); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-md-6 col-lg-5">
            <form method="GET" action="menu.php">
                <?php if ($categoryFilter !== 'all'): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($categoryFilter); ?>">
                <?php endif; ?>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Search Biryani specials..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button class="btn btn-primary-custom" type="submit"><i class="bi bi-search"></i> Search</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Menu Items Grid -->
    <div class="row g-4">
        <?php if (!empty($menuItems)): ?>
            <?php foreach ($menuItems as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card custom-card h-100 position-relative">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="card-img-top menu-card-img" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <span class="position-absolute top-0 end-0 badge bg-dark m-2 px-3 py-2 opacity-90">
                            <?php echo htmlspecialchars($item['category']); ?>
                        </span>

                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($item['name']); ?></h5>
                            <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars($item['description']); ?></p>

                            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                                <div>
                                    <span class="price-tag"><?php echo formatCurrency($item['price']); ?></span>
                                </div>
                                
                                <?php if ($item['is_available']): ?>
                                    <button class="btn btn-sm btn-primary-custom px-3 rounded-pill add-to-cart-btn" 
                                            data-id="<?php echo $item['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                            data-price="<?php echo $item['price']; ?>">
                                        <i class="bi bi-bag-plus me-1"></i> Add to Order
                                    </button>
                                <?php else: ?>
                                    <span class="badge bg-secondary px-3 py-2">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="py-4">
                    <i class="bi bi-search fs-1 text-muted"></i>
                    <h5 class="fw-bold mt-3">No Biryani Items Found</h5>
                    <p class="text-muted small">Try searching for a different item or select another category.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btns = document.querySelectorAll('.add-to-cart-btn');
    btns.forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            const price = this.dataset.price;

            fetch('cart.php?action=add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `item_id=${id}&name=${encodeURIComponent(name)}&price=${price}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(`Added ${name} to cart!`, 'success');
                    document.getElementById('cartBadgeCount').innerText = data.totalCount;
                }
            });
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
