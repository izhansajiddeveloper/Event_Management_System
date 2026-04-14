<!-- Footer -->
<footer class="bg-dark text-white mt-5 py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-3">
                <h5 class="fw-bold">
                    <i class="fas fa-calendar-alt me-2"></i>EventHub
                </h5>
                <p class="text-white-50">Your one-stop platform for discovering and managing amazing events. Create, book, and experience unforgettable moments.</p>
                <div class="mt-3">
                    <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>

            <div class="col-md-2 mb-3">
                <h6 class="fw-bold">Quick Links</h6>
                <ul class="list-unstyled">
                    <li><a href="<?php echo BASE_URL; ?>" class="text-white-50 text-decoration-none">Home</a></li>
                    <li><a href="<?php echo BASE_URL; ?>user/events.php" class="text-white-50 text-decoration-none">Events</a></li>
                    <li><a href="#" class="text-white-50 text-decoration-none">About Us</a></li>
                    <li><a href="#" class="text-white-50 text-decoration-none">Contact</a></li>
                </ul>
            </div>

            <div class="col-md-3 mb-3">
                <h6 class="fw-bold">Support</h6>
                <ul class="list-unstyled">
                    <li><a href="#" class="text-white-50 text-decoration-none">Help Center</a></li>
                    <li><a href="#" class="text-white-50 text-decoration-none">Terms of Service</a></li>
                    <li><a href="#" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                    <li><a href="#" class="text-white-50 text-decoration-none">Refund Policy</a></li>
                </ul>
            </div>

            <div class="col-md-3 mb-3">
                <h6 class="fw-bold">Newsletter</h6>
                <p class="text-white-50 small">Subscribe to get updates on latest events</p>
                <div class="input-group">
                    <input type="email" class="form-control form-control-sm" placeholder="Your email">
                    <button class="btn btn-sm btn-gradient" type="button">Subscribe</button>
                </div>
            </div>
        </div>

        <hr class="bg-secondary mt-3">
        <div class="text-center text-white-50 small">
            &copy; <?php echo date('Y'); ?> EventHub. All rights reserved. | Designed with <i class="fas fa-heart text-danger"></i> for Event Lovers
        </div>
    </div>
</footer>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script>
    // Add active class to current nav item
    document.addEventListener('DOMContentLoaded', function() {
        const currentLocation = window.location.pathname;
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            if (link.getAttribute('href') === currentLocation.split('/').pop()) {
                link.classList.add('active');
            }
        });
    });
</script>
</body>

</html>