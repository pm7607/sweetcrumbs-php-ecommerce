<?php

include("config.php");
?>
<?php include 'header.php'; ?>

<?php
// Fetch up to 12 product images for the hero slideshow
// Fetch up to 12 product images for the hero slideshow
$hero_images = [];
$h_res = mysqli_query($conn, "SELECT product_image FROM product WHERE product_image IS NOT NULL AND product_image != '' ORDER BY product_id DESC LIMIT 12");
if ($h_res) {
    while ($h_row = mysqli_fetch_assoc($h_res)) {
        $img_src = trim($h_row['product_image']);
        if (!filter_var($img_src, FILTER_VALIDATE_URL)) {
            $img_src = "admin/uploads/" . $img_src;
        }
        $hero_images[] = $img_src;
    }
}

// Fallback just in case
if (empty($hero_images)) {
    $hero_images[] = "https://www.mybakingaddiction.com/wp-content/uploads/2023/06/chocolate-strawberry-cake-on-stand-hero-1080x1080.jpg";
}
?>

<!-- ================= HERO IMAGE FIX ================= -->
<style>
    /* Fixed-size hero slideshow container */
    .hero-image {
        width: 100%;
        aspect-ratio: 1 / 1;
        overflow: hidden;
        border-radius: 40px;
        position: relative;
    }

    /* Make carousel take the complete hero image area */
    .hero-image #heroCarousel,
    .hero-image .carousel-inner,
    .hero-image .carousel-item {
        width: 100%;
        height: 100%;
    }

    /* Force every slideshow image to have exactly the same size */
    .hero-image .carousel-item img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        object-position: center center;
        display: block;
    }

    /* Prevent Bootstrap carousel from changing the height */
    .hero-image .carousel-item {
        height: 100%;
    }

    /* Responsive size for smaller screens */
    @media (max-width: 991px) {
        .hero-image {
            width: 100%;
            aspect-ratio: 1 / 1;
            border-radius: 30px;
        }
    }

    @media (max-width: 576px) {
        .hero-image {
            width: 100%;
            aspect-ratio: 1 / 1;
            border-radius: 25px;
        }
    }
</style>

<!-- ================= HERO ================= -->

<section class="hero">

<div class="container">

<div class="row align-items-center gy-5">

<div class="col-lg-6">

<div class="hero-box shine">

<span class="hero-tag">

Freshly Baked Every Day

</span>

<h1>

Every Celebration Deserves a Sweet Memory

</h1>

<p>

Delicious cakes, pastries and desserts made with premium ingredients and baked fresh every day. Celebrate birthdays, anniversaries and special moments with Sweet Crumbs Bakery.

</p>

<div class="mt-4 d-flex flex-wrap gap-3">



<a href="products.php" class="btn btn-pink">Explore</a>    

</div>

</div>

</div>

<style>
    /* Fixed Hero Layout */
    .hero-fixed-img {
        width: 100%;
        height: 450px !important;
        object-fit: cover !important;
        object-position: center !important;
        display: block;
    }
    .hero-fixed-container {
        border-radius: 40px;
        overflow: hidden;
        height: 450px;
        max-width: 520px;
        margin: 0 auto;
        background-color: transparent;
    }
    @media (max-width: 991px) {
        .hero-fixed-img, .hero-fixed-container {
            height: 400px !important;
        }
    }
    @media (max-width: 575px) {
        .hero-fixed-img, .hero-fixed-container {
            height: 350px !important;
        }
    }
</style>

<div class="col-lg-6 text-center">
  <div class="hero-image shine hero-fixed-container">
      <div id="heroCarousel" class="carousel slide carousel-fade h-100" data-bs-ride="carousel" data-bs-interval="2000" data-bs-pause="false">
          <div class="carousel-inner h-100">
              <?php foreach ($hero_images as $index => $img): ?>
              <div class="carousel-item h-100 <?php echo $index === 0 ? 'active' : ''; ?>">
                  <img src="<?php echo htmlspecialchars($img); ?>" class="img-fluid hero-fixed-img" alt="Delicious Cake">
              </div>
              <?php endforeach; ?>
          </div>
      </div>
  </div>
</div>

</div>

</div>

</section>

<!-- ================= CATEGORIES ================= -->

<!-- <section id="categories" class="py-5">

<div class="container">

<div class="text-center mb-5">

<span class="badge-pink">

Shop By Category

</span>

<h2 class="section-title mt-3">

Explore Our Categories

</h2>

<p class="section-subtitle">

Freshly baked happiness for every occasion.

</p>

</div>

<div class="row g-4">

    
    
    
        <div class="col-lg-3 col-md-6 col-sm-6">
            <a href="products.php?category_id=" class="text-decoration-none">
                <div class="glass category-card h-100 text-center p-4">
                    <div class="category-icon mb-3">
                        <i class="bi bi-tags-fill text-pink" style="font-size: 2rem;"></i>
                    </div>
                    
                </div>
            </a>
        </div>
   

</div>

</div>

</section> -->
<section id="categories" class="py-5">

<div class="container">

<div class="text-center mb-5">

<!-- <span class="badge-pink">

Shop By Category

</span> -->

<h2 class="section-title mt-3">

Best Selling Products

</h2>

<p class="section-subtitle">

Freshly baked happiness for every occasion.

</p>

</div>

<div class="row g-4">
<?php
$emojis = [
    'cookie' => '🍪',
    'bread' => '🥖',
    'bowl' => '🍫',
    'hamper' => '🎁',
    'cake' => '🎂',
    'pastr' => '🍰'
];

$cat_query = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_id DESC LIMIT 4");
while($cat = mysqli_fetch_assoc($cat_query)): 
    $cname = $cat['category_name'];
    $emoji = '🍬';
    foreach($emojis as $key => $icon) {
        if (stripos($cname, $key) !== false) {
            $emoji = $icon; break;
        }
    }
?>
    <div class="col-lg-3 col-md-6 col-sm-6">
        <a href="products.php?category_id=<?php echo $cat['category_id']; ?>" class="text-decoration-none">
            <div class="glass category-card h-100 text-center p-4">
                <div class="category-icon mb-3" style="font-size: 2.5rem;">
                    <?php echo $emoji; ?>
                </div>
                <h4><?php echo htmlspecialchars($cname); ?></h4>
            </div>
        </a>
    </div>
<?php endwhile; ?>
</div>
</div>
</section>


<!-- ==========================================
        FEATURED CAKE OF THE WEEK
========================================== -->

<section class="featured-cake py-5">

<div class="container">

<div class="glass featured-box shine">

<div class="row align-items-center g-5">

<div class="col-lg-6">

<span class="badge-pink">
⭐ Featured Cake
</span>

<h2 class="display-5 fw-bold mt-3">

Strawberry Cheese Cake

</h2>

<p class="mt-4">

The Strawberry Cheesecake! Crafted with a rich, creamy cheesecake filling on a buttery biscuit base and topped with fresh,
 juicy strawberries, this delightful dessert offers the perfect balance of sweetness and tanginess. 
 Every slice is made with premium ingredients to deliver a smooth, melt-in-your-mouth experience, 
 making it an ideal choice for birthdays, celebrations, or simply treating yourself to something extraordinary.

</p>

<div class="featured-price mt-4">

<!-- <span class="old-price">

₹999

</span> -->

<span class="new-price">

₹800

</span>

<!-- <span class="discount">

20% OFF

</span> -->

</div>

<div class="mt-5">



<a href="product_details.php?id=20" class="btn btn-pink rounded-pill px-4 py-2">

View More

</a>

</div>

</div>

<div class="col-lg-6 text-center">

<img src="https://cdn.allotta.io/image/upload/f_auto/q_auto/v1721661393/dxp-images/brands/Recipes/all-recipe-assets/philadelphia-3-step-cheesecake/philadelphia-3-step-cheesecake-jpg"
class="img-fluid featured-img"
alt="Featured Cake">

</div>

</div>

</div>

</div>

</section>
<!-- ================= WHAT DO WE OFFER ================= -->

<section class="offer-section">

<div class="container">

<div class="row align-items-center g-5">

<div class="col-lg-6">

<div class="offer-image" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
<?php
$product_query = mysqli_query($conn, "SELECT * FROM product ORDER BY product_id DESC LIMIT 4");
if ($product_query && mysqli_num_rows($product_query) > 0):
    while($p_row = mysqli_fetch_assoc($product_query)): 
        $p_img = trim($p_row['product_image'] ?? '');
        $p_name = htmlspecialchars($p_row['product_name'] ?? 'Bakery Item');

        // Smart Image Path Resolution
        if (empty($p_img)) {
            $image_src = "https://placehold.co/400x300?text=Cake+Image";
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
    <img src="<?php echo htmlspecialchars($image_src); ?>" 
         onerror="this.onerror=null; this.src='https://placehold.co/400x300?text=Cake+Image';"
         class="img-fluid rounded-4 product-image" 
         style="width: 100%; height: 300px; object-fit: cover; object-position: center; display: block;" 
         alt="<?php echo $p_name; ?>">
<?php 
    endwhile; 
endif; 
?>
</div>

</div>

<div class="col-lg-6">

<div class="offer-card">

<h2>What Do We Offer For You?</h2>

<p>

At <strong>Sweet Crumbs Bakery</strong>, we craft every dessert with love and premium ingredients. Whether you're celebrating a birthday, wedding, anniversary, or simply satisfying your sweet cravings, we have something delicious for every occasion.

</p>

<ul class="offer-list">

<li>

<i class="bi bi-check-lg"></i>

Freshly Baked Cakes Every Day

</li>

<li>

<i class="bi bi-check-lg"></i>

Customized Birthday & Wedding Cakes

</li>

<li>

<i class="bi bi-check-lg"></i>

Premium Pastries
</li>

<li>

<i class="bi bi-check-lg"></i>

Gift Hampers & Chocolate Bowls

</li>

<li>

<i class="bi bi-check-lg"></i>

Fast & Safe Doorstep Delivery

</li>

<li>

<i class="bi bi-check-lg"></i>

100% Fresh Ingredients and Eggles

</li>

</ul>

<a href="categories.php" class="btn btn-pink rounded-pill px-4 py-2 mt-3">

Explore Products

</a>

</div>

</div>

</div>

</div>

</section>
<!--======================
        WHY CHOOSE US
=======================-->

<section class="why-us">

<div class="container">

<div class="text-center mb-5">

<h2 class="section-title">
Why Choose Us?
</h2>

<p class="section-subtitle">

We don't just bake cakes—we create memorable experiences with premium ingredients,
creative designs, and exceptional service.

</p>

</div>

<div class="row g-4">

<div class="col-lg-3 col-md-6">

<div class="why-card">

<!-- <div class="why-icon"> -->
<!-- <i class="bi bi-truck text-primary display-4 mb-3"></i> -->
 <i class="bi bi-truck text-success ms-3" style="font-size: 3rem;"></i>
<!-- </div> -->

<h4>Fast Delivery</h4>

<p>
Fresh cakes delivered safely and on time across the city.
</p>

</div>

</div>

<div class="col-lg-3 col-md-6">

<div class="why-card">

<!-- <div class="why-icon"> -->
<i class="bi bi-cake-fill" style="color: #d63384; font-size: 3rem;"></i>
<!-- </div> -->

<h4>Fresh Everyday</h4>

<p>
Every cake is baked fresh daily using premium quality ingredients.
</p>

</div>

</div>

<div class="col-lg-3 col-md-6">

<div class="why-card">

<!-- <div class="why-icon"> -->
<!-- <i class="bi bi-star text-warning display-4 mb-3"></i> -->
 <i class="bi bi-award-fill" style="color: #ffc107; font-size: 3rem;"></i>

<!-- </div> -->

<h4>Premium Quality</h4>

<p>
Only the finest chocolate, cream and fresh fruits are used.
</p>

</div>

</div>

<div class="col-lg-3 col-md-6">

<div class="why-card">

<!-- <div class="why-icon"> -->
<!-- <i class="bi bi-heart text-danger display-4 mb-3"></i> -->
 <i class="bi bi-heart-fill" style="color: #dc3545; font-size: 3rem;"></i>


<!-- </div> -->

<h4>Made With Love</h4>

<p>
Every dessert is handcrafted with passion for every celebration.
</p>

</div>

</div>

</div>

</div>

</section>
<!--=================================
            TESTIMONIALS (DYNAMIC)
==================================-->

<section class="testimonials">

<div class="container">

<div class="text-center mb-5">

<h2 class="section-title">
What Our Customers Say
</h2>

<p class="section-subtitle">
Thousands of happy customers trust Sweet Crumbs Bakery for birthdays,
anniversaries, weddings and every special occasion.
</p>

</div>

<?php
// Fetch real feedback from DB (latest 10, rating >= 3)
$fb_query = mysqli_query($conn, "SELECT (SELECT user_name FROM user WHERE user.user_id = feedback.user_id) as user_name, rating as feedback_rate, comment as feedback_message, created_at as feedback_date FROM feedback WHERE rating >= 3 ORDER BY created_at DESC LIMIT 10");
$fb_count = mysqli_num_rows($fb_query);
?>

<?php if ($fb_count > 0): ?>
<div class="marquee-wrapper">
    <div class="marquee-track">
        <?php
        $feedbacks_arr = [];
        while ($fb = mysqli_fetch_assoc($fb_query)) {
            $feedbacks_arr[] = $fb;
        }
        // Duplicate array to create a seamless infinite loop
        $all_cards = array_merge($feedbacks_arr, $feedbacks_arr, $feedbacks_arr);
        foreach ($all_cards as $fb):
        ?>
        <div class="marquee-card">
            <span class="marquee-quote">❞</span>
            <div class="marquee-stars">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <?php if ($i <= intval($fb['feedback_rate'])): ?>
                        <i class="bi bi-star-fill star-filled"></i>
                    <?php else: ?>
                        <i class="bi bi-star star-empty"></i>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
            <p class="marquee-msg">"<?php echo htmlspecialchars(mb_strimwidth($fb['feedback_message'], 0, 130, '...')); ?>"</p>
            <div class="marquee-footer">
                <div class="marquee-avatar">
                    <?php echo strtoupper(mb_substr($fb['user_name'], 0, 1)); ?>
                </div>
                <div>
                    <p class="marquee-name"><?php echo htmlspecialchars($fb['user_name']); ?></p>
                    <p class="marquee-date"><?php echo date('M Y', strtotime($fb['feedback_date'])); ?></p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php else: ?>
<!-- Fallback: show simple message if no feedback yet -->
<div class="text-center py-5">
    <i class="bi bi-chat-quote display-4 text-muted mb-3 d-block"></i>
    <h4 class="fw-bold text-muted">No reviews yet</h4>
    <p class="text-muted">Be the first to share your experience with Sweet Crumbs Bakery!</p>
</div>
<div class="text-center mt-4">
    <a href="feedback.php" class="btn btn-outline-pink rounded-pill px-5 py-2">Leave a Review <i class="bi bi-arrow-right ms-1"></i></a>
</div>
<?php endif; ?>

</div>

</section>
<!--=================================
            NEWSLETTER
==================================-->

<section class="newsletter">

<div class="container">

<div class="newsletter-box">

<div class="row align-items-center g-4">

<div class="col-lg-6">

<h2>Subscribe To Our Newsletter</h2>

<p>

Get exclusive offers, discount coupons, new cake launches,
festival specials, and baking updates delivered straight to
your inbox.

</p>

</div>

<div class="col-lg-6">

<form class="newsletter-form">

<input
type="email"
class="form-control"
placeholder="Enter your email address"
required
>

<button class="btn btn-pink rounded-pill fw-bold">

Subscribe

</button>

</form>

</div>

</div>

</div>

</div>

</section>
<?php include 'footer.php'; ?>

