<?php
// BiryaniTrack - Global Footer Component
$appUrl = getAppUrl();
?>
<footer class="bg-dark text-white mt-auto py-4 border-top border-secondary">
    <div class="container text-center text-md-start">
        <div class="row align-items-center">
            <div class="col-md-6 mb-3 mb-md-0">
                <h5 class="fw-bold mb-1"><i class="bi bi-fire text-warning me-2"></i> BiryaniTrack</h5>
                <p class="text-muted small mb-0">
                    Real-Time Biryani Order Management & Recipe Inventory Deduction Engine.<br>
                    Promoting <strong>SDG 12: Responsible Consumption and Production</strong> by minimizing food wastage.
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="text-muted small mb-1">&copy; <?php echo date('Y'); ?> BiryaniTrack System. All Rights Reserved.</p>
                <div class="d-flex justify-content-md-end gap-3 small">
                    <a href="<?php echo $appUrl; ?>/index.php" class="text-muted text-decoration-none">Home</a>
                    <a href="<?php echo $appUrl; ?>/customer/menu.php" class="text-muted text-decoration-none">Menu</a>
                    <a href="<?php echo $appUrl; ?>/customer/track.php" class="text-muted text-decoration-none">Track Order</a>
                    <a href="<?php echo $appUrl; ?>/login.php" class="text-muted text-decoration-none">Staff Login</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS & Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?php echo $appUrl; ?>/assets/js/main.js"></script>
<script src="<?php echo $appUrl; ?>/assets/js/charts.js"></script>

</body>
</html>
