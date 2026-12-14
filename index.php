<?php
$pageTitle = 'Royal Biryani Palace - Authentic Hyderabadi Dum Biryani';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/models/Menu.php';
require_once __DIR__ . '/models/Offer.php';
require_once __DIR__ . '/models/Review.php';

// Handle Customer Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid request token. Please try again.');
        header('Location: index.php#reviews');
        exit;
    }

    $user = currentUser();
    $custName = trim($_POST['customer_name'] ?? ($user['name'] ?? ''));
    $dishName = trim($_POST['dish_name'] ?? 'Hyderabadi Chicken Dum Biryani');
    $rating   = intval($_POST['rating'] ?? 5);
    $comment  = trim($_POST['comment'] ?? '');

    if (!empty($custName) && !empty($comment)) {
        Review::create($user['id'] ?? null, $custName, $dishName, $rating, $comment);
        setFlash('success', 'Thank you! Your review has been published.');
    } else {
        setFlash('warning', 'Please enter your name and review comment.');
    }
    header('Location: index.php#reviews');
    exit;
}

$todaysSpecials = Menu::getTodaysSpecials(2);
$bestSellers    = Menu::getBestSellers(4);
$offers         = Offer::getFeaturedOffers(3);
$reviews        = Review::getApprovedReviews(6);
$allCategories  = getMenuCategoriesList();
$allMenuNames   = array_column(Menu::getAllItems('active'), 'name');

$categoryIcons = [
    'Chicken Biryani'     => 'bi-fire',
    'Mutton Biryani'      => 'bi-award-fill',
    'Beef Biryani'        => 'bi-gem',
    'Egg Biryani'         => 'bi-brightness-high-fill',
    'Veg Biryani'         => 'bi-flower1',
    'Bucket Biryani'      => 'bi-bucket-fill',
    'Starters'            => 'bi-stars',
    'Drinks and Desserts' => 'bi-cup-straw',
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Luxury Royal Hero Banner -->
<section class="hero-header">
    <img src="assets/images/royal-crest.svg" alt="" class="hero-crest-bg" aria-hidden="true">
    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center g-5">
            <div class="col-lg-7 text-center text-lg-start">
                <span class="badge glass-pill px-3 py-2 rounded-pill fw-semibold mb-3">
                    <i class="bi bi-stars text-gold me-1"></i> Charcoal Dum Cooked &bull; Heritage Hyderabadi Kitchen
                </span>
                <h1 class="hero-title mb-3">
                    Welcome to Our <span class="text-gold fst-italic">Biryani Restaurant!</span>
                </h1>
                <p class="lead text-white-50 mb-4" style="max-width: 610px;">
                    Step into the aroma of aged basmati, Kashmiri saffron, and slow-sealed clay handis. Craft your feast online with instant Google Pay / UPI verification and live kitchen-to-doorstep tracking.
                </p>
                <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3">
                    <a href="customer/menu.php" class="btn btn-primary-custom btn-lg px-4 py-3">
                        <i class="bi bi-bag-heart-fill me-2"></i> Order Now
                    </a>
                    <a href="customer/menu.php?mode=prebook" class="btn btn-gold btn-lg px-4 py-3">
                        <i class="bi bi-calendar2-check-fill me-2"></i> Pre-Book Hotel Dine-In
                    </a>
                    <a href="#todays-special" class="btn btn-outline-warning btn-lg px-4 py-3">
                        <i class="bi bi-fire me-2"></i> Today's Special
                    </a>
                    <a href="customer/track.php" class="btn btn-outline-light btn-lg px-4 py-3">
                        <i class="bi bi-geo-alt me-1"></i> Track Order
                    </a>
                </div>

                <!-- Hero Trust Strip -->
                <div class="row g-3 mt-4 pt-3 border-top border-secondary border-opacity-25 text-center text-lg-start">
                    <div class="col-4">
                        <div class="fw-bold text-gold fs-5 font-serif">4.9 ★</div>
                        <small class="text-white-50">Guest Rating</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-gold fs-5 font-serif">30 Min</div>
                        <small class="text-white-50">Hot Delivery</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-gold fs-5 font-serif">100%</div>
                        <small class="text-white-50">GPay / UPI Ready</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 text-center">
                <div class="hero-photo-frame mx-auto" style="max-width: 470px;">
                    <img src="https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=900&q=85"
                         alt="Royal Hyderabadi Dum Biryani"
                         class="img-fluid w-100"
                         style="max-height: 390px; object-fit: cover;"
                         onerror="this.src='assets/images/biryani-placeholder.svg'">
                    <div class="position-absolute bottom-0 start-0 end-0 m-3 p-3 rounded-4 glass-pill d-flex justify-content-between align-items-center text-start">
                        <div>
                            <small class="text-gold fw-bold text-uppercase d-block" style="letter-spacing: 0.08em;">Chef's Royal Handi</small>
                            <span class="fw-bold">Hyderabadi Chicken Dum Biryani</span>
                        </div>
                        <span class="badge bg-warning text-dark fs-6 fw-bold px-3 py-2">₹380</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Heritage Ambience & Culinary Craft Strip -->
<section class="container my-5">
    <div class="text-center mb-4">
        <span class="section-eyebrow">The Royal Dum Experience</span>
        <h2 class="section-heading mb-1">Crafted with <span class="text-orange">Heritage &amp; Ambience</span></h2>
        <img src="assets/images/spice-divider.svg" alt="" class="img-fluid my-1" style="max-width: 260px;" aria-hidden="true">
    </div>
    <div class="row g-4">
        <div class="col-sm-6 col-lg-3">
            <div class="ambience-pillar-card p-4 text-center h-100">
                <div class="pillar-icon-ring mx-auto mb-3"><i class="bi bi-fire"></i></div>
                <h5 class="font-serif fw-bold text-gold mb-2">Clay Pot Dum Pukht</h5>
                <p class="small text-white-50 mb-0">Slow-steamed over glowing embers in dough-sealed handis to lock in every spice aroma.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="ambience-pillar-card p-4 text-center h-100">
                <div class="pillar-icon-ring mx-auto mb-3"><i class="bi bi-gem"></i></div>
                <h5 class="font-serif fw-bold text-gold mb-2">Kashmiri Kesar &amp; Ghee</h5>
                <p class="small text-white-50 mb-0">2-year aged long-grain basmati infused with hand-picked saffron strands and pure desi ghee.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="ambience-pillar-card p-4 text-center h-100">
                <div class="pillar-icon-ring mx-auto mb-3"><i class="bi bi-qr-code-scan"></i></div>
                <h5 class="font-serif fw-bold text-gold mb-2">Instant GPay &amp; Receipt</h5>
                <p class="small text-white-50 mb-0">Seamless Google Pay / UPI checkout with automatic paid receipt delivery to your mobile.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="ambience-pillar-card p-4 text-center h-100">
                <div class="pillar-icon-ring mx-auto mb-3"><i class="bi bi-geo-alt-fill"></i></div>
                <h5 class="font-serif fw-bold text-gold mb-2">Live Kitchen Tracking</h5>
                <p class="small text-white-50 mb-0">Follow every stage live from kitchen acceptance and dum cooking to doorstep delivery.</p>
            </div>
        </div>
    </div>
</section>

<!-- 8 Menu Category Gallery -->
<section class="container my-5">
    <div class="text-center mb-4">
        <span class="section-eyebrow">Curated Categories</span>
        <h2 class="section-heading mb-1">Explore Our <span class="text-orange">Royal Menu</span></h2>
        <p class="text-muted small">Select a category to jump straight to your favourite dishes</p>
    </div>
    <div class="row g-3">
        <?php foreach ($allCategories as $cat):
            $icon = $categoryIcons[$cat] ?? 'bi-fire';
        ?>
            <div class="col-6 col-sm-4 col-lg-3">
                <a href="customer/menu.php?category=<?php echo urlencode($cat); ?>" class="category-tile h-100">
                    <span class="category-tile-icon"><i class="bi <?php echo $icon; ?>"></i></span>
                    <span class="fw-bold small"><?php echo htmlspecialchars($cat); ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Special Biryani Offers -->
<section id="offers" class="container my-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
        <div>
            <span class="section-eyebrow">Exclusive Savings</span>
            <h2 class="section-heading mb-1"><i class="bi bi-tags-fill text-orange me-2"></i> Special Biryani Offers</h2>
            <p class="text-muted small mb-0">Use these royal promo codes in your cart for instant discounts</p>
        </div>
        <a href="customer/menu.php" class="btn btn-outline-custom btn-sm mt-2 mt-md-0">Order with Offers <i class="bi bi-arrow-right ms-1"></i></a>
    </div>

    <div class="row g-4">
        <?php if (!empty($offers)): ?>
            <?php foreach ($offers as $of): ?>
                <div class="col-md-4">
                    <div class="offer-card p-4 h-100 d-flex flex-column justify-content-between shadow">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-warning text-dark fw-bold px-3 py-1">
                                    <?php echo $of['discount_type'] === 'percent' ? intval($of['discount_value']) . '% OFF' : 'FLAT ₹' . intval($of['discount_value']) . ' OFF'; ?>
                                </span>
                                <small class="text-white-50">Min. ₹<?php echo number_format((float)$of['min_order_amount'], 0); ?></small>
                            </div>
                            <h5 class="font-serif fw-bold text-gold mb-2"><?php echo htmlspecialchars($of['title']); ?></h5>
                            <p class="small text-white-50 mb-3"><?php echo htmlspecialchars($of['description']); ?></p>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary border-opacity-50">
                            <span class="coupon-pill px-3 py-1 rounded fw-bold"><?php echo htmlspecialchars($of['code']); ?></span>
                            <button type="button" class="btn btn-gold btn-sm copy-coupon-btn" data-code="<?php echo htmlspecialchars($of['code']); ?>">
                                <i class="bi bi-clipboard-check me-1"></i> Copy Code
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-warning">New festive biryani offers coming soon!</div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Today's Special -->
<section id="todays-special" class="container my-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
        <div>
            <span class="section-eyebrow">Chef's Spotlight</span>
            <h2 class="section-heading mb-1"><i class="bi bi-stars text-gold me-2"></i> Today's Special</h2>
            <p class="text-muted small mb-0">Handpicked signature handis unsealed fresh for today's service</p>
        </div>
        <a href="customer/menu.php" class="btn btn-primary-custom btn-sm mt-2 mt-md-0">Explore Full Menu</a>
    </div>

    <div class="row g-4">
        <?php foreach ($todaysSpecials as $sp): ?>
            <div class="col-lg-6">
                <div class="card todays-special-card custom-card h-100 overflow-hidden">
                    <div class="row g-0 h-100">
                        <div class="col-md-5 position-relative overflow-hidden">
                            <img src="<?php echo htmlspecialchars(resolveMenuImage($sp['image_url'])); ?>"
                                 class="img-fluid h-100 w-100"
                                 style="min-height: 240px; object-fit: cover;"
                                 alt="<?php echo htmlspecialchars($sp['name']); ?>"
                                 onerror="this.src='assets/images/biryani-placeholder.svg'">
                        </div>
                        <div class="col-md-7 d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-warning text-dark fw-bold"><i class="bi bi-award-fill me-1"></i> TODAY'S SPECIAL</span>
                                <span class="small fw-bold text-orange"><i class="bi bi-star-fill text-warning me-1"></i><?php echo number_format((float)($sp['rating'] ?? 4.9), 1); ?></span>
                            </div>
                            <h4 class="font-serif fw-bold mb-2"><?php echo htmlspecialchars($sp['name']); ?></h4>
                            <p class="text-muted small flex-grow-1"><?php echo htmlspecialchars($sp['description']); ?></p>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                                <span class="price-tag"><?php echo formatCurrency($sp['price']); ?></span>
                                <?php if (isLoggedIn()): ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="qty-stepper">
                                            <button type="button" class="qty-btn-minus" aria-label="Decrease quantity">-</button>
                                            <input type="number" class="item-qty-input" value="1" min="1" max="25" aria-label="Quantity">
                                            <button type="button" class="qty-btn-plus" aria-label="Increase quantity">+</button>
                                        </div>
                                        <button type="button"
                                                class="btn btn-primary-custom btn-sm add-to-cart-btn"
                                                data-id="<?php echo $sp['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($sp['name']); ?>"
                                                data-price="<?php echo $sp['price']; ?>"
                                                data-cart-url="customer/cart.php?action=add">
                                            <i class="bi bi-cart-plus me-1"></i> Add
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <a href="login.php?redirect=customer/menu.php" class="btn btn-outline-custom btn-sm">
                                        <i class="bi bi-box-arrow-in-right me-1"></i> Login to Order
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Best-Selling Biryani Items -->
<section class="container my-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
        <div>
            <span class="section-eyebrow">Guest Favourites</span>
            <h2 class="section-heading mb-1"><i class="bi bi-fire text-orange me-2"></i> Best-Selling Biryani Items</h2>
            <p class="text-muted small mb-0">Our highest-rated biryanis ordered across the city every day</p>
        </div>
        <a href="customer/menu.php" class="btn btn-outline-custom mt-2 mt-md-0">View All Dishes <i class="bi bi-arrow-right ms-1"></i></a>
    </div>

    <div class="row g-4">
        <?php foreach ($bestSellers as $item): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card custom-card h-100">
                    <div class="menu-card-img-wrap">
                        <img src="<?php echo htmlspecialchars(resolveMenuImage($item['image_url'])); ?>"
                             class="menu-card-img"
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             onerror="this.src='assets/images/biryani-placeholder.svg'">
                        <span class="position-absolute top-0 start-0 badge bg-warning text-dark m-2 fw-bold">
                            <i class="bi bi-trophy-fill me-1"></i> Best Seller
                        </span>
                        <span class="position-absolute top-0 end-0 badge bg-dark m-2 px-2 py-1 opacity-90">
                            <?php echo htmlspecialchars($item['category']); ?>
                        </span>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="font-serif card-title fw-bold mb-2"><?php echo htmlspecialchars($item['name']); ?></h5>
                        <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars($item['description']); ?></p>
                        <div class="d-flex justify-content-between align-items-center mb-3 pt-2 border-top">
                            <span class="price-tag"><?php echo formatCurrency($item['price']); ?></span>
                            <?php if (isLoggedIn()): ?>
                                <div class="qty-stepper">
                                    <button type="button" class="qty-btn-minus" aria-label="Decrease quantity">-</button>
                                    <input type="number" class="item-qty-input" value="1" min="1" max="25" aria-label="Quantity">
                                    <button type="button" class="qty-btn-plus" aria-label="Increase quantity">+</button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if (isLoggedIn()): ?>
                            <button type="button"
                                    class="btn btn-primary-custom w-100 add-to-cart-btn"
                                    data-id="<?php echo $item['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                    data-price="<?php echo $item['price']; ?>"
                                    data-cart-url="customer/cart.php?action=add">
                                <i class="bi bi-bag-plus-fill me-1"></i> Add to Cart
                            </button>
                        <?php else: ?>
                            <a href="login.php?redirect=customer/menu.php" class="btn btn-outline-custom w-100">
                                <i class="bi bi-lock-fill me-1"></i> Login to Order
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Customer Reviews -->
<section id="reviews" class="container my-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
        <div>
            <span class="section-eyebrow">Testimonials</span>
            <h2 class="section-heading mb-1"><i class="bi bi-chat-heart-fill text-orange me-2"></i> Customer Reviews</h2>
            <p class="text-muted small mb-0">What our diners say about the aroma, portions, and speed</p>
        </div>
        <button class="btn btn-gold btn-sm mt-2 mt-md-0" data-bs-toggle="modal" data-bs-target="#reviewModal">
            <i class="bi bi-pencil-square me-1"></i> Write a Review
        </button>
    </div>

    <div class="row g-4">
        <?php foreach ($reviews as $rev): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card custom-card review-quote-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="text-warning">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi bi-star<?php echo $s <= intval($rev['rating']) ? '-fill' : ''; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <small class="text-muted"><?php echo formatDateTime($rev['created_at']); ?></small>
                    </div>
                    <p class="small flex-grow-1 mb-3 fst-italic">"<?php echo htmlspecialchars($rev['comment']); ?>"</p>
                    <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                        <strong class="small"><?php echo htmlspecialchars($rev['customer_name']); ?></strong>
                        <?php if (!empty($rev['dish_name'])): ?>
                            <span class="badge bg-light text-dark border small"><?php echo htmlspecialchars($rev['dish_name']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Royal Dining Ambience & Contact Information -->
<section id="contact" class="container my-5">
    <div class="card custom-card page-ambience-banner p-4 p-md-5 border-warning">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <span class="badge bg-warning text-dark fw-bold mb-2">ROYAL DINING AMBIENCE &amp; CONTACT</span>
                <h2 class="font-serif fw-bold text-gold mb-3">Visit or Order from <?php echo RESTAURANT_NAME; ?></h2>
                <p class="text-white-50 mb-4">
                    Whether you're dining under warm brass lanterns or ordering a steaming family bucket home, every handi is sealed fresh to order.
                </p>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 glass-pill h-100">
                            <small class="text-gold fw-bold d-block mb-1"><i class="bi bi-geo-alt-fill me-1"></i> Restaurant Address</small>
                            <span class="small"><?php echo RESTAURANT_ADDRESS; ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 glass-pill h-100">
                            <small class="text-gold fw-bold d-block mb-1"><i class="bi bi-telephone-fill me-1"></i> Order Hotline</small>
                            <span class="small d-block"><?php echo RESTAURANT_PHONE; ?></span>
                            <small class="text-white-50"><?php echo RESTAURANT_EMAIL; ?></small>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 glass-pill h-100">
                            <small class="text-gold fw-bold d-block mb-1"><i class="bi bi-clock-fill me-1"></i> Opening Hours</small>
                            <span class="small">Mon – Sun: 11:00 AM – 11:30 PM</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 glass-pill h-100">
                            <small class="text-gold fw-bold d-block mb-1"><i class="bi bi-qr-code-scan me-1"></i> Instant Payments</small>
                            <span class="small">Google Pay (GPay), UPI Apps &amp; COD</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="customer/menu.php" class="btn btn-primary-custom btn-lg px-4 fw-bold">
                        <i class="bi bi-bag-check-fill me-2"></i> Order Delivery
                    </a>
                    <a href="customer/menu.php?mode=prebook" class="btn btn-gold btn-lg px-4 fw-bold">
                        <i class="bi bi-calendar2-check-fill me-2"></i> Pre-Book Dine-In Table
                    </a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <img src="assets/images/ambience-dining.svg" alt="Royal Biryani Palace Dining Ambience" class="img-fluid rounded-4 shadow-lg border border-warning border-opacity-50">
            </div>
        </div>
    </div>
</section>

<!-- Write a Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="index.php" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="submit_review">
            <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
            <div class="modal-header bg-brown-dark text-white">
                <h5 class="modal-title font-serif fw-bold"><i class="bi bi-star-fill text-gold me-2"></i> Share Your Experience</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Your Name *</label>
                    <input type="text" name="customer_name" class="form-control" required value="<?php echo htmlspecialchars(currentUser()['name'] ?? ''); ?>" placeholder="Enter your name">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Dish Ordered</label>
                    <select name="dish_name" class="form-select">
                        <?php foreach ($allMenuNames as $dName): ?>
                            <option value="<?php echo htmlspecialchars($dName); ?>"><?php echo htmlspecialchars($dName); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Rating *</label>
                    <select name="rating" class="form-select" required>
                        <option value="5">5 Stars - Exceptional!</option>
                        <option value="4">4 Stars - Very Good</option>
                        <option value="3">3 Stars - Good</option>
                        <option value="2">2 Stars - Fair</option>
                        <option value="1">1 Star - Needs Improvement</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Your Review *</label>
                    <textarea name="comment" class="form-control" rows="3" required placeholder="Tell us what you loved about the biryani..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom">Submit Review</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
