<?php
// Royal Biryani Palace (BiryaniTrack) - Customer Food Menu Page
$pageTitle = 'Food Menu - ' . 'Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Menu.php';

if (isset($_GET['mode'])) {
    $_SESSION['order_type'] = ($_GET['mode'] === 'prebook') ? 'Dine-In Pre-Booking' : 'Delivery';
}
$orderType = $_SESSION['order_type'] ?? 'Delivery';
$isPrebookMode = ($orderType === 'Dine-In Pre-Booking');

$categoryFilter = $_GET['category'] ?? 'all';
$searchQuery = trim($_GET['search'] ?? '');

$menuItems = Menu::getAllItems('active', $categoryFilter);
$categories = getMenuCategoriesList();

if (!empty($searchQuery)) {
    $menuItems = array_filter($menuItems, function ($item) use ($searchQuery) {
        return stripos($item['name'], $searchQuery) !== false
            || stripos($item['description'], $searchQuery) !== false
            || stripos($item['category'], $searchQuery) !== false;
    });
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Luxury Menu Ambience Banner -->
    <div class="page-ambience-banner p-4 p-md-5 mb-4">
        <img src="../assets/images/royal-crest.svg" alt="" class="hero-crest-bg" style="width: 300px; height: 300px; top: -60px; right: -40px;" aria-hidden="true">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center position-relative" style="z-index: 2;">
            <div>
                <span class="badge glass-pill text-gold mb-2 px-3 py-1">8 AUTHENTIC CATEGORIES</span>
                <h2 class="font-serif fw-bold mb-1 text-white">Royal Biryani <span class="text-gold fst-italic">Food Menu</span></h2>
                <p class="text-white-50 small mb-0">Prepared fresh with aged basmati rice, saffron strands &amp; hand-blended spices</p>
            </div>
            <div class="mt-3 mt-md-0">
                <?php if (isLoggedIn()): ?>
                    <a href="cart.php" class="btn btn-gold position-relative shadow fw-bold px-4 py-2">
                        <i class="bi bi-cart-fill me-2"></i> View Cart &amp; Checkout
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" id="cartBadgeCount">
                            <?php echo $cartCount; ?>
                        </span>
                    </a>
                <?php else: ?>
                    <?php $loginRedirectTarget = urlencode($isPrebookMode ? 'customer/menu.php?mode=prebook' : 'customer/menu.php'); ?>
                    <a href="../login.php?redirect=<?php echo $loginRedirectTarget; ?>" class="btn btn-primary-custom shadow px-4 py-2">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Login to Order Food
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($isPrebookMode): ?>
        <div class="alert alert-info border-warning d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4 shadow-sm" style="background: rgba(212, 175, 55, 0.14); color: #FAF2E6;">
            <div>
                <i class="bi bi-calendar2-check-fill text-gold me-2"></i>
                <strong>Hotel Dine-In Pre-Booking Mode Active (₹0 Delivery Fee):</strong> Order your favourite Biryani online, choose your arrival time &amp; table at checkout, and come to the hotel to enjoy it piping hot!
            </div>
            <a href="menu.php?mode=delivery" class="btn btn-sm btn-outline-warning fw-bold flex-shrink-0">Switch to Home Delivery</a>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 p-3 rounded-3 mb-4 border" style="background: rgba(234, 88, 12, 0.08);">
            <span class="small">
                <i class="bi bi-cup-hot-fill text-gold me-2"></i> Want to skip waiting at the hotel? <strong>Pre-book your Biryani &amp; dine fresh at Royal Biryani Palace</strong> with ₹0 delivery charges!
            </span>
            <a href="menu.php?mode=prebook" class="btn btn-sm btn-gold fw-bold flex-shrink-0"><i class="bi bi-calendar2-check me-1"></i> Switch to Hotel Pre-Booking</a>
        </div>
    <?php endif; ?>

    <?php if (!isLoggedIn()): ?>
        <div class="alert alert-warning border-warning d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4 shadow-sm">
            <div>
                <i class="bi bi-shield-lock-fill me-2"></i>
                <strong>Customer Login Required to Order:</strong> Browse our menu freely, and sign in or create an account to add items to your cart and place an order.
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <a href="../login.php?redirect=<?php echo urlencode($isPrebookMode ? 'customer/menu.php?mode=prebook' : 'customer/menu.php'); ?>" class="btn btn-sm btn-dark fw-bold">Sign In</a>
                <a href="../register.php" class="btn btn-sm btn-outline-dark fw-bold">Register</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Search & Category Filter Controls -->
    <div class="row g-3 mb-4 align-items-center">
        <div class="col-lg-8">
            <div class="category-pills-scroll">
                <?php $modeQuery = $isPrebookMode ? 'mode=prebook&' : ''; ?>
                <a href="menu.php<?php echo $isPrebookMode ? '?mode=prebook' : ''; ?>" class="btn btn-sm <?php echo $categoryFilter === 'all' ? 'btn-primary-custom' : 'btn-outline-secondary'; ?>">
                    All Categories
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="menu.php?<?php echo $modeQuery; ?>category=<?php echo urlencode($cat); ?>" class="btn btn-sm <?php echo $categoryFilter === $cat ? 'btn-primary-custom' : 'btn-outline-secondary'; ?>">
                        <?php echo htmlspecialchars($cat); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-4">
            <form method="GET" action="menu.php">
                <?php if ($isPrebookMode): ?>
                    <input type="hidden" name="mode" value="prebook">
                <?php endif; ?>
                <?php if ($categoryFilter !== 'all'): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($categoryFilter); ?>">
                <?php endif; ?>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Search chicken, mutton, bucket..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button class="btn btn-primary-custom" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Menu Items Grid -->
    <div class="row g-4">
        <?php if (!empty($menuItems)): ?>
            <?php foreach ($menuItems as $item): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="card custom-card menu-item-card h-100 position-relative">
                        <div class="menu-card-img-wrap">
                            <img src="<?php echo htmlspecialchars(resolveMenuImage($item['image_url'])); ?>"
                                 class="menu-card-img"
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 onerror="this.src='../assets/images/biryani-placeholder.svg'">
                            <span class="position-absolute top-0 end-0 badge bg-dark m-2 px-3 py-2 opacity-90">
                                <?php echo htmlspecialchars($item['category']); ?>
                            </span>
                            <?php if (!empty($item['is_todays_special'])): ?>
                                <span class="position-absolute top-0 start-0 badge bg-warning text-dark m-2 fw-bold">
                                    <i class="bi bi-stars me-1"></i> Today's Special
                                </span>
                            <?php elseif (!empty($item['is_bestseller'])): ?>
                                <span class="position-absolute top-0 start-0 badge bg-danger m-2 fw-bold">
                                    <i class="bi bi-fire me-1"></i> Best Seller
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h5 class="font-serif card-title fw-bold mb-0"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <span class="badge bg-light text-dark border small flex-shrink-0">
                                    <i class="bi bi-star-fill text-warning me-1"></i><?php echo number_format((float)($item['rating'] ?? 4.8), 1); ?>
                                </span>
                            </div>
                            <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars($item['description']); ?></p>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                                <span class="price-tag"><?php echo formatCurrency($item['price']); ?></span>

                                <?php if ($item['is_available']): ?>
                                    <?php if (isLoggedIn()): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="qty-stepper">
                                                <button type="button" class="qty-btn-minus" aria-label="Decrease quantity">-</button>
                                                <input type="number" class="item-qty-input" value="1" min="1" max="25" aria-label="Quantity">
                                                <button type="button" class="qty-btn-plus" aria-label="Increase quantity">+</button>
                                            </div>
                                            <button type="button"
                                                    class="btn btn-sm btn-primary-custom px-3 add-to-cart-btn"
                                                    data-id="<?php echo $item['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                                    data-price="<?php echo $item['price']; ?>"
                                                    data-cart-url="cart.php?action=add">
                                                <i class="bi bi-bag-plus-fill me-1"></i> Add to Cart
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <a href="../login.php?redirect=<?php echo urlencode($isPrebookMode ? 'customer/menu.php?mode=prebook' : 'customer/menu.php'); ?>" class="btn btn-sm btn-outline-custom px-3">
                                            <i class="bi bi-lock-fill me-1"></i> Login to Order
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary px-3 py-2">Currently Unavailable</span>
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
                    <h5 class="fw-bold mt-3">No Items Found</h5>
                    <p class="text-muted small">Try searching for another dish or browse all categories.</p>
                    <a href="menu.php" class="btn btn-outline-custom btn-sm">Show All Menu Items</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
