<?php
// BiryaniTrack - Cart Handler & Cart View Page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Menu.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Process AJAX Cart Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    if ($action === 'add') {
        $itemId = intval($_POST['item_id'] ?? 0);
        $name   = trim($_POST['name'] ?? '');
        $price  = floatval($_POST['price'] ?? 0);

        if ($itemId > 0) {
            if (isset($_SESSION['cart'][$itemId])) {
                $_SESSION['cart'][$itemId]['quantity'] += 1;
            } else {
                $_SESSION['cart'][$itemId] = [
                    'id'       => $itemId,
                    'name'     => $name,
                    'price'    => $price,
                    'quantity' => 1
                ];
            }
            $totalCount = array_sum(array_column($_SESSION['cart'], 'quantity'));
            echo json_encode(['success' => true, 'totalCount' => $totalCount]);
            exit;
        }
    }

    if ($action === 'update') {
        $itemId = intval($_POST['item_id'] ?? 0);
        $qty    = intval($_POST['quantity'] ?? 1);
        if ($itemId > 0 && isset($_SESSION['cart'][$itemId])) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$itemId]);
            } else {
                $_SESSION['cart'][$itemId]['quantity'] = $qty;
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

$pageTitle = 'Your Order Cart - BiryaniTrack';
require_once __DIR__ . '/../includes/header.php';

$cart = $_SESSION['cart'];
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += floatval($item['price']) * intval($item['quantity']);
}
$tax = $subtotal * 0.05;
$total = $subtotal + $tax;
?>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold"><i class="bi bi-cart-check text-warning me-2"></i> Review Your Order</h2>
        <p class="text-muted small">Items in your cart ready for kitchen preparation</p>
    </div>

    <?php if (!empty($cart)): ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card custom-card shadow-sm mb-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="ps-4">Item Details</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                        <th class="pe-4 text-end">Action</th>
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
                                                <input type="number" class="form-control form-control-sm cart-qty-input" style="width: 70px;" value="<?php echo $item['quantity']; ?>" min="1" data-id="<?php echo $item['id']; ?>">
                                            </td>
                                            <td class="fw-bold text-warning"><?php echo formatCurrency($itemSubtotal); ?></td>
                                            <td class="pe-4 text-end">
                                                <button class="btn btn-sm btn-outline-danger remove-cart-btn" data-id="<?php echo $item['id']; ?>">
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
                <a href="menu.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Add More Items</a>
            </div>

            <div class="col-lg-4">
                <div class="card custom-card shadow-lg">
                    <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                        Order Summary
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold"><?php echo formatCurrency($subtotal); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">GST Tax (5%)</span>
                            <span class="fw-semibold"><?php echo formatCurrency($tax); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4 fs-4 fw-bold">
                            <span>Total Payable</span>
                            <span class="text-warning"><?php echo formatCurrency($total); ?></span>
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
            <p class="text-muted mb-4">You haven't added any Biryani items to your order cart yet.</p>
            <a href="menu.php" class="btn btn-primary-custom px-4 py-2"><i class="bi bi-journal-text me-1"></i> Explore Menu</a>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.cart-qty-input').forEach(input => {
        input.addEventListener('change', function() {
            const id = this.dataset.id;
            const qty = this.value;
            fetch('cart.php?action=update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `item_id=${id}&quantity=${qty}`
            }).then(() => window.location.reload());
        });
    });

    document.querySelectorAll('.remove-cart-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            fetch('cart.php?action=remove', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `item_id=${id}`
            }).then(() => window.location.reload());
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
