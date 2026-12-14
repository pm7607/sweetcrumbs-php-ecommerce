<?php
session_start();
require_once 'config.php';
$cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<?php include 'header.php'; ?>
<style>
<style>
    /*====================================================
        GOOGLE FONTS
====================================================*/

@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap');

/*====================================================
        RESET
====================================================*/

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html{
    scroll-behavior:smooth;
}

body{

    font-family:'Poppins',sans-serif;

    background:
    linear-gradient(135deg,#fff7fa,#ffe4ef,#fff1f6);

    overflow-x:hidden;

    color:#333;

}

/*====================================================
        VARIABLES
====================================================*/

:root{

    --primary:#e91e63;

    --secondary:#ffb6c1;

    --white:#ffffff;

    --glass:rgba(255,255,255,.18);

    --shadow:rgba(233,30,99,.18);

}

/*====================================================
        BACKGROUND GLOW
====================================================*/

body::before{

    content:"";

    position:fixed;

    inset:0;

    background:

    radial-gradient(circle at top left,
    rgba(255,182,193,.35),
    transparent 60%),

    radial-gradient(circle at bottom right,
    rgba(255,105,180,.18),
    transparent 60%);

    z-index:-1;

    filter:blur(80px);

}

/*====================================================
        GLASS EFFECT
====================================================*/

.glass{

    background:rgba(255,255,255,.18);

    backdrop-filter:blur(20px);

    -webkit-backdrop-filter:blur(20px);

    border:1px solid rgba(255,255,255,.35);

    box-shadow:

    0 10px 35px rgba(233,30,99,.12),

    inset 0 1px 1px rgba(255,255,255,.4);

}

/*====================================================
        NAVBAR
====================================================*/


/*====================================================
                CATEGORY SECTION
====================================================*/

.product-card{

    border:none;

    border-radius:28px;

    overflow:hidden;

    background:rgba(255,255,255,.18);

    backdrop-filter:blur(20px);

    -webkit-backdrop-filter:blur(20px);

    position:relative;

    transition:.45s ease;

    box-shadow:

    0 12px 30px rgba(233,30,99,.12);

}

/* Hover */

.product-card:hover{

    

    

}

/*====================================================
                    CARD IMAGE
====================================================*/

.product-card img{

    width:100%;

    height:330px;

    object-fit:cover;

    transition:.5s;

}

.product-card:hover img{

    

}

/*====================================================
                    CARD BODY
====================================================*/

.product-card .card-body{

    padding:30px;

    text-align:center;

}

.product-card h3{

    font-family:'Playfair Display',serif;

    font-size:2rem;

    font-weight:700;

    color:#222;

    margin-bottom:15px;

}

.product-card p{

    color:#666;

    font-size:16px;

    line-height:1.8;

    margin-bottom:25px;

}

/*====================================================
                BUTTON INSIDE CARD
====================================================*/

.product-card .btn-pink{

    min-width:180px;

}

/*====================================================
            FLOATING ANIMATION
====================================================*/

.float{

    animation:float 5s ease-in-out infinite;

}

@keyframes float{

0%{

transform:translateY(0);

}

50%{

transform:translateY(-10px);

}

100%{

transform:translateY(0);

}

}

/*====================================================
            FADE UP ANIMATION
====================================================*/

.fade-up{

    animation:fadeUp 1s ease;

}

@keyframes fadeUp{

from{

opacity:0;

transform:translateY(40px);

}

to{

opacity:1;

transform:translateY(0);

}

}

/*====================================================
            IMAGE BORDER RADIUS
====================================================*/

.card-img-top{

    border-top-left-radius:28px;

    border-top-right-radius:28px;

}

/*====================================================
            TITLE HOVER EFFECT
====================================================*/

.product-card h3{

    transition:.35s;

}

.product-card:hover h3{

    color:#e91e63;

}

/*====================================================
            PARAGRAPH
====================================================*/

.product-card p{

    min-height:85px;

}

/*====================================================
            ICON SPACING
====================================================*/

.product-card h3 i{

    margin-right:8px;

    color:#e91e63;

}
/*====================================================
                    FOOTER
====================================================*/

footer{

    margin-top:80px;

    background:rgba(255,255,255,.18);

    backdrop-filter:blur(22px);

    -webkit-backdrop-filter:blur(22px);

    border-top:1px solid rgba(255,255,255,.35);

    padding:70px 0 25px;

}

.footer-logo{

    font-family:'Playfair Display',serif;

    font-size:2rem;

    font-weight:700;

    color:#e91e63;

}

footer p{

    color:#666;

    line-height:1.8;

}

footer h5{

    font-weight:600;

    margin-bottom:18px;

    color:#222;

}

footer ul{

    list-style:none;

    padding:0;

}

footer ul li{

    margin:12px 0;

}

footer ul li a{

    color:#555;

    text-decoration:none;

    transition:.35s;

}

footer ul li a:hover{

    color:#e91e63;

    padding-left:8px;

}

/*====================================================
                SOCIAL ICONS
====================================================*/

.social{

    display:flex;

    gap:15px;

}

.social a{

    width:45px;

    height:45px;

    display:flex;

    justify-content:center;

    align-items:center;

    background:#fff;

    color:#e91e63;

    border-radius:50%;

    text-decoration:none;

    font-size:18px;

    transition:.35s;

    box-shadow:0 8px 18px rgba(233,30,99,.12);

}

.social a:hover{

    background:#e91e63;

    color:#fff;

    

}

footer hr{

    margin:40px 0 20px;

    opacity:.2;

}

footer .text-center{

    color:#666;

}

/*====================================================
                IMAGE SAFETY
====================================================*/

img{

    max-width:100%;

    display:block;

    height:auto;

}

/*====================================================
                RESPONSIVE
====================================================*/

/* Large Desktop */

@media(min-width:1600px){

.container{

max-width:1450px;

}

.product-card img{

height:380px;

}

section.py-5 h1{

font-size:4rem;

}

}

/* Laptop */

@media(max-width:1200px){

.product-card img{

height:300px;

}

section.py-5 h1{

font-size:3rem;

}

}

/* Tablet */

@media(max-width:992px){

.navbar{

padding:15px 5%;

}

.navbar-brand{

font-size:2rem;

}

.navbar-collapse{

margin-top:15px;

text-align:center;

}

.navbar-nav{

gap:12px;

}

.product-card{

margin-bottom:25px;

}

.product-card img{

height:280px;

}

section.py-5 h1{

font-size:2.6rem;

}

.social{

justify-content:center;

margin-top:20px;

}

footer{

text-align:center;

}

}

/* Mobile */

@media(max-width:768px){

section.py-5{

padding:40px 0;

}

section.py-5 h1{

font-size:2.2rem;

}

section.py-5 p{

font-size:16px;

}

.product-card{

border-radius:22px;

}

.product-card img{

height:240px;

}

.product-card .card-body{

padding:25px;

}

.product-card h3{

font-size:1.7rem;

}

.product-card p{

font-size:15px;

min-height:auto;

}

.btn-pink{

width:100%;

text-align:center;

}

footer{

padding:55px 20px;

}

}

/* Small Mobile */

@media(max-width:576px){

.container{

padding-left:18px;

padding-right:18px;

}

.navbar-brand{

font-size:1.7rem;

}

section.py-5 h1{

font-size:1.9rem;

}

.product-card img{

height:220px;

}

.product-card h3{

font-size:1.5rem;

}

.product-card p{

font-size:14px;

}

.footer-logo{

font-size:1.7rem;

}

.social{

flex-wrap:wrap;

justify-content:center;

}

}

/* Extra Small */

@media(max-width:400px){

.navbar-brand{

font-size:1.5rem;

}

section.py-5 h1{

font-size:1.6rem;

}

.product-card img{

height:190px;

}

.product-card .card-body{

padding:20px;

}

.btn-pink{

width:100%;

padding:12px;

}

}

/* 4K Screen */

@media(min-width:1920px){

html{

font-size:18px;

}

.container{

max-width:1600px;

}

.product-card img{

height:420px;

}

section.py-5 h1{

font-size:4.5rem;

}

.product-card h3{

font-size:2.3rem;

}

.product-card p{

font-size:18px;

}

}

/* Equal Height Cards */

.row>.col-lg-6{

display:flex;

}

.row>.col-lg-6>.product-card{

width:100%;

}

/* Smooth Transition */

.product-card,
.btn-pink,
.nav-link,
.social a{

transition:all .35s ease;

}
    </style>

<body>

<!--================== NAVBAR ==================-->



<!-- ================= HERO ================= -->

<section class="py-5">

<div class="container text-center">

<h1 class="display-4 fw-bold">

Explore Our Bakery Categories

</h1>

<p class="lead text-muted">

Freshly baked delights crafted with love for every celebration.

</p>

</div>

</section>

<!-- ================= CATEGORY CARDS ================= -->

<section class="pb-5">
<div class="container">
<div class="row g-4">

<?php
$cat_query = "SELECT * FROM categories ORDER BY category_name ASC";
$cat_result = mysqli_query($conn, $cat_query);

if ($cat_result && mysqli_num_rows($cat_result) > 0) {
    while ($cat = mysqli_fetch_assoc($cat_result)) {
        $cat_id = $cat['category_id'];
        $cat_name = htmlspecialchars($cat['category_name']);
        $cat_img = htmlspecialchars($cat['category_image']);
        
        // Resolve image path
        if (empty($cat_img)) {
            $image_src = "https://placehold.co/400x300?text=No+Image";
        } elseif (filter_var($cat_img, FILTER_VALIDATE_URL)) {
            $image_src = $cat_img; 
        } elseif (strpos($cat_img, 'admin/uploads/') === 0) {
            $image_src = $cat_img;
        } elseif (strpos($cat_img, 'uploads/') === 0) {
            $image_src = "admin/" . $cat_img;
        } elseif (strpos($cat_img, 'images/') === 0) {
            $image_src = $cat_img;
        } else {
            $image_src = "admin/uploads/" . $cat_img; 
        }
?>
    <div class="col-lg-4 col-md-6 col-sm-12">
        <div class="cake-card glass hover-up text-center p-3 h-100 d-flex flex-column justify-content-between">
            <div>
                <img src="<?php echo $image_src; ?>" 
                     onerror="this.onerror=null; this.src='https://placehold.co/400x300?text=Category+Image';"
                     class="img-fluid rounded-4 mb-3" 
                     style="height: 220px; width: 100%; object-fit: cover;" 
                     alt="<?php echo $cat_name; ?>">
                <h4 class="mb-3 text-capitalize"><?php echo $cat_name; ?></h4>
            </div>
            <a href="products.php?category_id=<?php echo $cat_id; ?>" class="btn btn-view mt-auto">
                View <?php echo $cat_name; ?>
            </a>
        </div>
    </div>
<?php
    }
} else {
    echo '<div class="col-12 text-center py-5"><h3 class="text-muted">No categories available at the moment.</h3></div>';
}
?>

</div>
</div>
</section>
<!--================ FOOTER =================-->

<?php include 'footer.php'; ?>
