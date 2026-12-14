<!-- ================= FOOTER ================= -->
<footer class="footer">
    <div class="container">
        <div class="row gy-5">
            <!-- About -->
            <div class="col-lg-4 col-md-6">
                <h3 class="footer-logo">
                    🍰 Sweet Crumbs
                </h3>
                <p>
                    Sweet Crumbs Bakery brings freshness, happiness and unforgettable
                    flavors to every celebration. We bake with love and deliver with
                    care.
                </p>
                <!-- Newsletter -->
                <h5 class="mt-4 mb-3">Subscribe to Newsletter</h5>
                <form id="newsletter-form" class="d-flex gap-2">
                    <input type="email" id="newsletter-email" class="form-control rounded-pill px-3" placeholder="Your email" required>
                    <button type="submit" class="btn btn-pink rounded-pill px-4" style="white-space: nowrap;">Subscribe</button>
                </form>
                <div id="newsletter-msg" class="mt-2 small"></div>
            </div>
            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="categories.php">Shop</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="Admin/login.php"><i class="bi bi-shield-lock me-1"></i>Admin Portal</a></li>
                </ul>
            </div>
            <!-- Customer Service -->
            <div class="col-lg-3 col-md-6">
                <h4>Customer Service</h4>
                <ul class="footer-links">
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="feedback.php">Feedback</a></li>
                    <li><a href="privacy_policy.php">Privacy Policy</a></li>
                    <li><a href="#" data-bs-toggle="modal" data-bs-target="#deliveryModal">Check Delivery Area</a></li>
                </ul>
            </div>
            <!-- Contact -->
            <div class="col-lg-3 col-md-6">
                <h4>Contact</h4>
                <p>📍 123 Demo Street, Rajkot, Gujarat</p>
                <p>📞 +91 90000 00000</p>
                <p>✉ info@sweetcrumbs.example</p>
                <div class="social-icons mt-4">
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
        </div>
        <hr>
        <div class="copyright d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>© 2026 Sweet Crumbs Bakery | Designed & Developed by Pratik Mehta</span>
            <a href="Admin/login.php" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1" style="font-size: 0.85rem; font-weight: 500;">
                <i class="bi bi-shield-lock-fill me-1"></i> Admin Portal
            </a>
        </div>
    </div>
</footer>

<!-- Delivery Area Checker Modal -->
<div class="modal fade" id="deliveryModal" tabindex="-1" aria-labelledby="deliveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-playfair text-pink" id="deliveryModalLabel"><i class="bi bi-truck me-2"></i>Check Delivery Area</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">Enter your pincode to check if we deliver in your area.</p>
                <div class="d-flex gap-2">
                    <input type="text" id="pincode-input" class="form-control rounded-pill px-4" placeholder="Enter pincode (e.g. 360001)" maxlength="6" pattern="[0-9]{6}">
                    <button class="btn btn-pink rounded-pill px-4" id="check-pincode-btn" style="white-space: nowrap;">Check</button>
                </div>
                <div id="pincode-result" class="mt-3"></div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Newsletter subscription
document.getElementById('newsletter-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const email = document.getElementById('newsletter-email').value;
    const msgDiv = document.getElementById('newsletter-msg');
    
    fetch('newsletter_subscribe.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'email=' + encodeURIComponent(email)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            msgDiv.innerHTML = '<span class="text-success">✅ ' + data.message + '</span>';
            document.getElementById('newsletter-email').value = '';
        } else {
            msgDiv.innerHTML = '<span class="text-danger">❌ ' + data.message + '</span>';
        }
    })
    .catch(() => {
        msgDiv.innerHTML = '<span class="text-danger">❌ Something went wrong.</span>';
    });
});

// Delivery area checker
document.getElementById('check-pincode-btn')?.addEventListener('click', function() {
    const pincode = document.getElementById('pincode-input').value.trim();
    const resultDiv = document.getElementById('pincode-result');
    
    if (pincode.length !== 6 || isNaN(pincode)) {
        resultDiv.innerHTML = '<div class="alert alert-warning rounded-pill py-2 text-center">Please enter a valid 6-digit pincode.</div>';
        return;
    }
    
    // Rajkot area pincodes
    const deliverablePincodes = [
        '360001','360002','360003','360004','360005','360006','360007','360008','360009'
    ];
    
    if (deliverablePincodes.includes(pincode)) {
        resultDiv.innerHTML = '<div class="alert alert-success rounded-pill py-2 text-center"><i class="bi bi-check-circle me-1"></i> Great! We deliver to pincode ' + pincode + '.</div>';
    } else {
        resultDiv.innerHTML = '<div class="alert alert-danger rounded-pill py-2 text-center"><i class="bi bi-x-circle me-1"></i> Sorry, we do not deliver to pincode ' + pincode + ' yet.</div>';
    }
});
</script>

<?php include 'review_popup.php'; ?>

</body>
</html>
