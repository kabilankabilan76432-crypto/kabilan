<?php
// Royal Biryani Palace (BiryaniTrack) - Shopping Cart, Delivery & Coupon Engine
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Menu.php';
require_once __DIR__ . '/../models/Offer.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle AJAX Cart Actions (add, update, remove) - requires logged-in user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = 'customer/menu.php';
        echo json_encode([
            'success'       => false,
            'require_login' => true,
            'login_url'     => getAppUrl() . '/login.php?redirect=customer/menu.php',
            'message'       => 'Please sign in to your customer account to order food.'
        ]);
        exit;
    }
    $action = $_GET['action'];

    if ($action === 'add') {
        $itemId = intval($_POST['item_id'] ?? 0);
        $qty    = max(1, min(25, intval($_POST['quantity'] ?? 1)));

        if ($itemId > 0) {
            // Always verify authoritative item name & price from DB
            $menuItem = Menu::findById($itemId);
            if (!$menuItem || $menuItem['status'] !== 'active' || !$menuItem['is_available']) {
                echo json_encode(['success' => false, 'message' => 'This dish is currently unavailable.']);
                exit;
            }

            if (isset($_SESSION['cart'][$itemId])) {
                $_SESSION['cart'][$itemId]['quantity'] += $qty;
            } else {
                $_SESSION['cart'][$itemId] = [
                    'id'       => $itemId,
                    'name'     => $menuItem['name'],
                    'price'    => (float)$menuItem['price'],
                    'image'    => $menuItem['image_url'],
                    'quantity' => $qty
                ];
            }
            $totalCount = array_sum(array_column($_SESSION['cart'], 'quantity'));
            echo json_encode(['success' => true, 'totalCount' => $totalCount]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Invalid item.']);
        exit;
    }

    if ($action === 'update') {
        $itemId = intval($_POST['item_id'] ?? 0);
        $qty    = intval($_POST['quantity'] ?? 1);
        if ($itemId > 0 && isset($_SESSION['cart'][$itemId])) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$itemId]);
            } else {
                $_SESSION['cart'][$itemId]['quantity'] = min(25, $qty);
            }
            echo json_encode(['success' => true]);
            exit;
        }
    }

    if ($action === 'remove') {
        $itemId = intval($_POST['item_id'] ?? 0);
        if (isset($_SESSION['cart'][$itemId])) {
            unset($_SESSION['cart'][$itemId]);
        }
        echo json_encode(['success' => true]);
        exit;
    }
}

// Only logged-in customers can view/use cart and place orders
requireCustomerLogin('customer/cart.php');

// Handle Coupon Apply / Remove / Clear Cart POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['action'])) {
    $formAction = $_POST['form_action'] ?? '';
    if ($formAction === 'apply_coupon') {
        $code = strtoupper(trim($_POST['coupon_code'] ?? ''));
        $sub = 0;
        foreach ($_SESSION['cart'] as $it) {
            $sub += floatval($it['price']) * intval($it['quantity']);
        }
        $check = Offer::validateCoupon($code, $sub);
        if ($check['valid']) {
            $_SESSION['applied_coupon'] = $code;
            setFlash('success', $check['message']);
        } else {
            unset($_SESSION['applied_coupon']);
            setFlash('danger', $check['message']);
        }
        header('Location: cart.php');
        exit;
    }

    if ($formAction === 'remove_coupon') {
        unset($_SESSION['applied_coupon']);
        setFlash('info', 'Coupon removed.');
        header('Location: cart.php');
        exit;
    }

    if ($formAction === 'clear_cart') {
        $_SESSION['cart'] = [];
        unset($_SESSION['applied_coupon']);
        setFlash('info', 'Shopping cart cleared.');
        header('Location: cart.php');
        exit;
    }

    if ($formAction === 'set_order_type') {
        $chosenType = ($_POST['order_type'] ?? '') === 'Dine-In Pre-Booking' ? 'Dine-In Pre-Booking' : 'Delivery';
        $_SESSION['order_type'] = $chosenType;
        setFlash('info', $chosenType === 'Dine-In Pre-Booking'
            ? 'Switched to Hotel Dine-In Pre-Booking (₹0 delivery fee)!'
            : 'Switched to Home Delivery.');
        header('Location: cart.php');
        exit;
    }
}

$orderType = $_SESSION['order_type'] ?? 'Delivery';

$pageTitle = 'Shopping Cart - Royal Biryani Palace';
require_once __DIR__ . '/../includes/header.php';

$cart = $_SESSION['cart'];
$subtotal = 0.0;
foreach ($cart as $item) {
    $subtotal += floatval($item['price']) * intval($item['quantity']);
}

$appliedCoupon = $_SESSION['applied_coupon'] ?? '';
$discountAmount = 0.0;
$couponNote = '';
if (!empty($appliedCoupon) && $subtotal > 0) {
    $couponCheck = Offer::validateCoupon($appliedCoupon, $subtotal);
    if ($couponCheck['valid']) {
        $discountAmount = $couponCheck['discount'];
        $couponNote = $couponCheck['offer']['title'];
    } else {
        unset($_SESSION['applied_coupon']);
        $appliedCoupon = '';
    }
}

$taxableSubtotal = max(0, $subtotal - $discountAmount);
$tax = round($taxableSubtotal * 0.05, 2);
$deliveryCharge = calculateDeliveryCharge($subtotal, $orderType);
$total = round($taxableSubtotal + $tax + $deliveryCharge, 2);
$availableOffers = Offer::getAllOffers(true);
$amountForFreeDelivery = ($orderType === 'Dine-In Pre-Booking') ? 0 : max(0, FREE_DELIVERY_THRESHOLD - $subtotal);
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-cart-check-fill text-orange me-2"></i> Your Shopping Cart</h2>
            <p class="text-muted small mb-0">Adjust quantities, apply discount coupons, and review delivery charges</p>
        </div>
        <?php if (!empty($cart)): ?>
            <form method="POST" action="cart.php" class="mt-2 mt-md-0" onsubmit="return confirm('Clear all items from cart?');">
                <input type="hidden" name="form_action" value="clear_cart">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Clear Cart</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!empty($cart)): ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <?php if ($orderType === 'Dine-In Pre-Booking'): ?>
                    <div class="alert alert-info border-warning mb-3" style="background: rgba(212, 175, 55, 0.14); color: #FAF2E6;">
                        <i class="bi bi-calendar2-check-fill text-gold me-2"></i>
                        <strong>Hotel Dine-In Pre-Booking:</strong> ₹0 Delivery Fee! Choose your arrival date, time &amp; table on the next step.
                    </div>
                <?php elseif ($amountForFreeDelivery > 0): ?>
                    <div class="alert alert-warning border-warning d-flex align-items-center justify-content-between mb-3">
                        <span><i class="bi bi-truck me-2"></i>Add <strong><?php echo formatCurrency($amountForFreeDelivery); ?></strong> more to unlock <strong>FREE Delivery</strong>!</span>
                        <a href="menu.php" class="btn btn-sm btn-outline-dark fw-bold">Add Items</a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success border-success mb-3">
                        <i class="bi bi-patch-check-fill me-2"></i> Yay! You unlocked <strong>FREE Delivery</strong> on this order!
                    </div>
                <?php endif; ?>

                <div class="card custom-card shadow-sm mb-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="ps-4">Dish</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                        <th class="pe-4 text-end">Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cart as $item):
                                        $itemSubtotal = floatval($item['price']) * intval($item['quantity']);
                                    ?>
                                        <tr>
                                            <td class="ps-4 fw-bold"><?php echo htmlspecialchars($item['name']); ?></td>
                                            <td><?php echo formatCurrency($item['price']); ?></td>
                                            <td>
                                                <div class="qty-stepper">
                                                    <button type="button" class="cart-dec-btn" data-id="<?php echo $item['id']; ?>" data-qty="<?php echo $item['quantity']; ?>">-</button>
                                                    <input type="number" class="cart-qty-input" value="<?php echo $item['quantity']; ?>" min="1" max="25" data-id="<?php echo $item['id']; ?>">
                                                    <button type="button" class="cart-inc-btn" data-id="<?php echo $item['id']; ?>" data-qty="<?php echo $item['quantity']; ?>">+</button>
                                                </div>
                                            </td>
                                            <td class="fw-bold text-orange"><?php echo formatCurrency($itemSubtotal); ?></td>
                                            <td class="pe-4 text-end">
                                                <button class="btn btn-sm btn-outline-danger remove-cart-btn" data-id="<?php echo $item['id']; ?>" title="Remove Item">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <a href="menu.php" class="btn btn-outline-custom"><i class="bi bi-arrow-left me-1"></i> Add More Items</a>
            </div>

            <div class="col-lg-4">
                <!-- Order Mode Selector: Delivery vs Hotel Dine-In Pre-Booking -->
                <div class="card custom-card shadow-sm mb-3">
                    <div class="card-header bg-brown-dark text-white p-3 fw-bold">
                        <i class="bi bi-calendar2-check text-gold me-2"></i> Order Mode
                    </div>
                    <div class="card-body p-3">
                        <form method="POST" action="cart.php" class="d-grid gap-2">
                            <input type="hidden" name="form_action" value="set_order_type">
                            <button type="submit" name="order_type" value="Delivery" class="btn btn-sm <?php echo $orderType === 'Delivery' ? 'btn-primary-custom' : 'btn-outline-secondary'; ?> text-start">
                                <i class="bi bi-truck me-2"></i> Home Delivery (₹40, Free ₹599+)
                            </button>
                            <button type="submit" name="order_type" value="Dine-In Pre-Booking" class="btn btn-sm <?php echo $orderType === 'Dine-In Pre-Booking' ? 'btn-gold' : 'btn-outline-warning'; ?> text-start fw-bold">
                                <i class="bi bi-cup-hot-fill me-2"></i> Pre-Book &amp; Dine at Hotel (₹0 Fee)
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Coupon Box -->
                <div class="card custom-card shadow-sm mb-3">
                    <div class="card-header bg-brown-dark text-white p-3 fw-bold">
                        <i class="bi bi-ticket-perforated-fill text-gold me-2"></i> Apply Discount Coupon
                    </div>
                    <div class="card-body p-3">
                        <?php if (!empty($appliedCoupon)): ?>
                            <div class="d-flex justify-content-between align-items-center p-2 rounded bg-success bg-opacity-10 border border-success mb-2">
                                <div>
                                    <span class="badge bg-success"><?php echo htmlspecialchars($appliedCoupon); ?></span>
                                    <small class="d-block text-success fw-semibold mt-1">Saved <?php echo formatCurrency($discountAmount); ?></small>
                                </div>
                                <form method="POST" action="cart.php">
                                    <input type="hidden" name="form_action" value="remove_coupon">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="cart.php" class="input-group mb-2">
                                <input type="hidden" name="form_action" value="apply_coupon">
                                <input type="text" name="coupon_code" class="form-control text-uppercase" placeholder="Enter coupon code" required>
                                <button type="submit" class="btn btn-gold fw-bold">Apply</button>
                            </form>
                        <?php endif; ?>

                        <?php if (!empty($availableOffers)): ?>
                            <small class="text-muted d-block fw-semibold mt-2 mb-1">Available Offers (click to apply):</small>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($availableOffers as $av): ?>
                                    <form method="POST" action="cart.php" class="d-inline">
                                        <input type="hidden" name="form_action" value="apply_coupon">
                                        <input type="hidden" name="coupon_code" value="<?php echo htmlspecialchars($av['code']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="<?php echo htmlspecialchars($av['description']); ?>">
                                            <strong><?php echo htmlspecialchars($av['code']); ?></strong>
                                        </button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="card custom-card shadow-lg">
                    <div class="card-header bg-brand-black text-white p-3 fw-bold fs-5">
                        Order Summary
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Item Subtotal</span>
                            <span class="fw-semibold"><?php echo formatCurrency($subtotal); ?></span>
                        </div>
                        <?php if ($discountAmount > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Coupon Discount (<?php echo htmlspecialchars($appliedCoupon); ?>)</span>
                                <span class="fw-bold">-<?php echo formatCurrency($discountAmount); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">GST Tax (5%)</span>
                            <span class="fw-semibold"><?php echo formatCurrency($tax); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Delivery Charge</span>
                            <?php if ($deliveryCharge == 0): ?>
                                <span class="fw-bold text-success">FREE</span>
                            <?php else: ?>
                                <span class="fw-semibold"><?php echo formatCurrency($deliveryCharge); ?></span>
                            <?php endif; ?>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4 fs-4 fw-bold">
                            <span>Final Total</span>
                            <span class="text-orange"><?php echo formatCurrency($total); ?></span>
                        </div>

                        <a href="checkout.php" class="btn btn-primary-custom w-100 py-3 fs-6 fw-bold shadow">
                            Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="bi bi-cart-x fs-1 text-muted"></i>
            <h4 class="fw-bold mt-3">Your Cart is Empty</h4>
            <p class="text-muted mb-4">Add your favourite Chicken, Mutton, or Bucket Biryani to get started.</p>
            <a href="menu.php" class="btn btn-primary-custom px-4 py-2"><i class="bi bi-journal-text me-1"></i> Browse Menu</a>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function updateCartQty(id, qty) {
        fetch('cart.php?action=update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `item_id=${encodeURIComponent(id)}&quantity=${encodeURIComponent(qty)}`
        }).then(() => window.location.reload());
    }

    document.querySelectorAll('.cart-qty-input').forEach(input => {
        input.addEventListener('change', function() {
            updateCartQty(this.dataset.id, this.value);
        });
    });

    document.querySelectorAll('.cart-inc-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            updateCartQty(this.dataset.id, parseInt(this.dataset.qty, 10) + 1);
        });
    });

    document.querySelectorAll('.cart-dec-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            updateCartQty(this.dataset.id, Math.max(0, parseInt(this.dataset.qty, 10) - 1));
        });
    });

    document.querySelectorAll('.remove-cart-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            fetch('cart.php?action=remove', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `item_id=${encodeURIComponent(this.dataset.id)}`
            }).then(() => window.location.reload());
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
