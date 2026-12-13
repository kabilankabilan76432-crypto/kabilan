<?php
// Royal Biryani Palace (BiryaniTrack) - Global Footer Component
$appUrl = getAppUrl();
?>
<footer class="bg-brand-black text-white mt-auto pt-5 pb-4 border-top border-warning border-opacity-50">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <div class="col-lg-4">
                <h5 class="fw-bold mb-2 text-gold"><i class="bi bi-fire text-orange me-2"></i> <?php echo RESTAURANT_NAME; ?></h5>
                <p class="text-white-50 small mb-2">
                    Authentic Hyderabadi Dum Biryani slow-cooked in sealed handi pots with saffron, aged basmati rice, and hand-ground spices.
                </p>
                <p class="text-white-50 small mb-0">
                    <i class="bi bi-clock me-1 text-gold"></i> Open Daily: 11:00 AM – 11:30 PM
                </p>
            </div>
            <div class="col-sm-6 col-lg-4">
                <h6 class="fw-bold text-gold mb-3">Quick Navigation</h6>
                <div class="row row-cols-2 g-2 small">
                    <div class="col"><a href="<?php echo $appUrl; ?>/index.php" class="text-white-50 text-decoration-none">Home</a></div>
                    <div class="col"><a href="<?php echo $appUrl; ?>/customer/menu.php" class="text-white-50 text-decoration-none">Food Menu</a></div>
                    <div class="col"><a href="<?php echo $appUrl; ?>/customer/cart.php" class="text-white-50 text-decoration-none">Shopping Cart</a></div>
                    <div class="col"><a href="<?php echo $appUrl; ?>/customer/track.php" class="text-white-50 text-decoration-none">Track Order</a></div>
                    <div class="col"><a href="<?php echo $appUrl; ?>/login.php" class="text-white-50 text-decoration-none">Customer Login</a></div>
                    <div class="col"><a href="<?php echo $appUrl; ?>/admin/login.php" class="text-gold text-decoration-none fw-semibold">Staff / Admin Login</a></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <h6 class="fw-bold text-gold mb-3">Contact Us</h6>
                <p class="text-white-50 small mb-1"><i class="bi bi-geo-alt-fill text-orange me-2"></i><?php echo RESTAURANT_ADDRESS; ?></p>
                <p class="text-white-50 small mb-1"><i class="bi bi-telephone-fill text-orange me-2"></i><?php echo RESTAURANT_PHONE; ?></p>
                <p class="text-white-50 small mb-0"><i class="bi bi-envelope-fill text-orange me-2"></i><?php echo RESTAURANT_EMAIL; ?></p>
            </div>
        </div>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 small text-white-50">
            <span>&copy; <?php echo date('Y'); ?> <?php echo RESTAURANT_NAME; ?>. All Rights Reserved.</span>
            <span>Secure GPay / UPI &amp; Cash on Delivery Ordering</span>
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
