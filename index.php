<?php
$pageTitle = 'BiryaniTrack - Real-Time Order & Inventory System';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Fetch active menu items for home page preview
$stmt = $db->query("SELECT * FROM menu_items WHERE status = 'active' ORDER BY id ASC LIMIT 4");
$featuredItems = $stmt->fetchAll();
?>

<!-- Hero Banner -->
<div class="hero-header text-center">
    <div class="container py-4">
        <h1 class="hero-title mb-3">Authentic Biryani, <br><span class="text-warning">Intelligently Tracked.</span></h1>
        <p class="hero-subtitle mb-4 mx-auto" style="max-width: 650px;">
            BiryaniTrack provides real-time order processing paired with recipe-level ingredient inventory deduction & sales analytics.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="customer/menu.php" class="btn btn-primary-custom btn-lg shadow">
                <i class="bi bi-journal-text me-2"></i> Order Biryani Now
            </a>
            <?php if (!isLoggedIn()): ?>
                <a href="login.php" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-shield-lock me-2"></i> Staff / Admin Login
                </a>
            <?php elseif (isAdmin()): ?>
                <a href="admin/index.php" class="btn btn-warning btn-lg fw-bold text-dark">
                    <i class="bi bi-speedometer2 me-2"></i> Go to Admin Dashboard
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container my-5">
    <!-- System Features Overview -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card custom-card h-100 p-4 text-center">
                <div class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-circle p-3 mb-3 mx-auto" style="width: 60px; height: 60px;">
                    <i class="bi bi-boxes fs-2 text-primary-custom"></i>
                </div>
                <h5 class="fw-bold">Recipe-Based Inventory</h5>
                <p class="text-muted small">
                    Every biryani ordered automatically calculates and deducts exact ingredient portions (rice, chicken, oil, spices) from the inventory in real time.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card custom-card h-100 p-4 text-center">
                <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle p-3 mb-3 mx-auto" style="width: 60px; height: 60px;">
                    <i class="bi bi-graph-up-arrow fs-2 text-success"></i>
                </div>
                <h5 class="fw-bold">Admin Analytics Dashboard</h5>
                <p class="text-muted small">
                    Interactive Chart.js visualizations for daily sales, monthly revenue, top selling items, and instant minimum stock threshold alerts.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card custom-card h-100 p-4 text-center">
                <div class="d-inline-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info rounded-circle p-3 mb-3 mx-auto" style="width: 60px; height: 60px;">
                    <i class="bi bi-truck fs-2 text-info"></i>
                </div>
                <h5 class="fw-bold">Real-Time Order Tracking</h5>
                <p class="text-muted small">
                    Customers can track their biryani orders through visual status stages: Pending → Processing → Completed.
                </p>
            </div>
        </div>
    </div>

    <!-- Featured Menu Preview -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-fire text-warning me-2"></i> Featured Biryani Specials</h3>
            <p class="text-muted small mb-0">Prepared fresh with premium ingredients & hand-ground spices</p>
        </div>
        <a href="customer/menu.php" class="btn btn-outline-custom">View Full Menu <i class="bi bi-arrow-right ms-1"></i></a>
    </div>

    <div class="row g-4">
        <?php foreach ($featuredItems as $item): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card custom-card h-100">
                <div class="position-relative">
                    <img src="https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=500&q=80" class="card-img-top menu-card-img" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <span class="position-absolute top-0 end-0 badge bg-dark m-2 px-3 py-2 opacity-90">
                        <?php echo htmlspecialchars($item['category']); ?>
                    </span>
                </div>
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($item['name']); ?></h5>
                    <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars($item['description']); ?></p>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <span class="price-tag"><?php echo formatCurrency($item['price']); ?></span>
                        <a href="customer/menu.php" class="btn btn-sm btn-primary-custom rounded-pill px-3">
                            <i class="bi bi-bag-plus me-1"></i> Order Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
