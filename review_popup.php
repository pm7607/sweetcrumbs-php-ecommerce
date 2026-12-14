<?php
// ============================================================
// review_popup.php - Post-delivery product review popup modal
// Include this file in header.php (or footer area)
// ============================================================

// Only show for logged-in users
if (!isset($_SESSION['user_id'])) return;

// Don't show if already dismissed this session
if (isset($_SESSION['review_popup_dismissed'])) return;

$review_user_id = intval($_SESSION['user_id']);
require_once 'config.php';

// Find delivered order items that the user has NOT yet reviewed
$unreviewed_q = mysqli_query($conn, "
    SELECT DISTINCT oi.product_id, p.product_name, p.product_image, o.order_id
    FROM cart oi
    JOIN `order` o ON oi.order_id = o.order_id
    JOIN product p ON oi.product_id = p.product_id
    LEFT JOIN feedback r ON r.product_id = oi.product_id AND r.user_id = o.user_id
    WHERE o.user_id = '$review_user_id'
      AND o.order_status = 'Delivered'
      AND r.id IS NULL
    ORDER BY o.order_date DESC
    LIMIT 5
");

if (!$unreviewed_q || mysqli_num_rows($unreviewed_q) === 0) return;

$unreviewed_products = [];
while ($row = mysqli_fetch_assoc($unreviewed_q)) {
    // Resolve image path
    $img = trim($row['product_image']);
    if (empty($img)) {
        $img_src = "https://placehold.co/120x120?text=Product";
    } elseif (filter_var($img, FILTER_VALIDATE_URL)) {
        $img_src = $img;
    } elseif (strpos($img, 'admin/uploads/') === 0) {
        $img_src = $img;
    } elseif (strpos($img, 'uploads/') === 0) {
        $img_src = "admin/" . $img;
    } else {
        $img_src = "admin/uploads/" . $img;
    }
    $row['image_src'] = $img_src;
    $unreviewed_products[] = $row;
}

if (empty($unreviewed_products)) return;
?>

<!-- ============ REVIEW POPUP MODAL ============ -->
<div class="modal fade" id="reviewPopupModal" tabindex="-1" aria-labelledby="reviewPopupLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <!-- Header -->
            <div class="modal-header border-0 text-white py-4 px-4" style="background: linear-gradient(135deg, #c2185b, #e91e63, #f48fb1);">
                <div>
                    <h5 class="modal-title fw-bold mb-1" id="reviewPopupLabel">
                        <i class="bi bi-stars me-2"></i>How was your order?
                    </h5>
                    <p class="mb-0 small opacity-75">Share your experience and help others!</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Body -->
            <div class="modal-body p-4">
                <!-- Product Carousel -->
                <div id="reviewProductCarousel">
                    <?php foreach ($unreviewed_products as $index => $prod): ?>
                    <div class="review-product-slide" data-index="<?= $index ?>" style="<?= $index > 0 ? 'display:none;' : '' ?>">
                        <!-- Product Info -->
                        <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded-3" style="background: #fce4ec;">
                            <img src="<?= htmlspecialchars($prod['image_src']) ?>" 
                                 alt="<?= htmlspecialchars($prod['product_name']) ?>"
                                 class="rounded-3 shadow-sm" 
                                 style="width: 80px; height: 80px; object-fit: cover;">
                            <div>
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($prod['product_name']) ?></h6>
                                <span class="badge bg-success rounded-pill px-3">
                                    <i class="bi bi-check-circle me-1"></i>Delivered
                                </span>
                            </div>
                        </div>

                        <!-- Star Rating -->
                        <div class="text-center mb-3">
                            <p class="text-muted small mb-2">Tap a star to rate</p>
                            <div class="review-stars d-flex justify-content-center gap-2" data-product-id="<?= $prod['product_id'] ?>">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                <span class="review-star" data-star="<?= $s ?>" style="cursor:pointer; font-size: 2.2rem; color: #ddd; transition: color 0.2s, transform 0.2s;">
                                    <i class="bi bi-star-fill"></i>
                                </span>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" class="review-rating-value" value="0">
                        </div>

                        <!-- Review Text -->
                        <div class="mb-3">
                            <textarea class="form-control rounded-3 review-text-input" rows="3" 
                                      placeholder="Tell us what you loved about this product... (optional)"
                                      style="border: 2px solid #f8c8dc; resize: none;"></textarea>
                        </div>

                        <!-- Submit Button -->
                        <button type="button" class="btn w-100 rounded-pill py-3 fw-bold text-white shadow-sm review-submit-btn" 
                                data-product-id="<?= $prod['product_id'] ?>"
                                style="background: linear-gradient(135deg, #e91e63, #c2185b); border: none; font-size: 1.05rem; transition: 0.3s;"
                                disabled>
                            <i class="bi bi-send-fill me-2"></i>Submit Review
                        </button>

                        <!-- Product Counter -->
                        <?php if (count($unreviewed_products) > 1): ?>
                        <p class="text-center text-muted small mt-3 mb-0">
                            Product <?= $index + 1 ?> of <?= count($unreviewed_products) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Success State (hidden initially) -->
                <div id="reviewSuccessState" style="display: none;" class="text-center py-4">
                    <div style="font-size: 4rem;">🎉</div>
                    <h5 class="fw-bold mt-2 mb-2">Thank You!</h5>
                    <p class="text-muted">Your review has been submitted and will appear after approval.</p>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer border-0 justify-content-center pb-4" id="reviewPopupFooter">
                <button type="button" class="btn btn-link text-muted text-decoration-none" data-bs-dismiss="modal" id="reviewMaybeLaterBtn">
                    <i class="bi bi-clock me-1"></i>Maybe Later
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .review-star:hover,
    .review-star.active {
        color: #ffc107 !important;
        transform: scale(1.15);
    }
    .review-star.active {
        transform: scale(1.1);
    }
    .review-submit-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .review-submit-btn:not(:disabled):hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(233, 30, 99, 0.35) !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('reviewPopupModal');
    if (!modal) return;

    // Show the modal automatically after a short delay
    setTimeout(function() {
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }, 1500);

    // "Maybe Later" - dismiss for this session via AJAX
    document.getElementById('reviewMaybeLaterBtn').addEventListener('click', function() {
        fetch('review_dismiss.php', { method: 'POST' });
    });

    // Also dismiss on modal close via X button
    modal.addEventListener('hidden.bs.modal', function() {
        fetch('review_dismiss.php', { method: 'POST' });
    });

    // Star rating interaction
    document.querySelectorAll('.review-stars').forEach(function(starsContainer) {
        const stars = starsContainer.querySelectorAll('.review-star');
        const slide = starsContainer.closest('.review-product-slide');
        const ratingInput = slide.querySelector('.review-rating-value');
        const submitBtn = slide.querySelector('.review-submit-btn');

        stars.forEach(function(star) {
            star.addEventListener('mouseenter', function() {
                const val = parseInt(this.dataset.star);
                stars.forEach(function(s) {
                    s.style.color = parseInt(s.dataset.star) <= val ? '#ffc107' : '#ddd';
                });
            });

            star.addEventListener('mouseleave', function() {
                const currentVal = parseInt(ratingInput.value);
                stars.forEach(function(s) {
                    s.style.color = parseInt(s.dataset.star) <= currentVal ? '#ffc107' : '#ddd';
                    s.classList.toggle('active', parseInt(s.dataset.star) <= currentVal);
                });
            });

            star.addEventListener('click', function() {
                const val = parseInt(this.dataset.star);
                ratingInput.value = val;
                stars.forEach(function(s) {
                    const isActive = parseInt(s.dataset.star) <= val;
                    s.style.color = isActive ? '#ffc107' : '#ddd';
                    s.classList.toggle('active', isActive);
                });
                submitBtn.disabled = false;
            });
        });
    });

    // Submit review via AJAX
    document.querySelectorAll('.review-submit-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const slide = this.closest('.review-product-slide');
            const productId = this.dataset.productId;
            const rating = slide.querySelector('.review-rating-value').value;
            const reviewText = slide.querySelector('.review-text-input').value;

            // Disable button and show loading
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';

            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('rating', rating);
            formData.append('review_text', reviewText);

            fetch('submit_review.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Check if there are more products to review
                    const currentIndex = parseInt(slide.dataset.index);
                    const nextSlide = document.querySelector('.review-product-slide[data-index="' + (currentIndex + 1) + '"]');
                    
                    if (nextSlide) {
                        // Show next product
                        slide.style.display = 'none';
                        nextSlide.style.display = 'block';
                    } else {
                        // All done - show success
                        document.getElementById('reviewProductCarousel').style.display = 'none';
                        document.getElementById('reviewSuccessState').style.display = 'block';
                        document.getElementById('reviewPopupFooter').innerHTML = '<button type="button" class="btn btn-pink rounded-pill px-5 py-2" data-bs-dismiss="modal">Close</button>';
                    }
                } else {
                    alert(data.error || 'Something went wrong.');
                    this.disabled = false;
                    this.innerHTML = '<i class="bi bi-send-fill me-2"></i>Submit Review';
                }
            })
            .catch(err => {
                console.error('Review submit error:', err);
                alert('Network error. Please try again.');
                this.disabled = false;
                this.innerHTML = '<i class="bi bi-send-fill me-2"></i>Submit Review';
            });
        });
    });
});
</script>

