<!-- Footer -->
<footer class="footer bg-dark text-white pt-5 pb-3 mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="bg-gradient-orange p-2 rounded-3 text-white">
                        <i class="fa-solid fa-train-tram"></i>
                    </div>
                    <span class="fs-4 fw-bold text-white">Rail<span class="text-orange">Ease</span></span>
                </div>
                <p class="text-secondary small">
                    Next-Generation Indian Railway Reservation System built with modern architecture. Features automated ticket booking, instant dynamic UPI QR payment, authentic 10-digit PNR tracking and dual-role passenger/railway employee management.
                </p>
                <div class="d-flex gap-3 text-secondary mt-3">
                    <a href="#" class="text-light fs-5"><i class="fa-brands fa-x-twitter"></i></a>
                    <a href="#" class="text-light fs-5"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" class="text-light fs-5"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="text-light fs-5"><i class="fa-brands fa-linkedin"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="fw-bold text-warning mb-3">Quick Links</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 text-secondary">
                    <li><a href="<?= BASE_URL ?>/index.php" class="text-secondary text-decoration-none hover-white">Search Trains</a></li>
                    <li><a href="<?= BASE_URL ?>/pnr.php" class="text-secondary text-decoration-none hover-white">Check PNR Status</a></li>
                    <li><a href="<?= BASE_URL ?>/live-status.php" class="text-secondary text-decoration-none hover-white">Live Train Running Status</a></li>
                    <li><a href="<?= BASE_URL ?>/support.php" class="text-secondary text-decoration-none hover-white">RailMadad Customer Support</a></li>
                    <li><a href="<?= BASE_URL ?>/my-bookings.php" class="text-secondary text-decoration-none hover-white">My Bookings</a></li>
                    <li><a href="<?= BASE_URL ?>/login.php" class="text-secondary text-decoration-none hover-white">Passenger Login</a></li>
                    <li><a href="<?= BASE_URL ?>/admin/login.php" class="text-secondary text-decoration-none hover-white">Railway Employee Portal</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="fw-bold text-warning mb-3">Popular Routes</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 text-secondary">
                    <li>New Delhi <i class="fa-solid fa-arrow-right text-xs"></i> Kanpur Central</li>
                    <li>New Delhi <i class="fa-solid fa-arrow-right text-xs"></i> Varanasi Junction</li>
                    <li>New Delhi <i class="fa-solid fa-arrow-right text-xs"></i> Howrah Junction</li>
                    <li>New Delhi <i class="fa-solid fa-arrow-right text-xs"></i> Mumbai Central</li>
                    <li>New Delhi <i class="fa-solid fa-arrow-right text-xs"></i> Gorakhpur Junction</li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="fw-bold text-warning mb-3">Secure Indian Payments</h6>
                <p class="text-secondary small mb-2">Accepting All Real UPI Apps, QR Scanner & NetBanking.</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge bg-secondary px-2 py-1"><i class="fa-solid fa-qrcode text-warning me-1"></i> BHIM UPI</span>
                    <span class="badge bg-secondary px-2 py-1"><i class="fa-brands fa-google-pay text-info me-1"></i> GPay</span>
                    <span class="badge bg-secondary px-2 py-1"><i class="fa-solid fa-mobile-screen-button text-success me-1"></i> PhonePe</span>
                    <span class="badge bg-secondary px-2 py-1"><i class="fa-solid fa-wallet text-primary me-1"></i> Paytm</span>
                </div>
                <div class="bg-navy p-2 rounded text-xs border border-secondary text-secondary">
                    <i class="fa-solid fa-shield-halved text-success me-1"></i> 256-Bit SSL Encrypted & Verified Booking Engine
                </div>
            </div>
        </div>

        <hr class="border-secondary my-4">

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center text-secondary small">
            <div>
                © <?= date('Y') ?> RailEase. CSE56D PHP-MySQL Project & Live Portal.
            </div>
            <div class="mt-2 mt-md-0">
                Developed by <strong class="text-warning">Ankit &amp; Raaj</strong> | Powered by PHP 8 &amp; MySQL
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
