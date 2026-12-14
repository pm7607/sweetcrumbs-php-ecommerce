<?php 
session_start();
include 'header.php'; 
?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="index.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Home</a>
    </div>
    <div class="row align-items-center g-5">
        <div class="col-lg-6">
            <div class="glass p-5 rounded shadow-sm text-center text-lg-start">
                <h1 class="display-4 fw-bold font-playfair mb-4 text-pink" style="color: #e91e63;">About Sweet Crumbs</h1>
                <p class="lead text-muted mb-4">
                    Welcome to Sweet Crumbs Bakery! We believe that every celebration deserves a touch of sweetness. 
                    Founded with a passion for baking, we specialize in creating custom cakes, delectable pastries, and delightful desserts.
                </p>
                <p class="text-muted mb-4">
                    Our journey started in a small kitchen, driven by the love for simple ingredients and authentic flavors. 
                    Today, we bring freshness, happiness, and unforgettable flavors to every celebration in Rajkot and beyond. 
                    Every dessert is baked with love and delivered with care.
                </p>
                <div class="d-flex justify-content-center justify-content-lg-start gap-3 mt-4">
                    <a href="categories.php" class="btn btn-pink rounded-pill px-4 py-2">Explore Our Menu</a>
                    <a href="contact.php" class="btn-back py-2">Get in Touch</a>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="position-relative">
                <img src="https://images.unsplash.com/photo-1558961363-fa8fdf82db35?q=80&w=1000&auto=format&fit=crop" alt="Bakery" class="img-fluid rounded-4 shadow-lg" style="object-fit: cover; height: 500px; width: 100%;">
                <div class="position-absolute bottom-0 start-0 p-4 m-3 glass rounded text-white" style="background: rgba(233, 30, 99, 0.8);">
                    <h3 class="font-playfair mb-0">Baked Fresh</h3>
                    <p class="mb-0">Every Single Day</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Values Section -->
    <!-- <div class="row g-4 mt-5">
        <div class="col-md-4">
            <div class="glass p-4 rounded text-center h-100">
                <i class="bi bi-heart text-danger display-4 mb-3"></i>
                <h4 class="font-playfair">Made with Love</h4>
                <p class="text-muted">We put our heart into every recipe, ensuring each bite brings joy.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass p-4 rounded text-center h-100">
                <i class="bi bi-star text-warning display-4 mb-3"></i>
                <h4 class="font-playfair">Premium Quality</h4>
                <p class="text-muted">Only the finest ingredients make it into our kitchen.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass p-4 rounded text-center h-100">
                <i class="bi bi-truck text-primary display-4 mb-3"></i>
                <h4 class="font-playfair">Fast Delivery</h4>
                <p class="text-muted">Freshly baked treats delivered right to your doorstep.</p>
            </div>
        </div>
    </div>
</div> -->
<!-- Values Section -->
<section class="why-us">

<div class="container">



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

<?php include 'footer.php'; ?>
