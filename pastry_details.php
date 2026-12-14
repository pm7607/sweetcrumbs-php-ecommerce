<?php
session_start();
require_once 'config.php';

$p_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query = "SELECT * FROM product WHERE product_id = $p_id";
$result = mysqli_query($conn, $query);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Product not found.', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='pastries.php'; }); });</script>";
    exit;
}

$p_name = htmlspecialchars($product['product_name']);
$p_price = htmlspecialchars($product['product_price']);
$p_desc = htmlspecialchars($product['product_description']);
$p_img = trim($product['product_image']);

if (empty($p_img)) {
    $image_src = "https://placehold.co/400x300?text=Pastry+Image";
} elseif (filter_var($p_img, FILTER_VALIDATE_URL)) {
    $image_src = $p_img; 
} elseif (strpos($p_img, 'admin/uploads/') === 0) {
    $image_src = $p_img;
} elseif (strpos($p_img, 'uploads/') === 0) {
    $image_src = "admin/" . $p_img;
} elseif (strpos($p_img, 'images/') === 0) {
    $image_src = $p_img;
} else {
    $image_src = "admin/uploads/" . $p_img; 
}
?>
<?php include 'header.php'; ?>

<!-- ================= HERO ================= -->

<section class="details-hero">

<div class="container text-center">

<h1><?php echo $p_name; ?></h1>

<p>
Freshly baked every day with premium ingredients.
</p>

</div>

</section>

<!-- ================= PRODUCT DETAILS ================= -->

<section class="container py-5">

<div class="glass-card details-card">

<div class="row align-items-center g-5">

<!-- Image -->

<div class="col-lg-5 text-center">

<img src="<?php echo htmlspecialchars($image_src); ?>"
class="img-fluid product-image"
alt="<?php echo $p_name; ?>">

</div>

<!-- Content -->

<div class="col-lg-7">

<span class="badge-pink mb-3">
Best Seller
</span>

<h2 class="details-title">
<?php echo $p_name; ?>
</h2>

<div class="rating mb-3">



</div>

<h3 class="price">
₹<?php echo $p_price; ?>
</h3>

<p class="details-text">

<?php echo !empty($p_desc) ? $p_desc : "A delicious pastry freshly baked every day using premium ingredients, making it the perfect treat for breakfast, tea time, birthdays and special celebrations."; ?>

</p>

<h5 class="mt-4">
Ingredients
</h5>

<ul class="ingredients">

<li>Premium Flour</li>

<li>Fresh Butter</li>

<li>Chocolate Cream</li>

<li>Milk</li>

<li>Sugar</li>

<li>Vanilla Essence</li>

</ul>

<div class="row mt-4">

<div class="col-6">

<strong>Weight</strong>

<p>150 gm</p>

</div>

<div class="col-6">

<strong>Availability</strong>

<p class="text-success">
In Stock
</p>

</div>

</div>

<div class="d-flex flex-wrap gap-3 mt-4">

<a href="cart.php" class="btn btn-pink">

<i class="bi bi-cart-plus"></i>

Add To Cart

</a>

<a href="checkout.php" class="btn btn-outline-pink">

Buy Now

</a>

<a href="pastries.php" class="btn btn-secondary rounded-pill">

<i class="bi bi-arrow-left"></i>

Back

</a>

</div>

</div>

</div>

</div>

</section>
<!-- ================= WHY CHOOSE US ================= -->

<section class="why-cakes py-5">

<div class="container">

<h2 class="section-title text-center mb-5">
Why You'll Love This Pastry
</h2>

<div class="row g-4">

<div class="col-md-4">

<div class="glass-card text-center p-4 h-100">

<i class="bi bi-award-fill display-4 text-danger"></i>

<h4 class="mt-3">
Premium Quality
</h4>

<p>
Prepared using premium butter, fresh cream and high-quality chocolate for a rich and delicious taste.
</p>

</div>

</div>

<div class="col-md-4">

<div class="glass-card text-center p-4 h-100">

<i class="bi bi-heart-fill display-4 text-danger"></i>

<h4 class="mt-3">
Fresh Every Day
</h4>

<p>
Every pastry is baked fresh daily to ensure softness, freshness and irresistible flavour.
</p>

</div>

</div>

<div class="col-md-4">

<div class="glass-card text-center p-4 h-100">

<i class="bi bi-truck display-4 text-danger"></i>

<h4 class="mt-3">
Fast Delivery
</h4>

<p>
Enjoy quick and safe doorstep delivery with attractive packaging and freshness guaranteed.
</p>

</div>

</div>

</div>

</div>

</section>

<!-- ================= FOOTER ================= -->

<footer class="footer">

<div class="container">

<div class="row gy-5">

<div class="col-lg-4">

<h3 class="footer-logo">
🍰 Sweet Crumbs
</h3>

<p>
Sweet Crumbs Bakery brings freshness, happiness and unforgettable flavours to every celebration. Every dessert is baked with love and delivered with care.
</p>

</div>

<div class="col-lg-2">

<h4>
Quick Links
</h4>

<ul class="footer-links">

<li><a href="index.php">Home</a></li>

<li><a href="products.php">Cakes</a></li>

<li><a href="pastries.php">Pastries</a></li>

<li><a href="gift_hampers.php">Gift Hampers</a></li>


</ul>

</div>

<div class="col-lg-3">

<h4>
Customer Service
</h4>

<ul class="footer-links">

<li><a href="#">Track Order</a></li>

<li><a href="#">FAQs</a></li>

<li><a href="contact.php">Contact Us</a></li>

<li><a href="#">Privacy Policy</a></li>

<li><a href="#">Terms & Conditions</a></li>

</ul>

</div>

<div class="col-lg-3">

<h4>
Contact
</h4>

<p>📍 123 Demo Street, Rajkot, Gujarat</p>

<p>📞 +91 90000 00000</p>

<p>✉ info@sweetcrumbs.example</p>

<div class="social-icons mt-4">

<a href="#"><i class="bi bi-facebook"></i></a>

<a href="#"><i class="bi bi-instagram"></i></a>

<a href="#"><i class="bi bi-whatsapp"></i></a>

<a href="#"><i class="bi bi-twitter-x"></i></a>

</div>

</div>

</div>

<hr>

<div class="text-center">

© 2026 Sweet Crumbs Bakery | Designed & Developed by Pratik Mehta

</div>

</div>

</footer>

<?php include 'footer.php'; ?>

