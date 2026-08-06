<?php
// BiryaniTrack - Customer Relationship Management (CRM)
$pageTitle = 'Customer Directory - BiryaniTrack Admin';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Customer.php';

requireAdmin();

$searchQuery = $_GET['search'] ?? '';
$customers = Customer::getAllCustomers($searchQuery);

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
                    <h2 class="fw-bold mb-1"><i class="bi bi-people text-warning me-2"></i> Customer Relationship Directory</h2>
                    <p class="text-muted small mb-0">View registered customers, lifetime purchases, and last order dates</p>
                </div>
                <div>
                    <input type="text" id="tableSearchInput" class="form-control form-control-sm" placeholder="Search customer name/phone...">
                </div>
            </div>

            <div class="card custom-card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 searchable-table">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-4">Customer Name</th>
                                    <th>Email Address</th>
                                    <th>Phone Number</th>
                                    <th>Delivery Address</th>
                                    <th>Lifetime Spend</th>
                                    <th class="pe-4">Last Order Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $c): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-dark"><?php echo htmlspecialchars($c['name']); ?></td>
                                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                                        <td class="fw-semibold text-primary"><?php echo htmlspecialchars($c['phone']); ?></td>
                                        <td><small class="text-muted"><?php echo htmlspecialchars($c['address']); ?></small></td>
                                        <td class="fw-bold text-warning"><?php echo formatCurrency($c['total_purchases']); ?></td>
                                        <td class="pe-4"><small><?php echo formatDateTime($c['last_order_date']); ?></small></td>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
