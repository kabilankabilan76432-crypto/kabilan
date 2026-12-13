<?php
// Royal Biryani Palace (BiryaniTrack) - Admin Special Offers & Discount Coupons Manager
$pageTitle = 'Offers & Coupons - Royal Biryani Palace Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Offer.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_offer') {
        $code        = strtoupper(trim($_POST['code'] ?? ''));
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $dtype       = $_POST['discount_type'] ?? 'flat';
        $dval        = floatval($_POST['discount_value'] ?? 0);
        $minOrder    = floatval($_POST['min_order_amount'] ?? 0);
        $maxDiscount = floatval($_POST['max_discount'] ?? 0);
        $validUntil  = trim($_POST['valid_until'] ?? '');
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;

        if (!empty($code) && !empty($title) && $dval > 0) {
            try {
                Offer::create($code, $title, $description, $dtype, $dval, $minOrder, $maxDiscount, $validUntil, $isActive, $isFeatured);
                setFlash('success', "Coupon '{$code}' created successfully!");
            } catch (Exception $e) {
                setFlash('danger', "Coupon code '{$code}' already exists.");
            }
        } else {
            setFlash('danger', 'Please fill in Coupon Code, Title, and Discount Value.');
        }
    }

    if ($action === 'edit_offer') {
        $id          = intval($_POST['offer_id'] ?? 0);
        $code        = strtoupper(trim($_POST['code'] ?? ''));
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $dtype       = $_POST['discount_type'] ?? 'flat';
        $dval        = floatval($_POST['discount_value'] ?? 0);
        $minOrder    = floatval($_POST['min_order_amount'] ?? 0);
        $maxDiscount = floatval($_POST['max_discount'] ?? 0);
        $validUntil  = trim($_POST['valid_until'] ?? '');
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;

        if ($id > 0 && !empty($code) && !empty($title) && $dval > 0) {
            Offer::update($id, $code, $title, $description, $dtype, $dval, $minOrder, $maxDiscount, $validUntil, $isActive, $isFeatured);
            setFlash('success', "Offer '{$code}' updated.");
        }
    }

    if ($action === 'toggle_offer') {
        $id = intval($_POST['offer_id'] ?? 0);
        if ($id > 0) {
            Offer::toggleActive($id);
            setFlash('info', 'Offer status toggled.');
        }
    }

    if ($action === 'delete_offer') {
        $id = intval($_POST['offer_id'] ?? 0);
        if ($id > 0) {
            Offer::delete($id);
            setFlash('warning', 'Offer deleted.');
        }
    }

    header('Location: offers.php');
    exit;
}

$offers = Offer::getAllOffers(false);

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-tags-fill text-orange me-2"></i> Offers &amp; Discount Coupons</h2>
                    <p class="text-muted small mb-0">Create promo codes, percentage discounts, flat ₹ discounts, and homepage offers</p>
                </div>
                <button class="btn btn-primary-custom btn-sm shadow-sm mt-2 mt-md-0" data-bs-toggle="modal" data-bs-target="#addOfferModal">
                    <i class="bi bi-plus-lg me-1"></i> Create New Offer / Coupon
                </button>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Code</th>
                                    <th>Title &amp; Description</th>
                                    <th>Discount</th>
                                    <th>Min Order</th>
                                    <th>Valid Until</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($offers as $of): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="badge bg-dark text-gold fs-6 font-monospace"><?php echo htmlspecialchars($of['code']); ?></span>
                                            <?php if ($of['is_featured']): ?>
                                                <small class="d-block text-orange fw-semibold mt-1">Featured on Home</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($of['title']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($of['description']); ?></small>
                                        </td>
                                        <td class="fw-bold text-success">
                                            <?php if ($of['discount_type'] === 'percent'): ?>
                                                <?php echo intval($of['discount_value']); ?>% (Max ₹<?php echo number_format((float)$of['max_discount'], 0); ?>)
                                            <?php else: ?>
                                                Flat <?php echo formatCurrency($of['discount_value']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatCurrency($of['min_order_amount']); ?></td>
                                        <td><small><?php echo htmlspecialchars($of['valid_until'] ?: 'No Expiry'); ?></small></td>
                                        <td>
                                            <form method="POST" action="offers.php" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_offer">
                                                <input type="hidden" name="offer_id" value="<?php echo $of['id']; ?>">
                                                <button type="submit" class="btn btn-sm <?php echo $of['is_active'] ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                                    <?php echo $of['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td class="pe-4 text-end">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary edit-offer-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editOfferModal"
                                                    data-id="<?php echo $of['id']; ?>"
                                                    data-code="<?php echo htmlspecialchars($of['code'], ENT_QUOTES); ?>"
                                                    data-title="<?php echo htmlspecialchars($of['title'], ENT_QUOTES); ?>"
                                                    data-description="<?php echo htmlspecialchars($of['description'] ?? '', ENT_QUOTES); ?>"
                                                    data-dtype="<?php echo $of['discount_type']; ?>"
                                                    data-dval="<?php echo $of['discount_value']; ?>"
                                                    data-min="<?php echo $of['min_order_amount']; ?>"
                                                    data-max="<?php echo $of['max_discount']; ?>"
                                                    data-valid="<?php echo htmlspecialchars($of['valid_until'] ?? ''); ?>"
                                                    data-active="<?php echo intval($of['is_active']); ?>"
                                                    data-featured="<?php echo intval($of['is_featured']); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" action="offers.php" class="d-inline" onsubmit="return confirm('Delete this coupon?');">
                                                <input type="hidden" name="action" value="delete_offer">
                                                <input type="hidden" name="offer_id" value="<?php echo $of['id']; ?>">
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

<!-- Add Offer Modal -->
<div class="modal fade" id="addOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="offers.php" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="create_offer">
            <div class="modal-header bg-brand-black text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-tags text-gold me-2"></i> Create Discount Coupon</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Coupon Code *</label>
                        <input type="text" name="code" class="form-control text-uppercase" placeholder="FESTIVE25" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Offer Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="Festive 25% Biryani Feast" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Terms or promo message"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Discount Type</label>
                        <select name="discount_type" class="form-select">
                            <option value="flat">Flat Amount (₹)</option>
                            <option value="percent">Percentage (%)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Discount Value *</label>
                        <input type="number" step="0.01" min="1" name="discount_value" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Min Order (₹)</label>
                        <input type="number" step="0.01" min="0" name="min_order_amount" class="form-control" value="199">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Max Discount (₹)</label>
                        <input type="number" step="0.01" min="0" name="max_discount" class="form-control" value="150">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Valid Until</label>
                        <input type="date" name="valid_until" class="form-control" value="2027-12-31">
                    </div>
                    <div class="col-12 d-flex gap-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" id="addOfActive" checked>
                            <label class="form-check-label" for="addOfActive">Active</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="addOfFeat" checked>
                            <label class="form-check-label" for="addOfFeat">Show on Homepage</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom fw-bold">Create Offer</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Offer Modal -->
<div class="modal fade" id="editOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="offers.php" class="modal-content custom-card border-0">
            <input type="hidden" name="action" value="edit_offer">
            <input type="hidden" name="offer_id" id="editOfferId">
            <div class="modal-header bg-brown-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil text-gold me-2"></i> Edit Offer / Coupon</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Coupon Code *</label>
                        <input type="text" name="code" id="editOfCode" class="form-control text-uppercase" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Offer Title *</label>
                        <input type="text" name="title" id="editOfTitle" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" id="editOfDesc" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Discount Type</label>
                        <select name="discount_type" id="editOfType" class="form-select">
                            <option value="flat">Flat Amount (₹)</option>
                            <option value="percent">Percentage (%)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Discount Value *</label>
                        <input type="number" step="0.01" min="1" name="discount_value" id="editOfVal" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Min Order (₹)</label>
                        <input type="number" step="0.01" min="0" name="min_order_amount" id="editOfMin" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Max Discount (₹)</label>
                        <input type="number" step="0.01" min="0" name="max_discount" id="editOfMax" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Valid Until</label>
                        <input type="date" name="valid_until" id="editOfValid" class="form-control">
                    </div>
                    <div class="col-12 d-flex gap-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" id="editOfActive">
                            <label class="form-check-label" for="editOfActive">Active</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="editOfFeat">
                            <label class="form-check-label" for="editOfFeat">Show on Homepage</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary-custom fw-bold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.edit-offer-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editOfferId').value = this.dataset.id;
            document.getElementById('editOfCode').value = this.dataset.code;
            document.getElementById('editOfTitle').value = this.dataset.title;
            document.getElementById('editOfDesc').value = this.dataset.description;
            document.getElementById('editOfType').value = this.dataset.dtype;
            document.getElementById('editOfVal').value = this.dataset.dval;
            document.getElementById('editOfMin').value = this.dataset.min;
            document.getElementById('editOfMax').value = this.dataset.max;
            document.getElementById('editOfValid').value = this.dataset.valid;
            document.getElementById('editOfActive').checked = this.dataset.active === '1';
            document.getElementById('editOfFeat').checked = this.dataset.featured === '1';
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
