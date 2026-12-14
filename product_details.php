<?php
session_start();
require_once 'config.php';

$p_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query = "SELECT * FROM product WHERE product_id = $p_id";
$result = mysqli_query($conn, $query);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Product not found.', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
    exit;
}

$p_name = htmlspecialchars($product['product_name']);
$p_price = htmlspecialchars($product['product_price']);
$p_desc = htmlspecialchars($product['product_description']);
$p_img = trim($product['product_image']);

// Dynamic Back Button Logic
$cat_id = $product['category_id'] ?? 0;
$cat_name = 'Home'; // default fallback
$back_url = 'index.php';

if ($cat_id > 0) {
    $cat_res = mysqli_query($conn, "SELECT category_name FROM categories WHERE category_id='$cat_id'");
    if ($cat_row = mysqli_fetch_assoc($cat_res)) {
        $cat_name = htmlspecialchars($cat_row['category_name']);
        $back_url = "products.php?category_id=" . $cat_id;
    }
}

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

$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        $msg = urlencode("Please login to add products to your cart.");
        header("Location: login.php?msg=$msg&redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
    
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }

    if (isset($_SESSION['cart'][$p_id])) {
        $_SESSION['cart'][$p_id]['quantity'] += 1;
    } else {
        $_SESSION['cart'][$p_id] = array(
            'product_id'    => $p_id,
            'product_name'  => $p_name,
            'product_price' => $p_price,
            'product_image' => $p_img,
            'quantity'      => 1
        );
    }

    $user_id = $_SESSION['user_id'];
    $unit_price = floatval($p_price);
    $check_c = mysqli_query($conn, "SELECT * FROM cart WHERE user_id='$user_id' AND product_id='$p_id' AND order_id IS NULL");
    if (mysqli_num_rows($check_c) > 0) {
        $c_row = mysqli_fetch_assoc($check_c);
        $new_qty = $c_row['quantity'] + 1;
        mysqli_query($conn, "UPDATE cart SET quantity = '$new_qty', price = '$unit_price' WHERE user_id='$user_id' AND product_id='$p_id' AND order_id IS NULL");
    } else {
        mysqli_query($conn, "INSERT INTO cart (order_id, user_id, product_id, quantity, price) VALUES (NULL, '$user_id', '$p_id', 1, '$unit_price')");
    }
    
    $success_msg = "<strong>" . $p_name . "</strong> added to cart successfully! 🛒";
}

?>
<?php include 'header.php'; ?>

<?php if (!empty($success_msg)): ?>
<div style="position: fixed; top: 100px; right: 20px; z-index: 9999;" class="alert alert-success alert-dismissible fade show shadow" role="alert">
    <?php echo $success_msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
<!-- ================= PRODUCT DETAILS 1================= -->
<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="<?php echo $back_url; ?>" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to <?php echo $cat_name; ?></a>
    </div>

<div class="row g-4 align-items-stretch">
    <!-- LEFT SIDE -->
    <div class="col-lg-5">
        <div class="glass p-3 p-md-4 h-100 d-flex justify-content-center align-items-center rounded-4 shadow-sm">
            <img src="<?php echo htmlspecialchars($image_src); ?>"
                 class="img-fluid w-100 rounded-3 shadow-sm" style="object-fit: cover; aspect-ratio: 1/1; max-height: 500px;" alt="<?php echo $p_name; ?>">
        </div>
    </div>

    <!-- RIGHT SIDE -->
    <div class="col-lg-7">
        <div class="glass p-4 p-md-5 h-100 rounded-4 shadow-sm d-flex flex-column justify-content-center">
            <h1 class="font-playfair display-5 fw-bold text-dark mb-3"><?php echo $p_name; ?></h1>
            <h2 class="text-pink font-playfair mb-4">Rs. <?php echo number_format($p_price, 2); ?></h2>
            <p class="text-muted mb-4" style="line-height: 1.8; font-size: 1.05rem;">
                <?php echo nl2br($p_desc); ?>
            </p>

            <div class="d-flex flex-column flex-sm-row gap-3 mt-4">
                <form action="" method="POST" class="d-inline w-100">
                    <input type="hidden" name="product_id" value="<?php echo $p_id; ?>">
                    <input type="hidden" name="action" value="increase">
                    <button type="submit" name="add_to_cart" class="btn btn-pink rounded-pill w-100 py-3 fw-bold shadow-sm" style="font-size: 1.1rem; transition: 0.3s;">
                        <i class="bi bi-cart-plus me-2"></i> Add To Cart
                    </button>
                </form>
                <a href="ordernow.php?id=<?php echo $p_id; ?>" class="btn rounded-pill w-100 py-3 fw-bold shadow-sm text-white" style="font-size: 1.1rem; background: #c2185b; transition: 0.3s;">
                    <i class="bi bi-bag-check me-2"></i> Order Now
                </a>
            </div>
        </div>
    </div>
</div>
</div>


<!-- ================= FEATURES ================= -->
<!-- <div class="container text-center py-4">

<div class="row g-4">

    <div class="col-md-6">
        <div class="glass p-4">
            🚚 <h5>Fast Delivery</h5>
        </div>
    </div>

    <div class="col-md-6">
        <div class="glass p-4">
            ⭐ <h5>Premium Quality</h5>
        </div>
    </div>

</div>

</div> -->

<!-- ================= CUSTOMER REVIEWS ================= -->
<?php
// Fetch approved reviews for this product
$reviews_q = mysqli_query($conn, "
    SELECT r.rating, r.comment as review_text, r.created_at, u.user_name 
    FROM feedback r 
    JOIN user u ON r.user_id = u.user_id 
    WHERE r.product_id = $p_id 
    ORDER BY r.created_at DESC
");
$reviews_list = [];
$total_rating = 0;
while ($rev = mysqli_fetch_assoc($reviews_q)) {
    $reviews_list[] = $rev;
    $total_rating += $rev['rating'];
}
$review_count = count($reviews_list);
$avg_rating = $review_count > 0 ? round($total_rating / $review_count, 1) : 0;
?>

<div class="container py-5">
    <div class="glass p-4 p-md-5 rounded-4 shadow-sm">
        <h3 class="font-playfair fw-bold mb-4">
            <i class="bi bi-chat-square-heart me-2 text-pink"></i>Customer Reviews
        </h3>

        <?php if ($review_count > 0): ?>
            <!-- Average Rating Summary -->
            <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded-3" style="background: #fce4ec;">
                <div class="text-center" style="min-width: 80px;">
                    <div class="display-5 fw-bold text-pink"><?= $avg_rating ?></div>
                    <div class="d-flex justify-content-center gap-1 mt-1">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <i class="bi <?= $s <= round($avg_rating) ? 'bi-star-fill text-warning' : 'bi-star text-muted' ?>" style="font-size: 0.9rem;"></i>
                        <?php endfor; ?>
                    </div>
                    <small class="text-muted"><?= $review_count ?> review<?= $review_count !== 1 ? 's' : '' ?></small>
                </div>
                <div class="flex-grow-1">
                    <?php 
                    // Rating distribution
                    for ($bar = 5; $bar >= 1; $bar--):
                        $bar_count = 0;
                        foreach ($reviews_list as $rv) {
                            if ($rv['rating'] == $bar) $bar_count++;
                        }
                        $bar_pct = $review_count > 0 ? round(($bar_count / $review_count) * 100) : 0;
                    ?>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <small class="text-muted" style="width: 18px;"><?= $bar ?></small>
                        <i class="bi bi-star-fill text-warning" style="font-size: 0.7rem;"></i>
                        <div class="progress flex-grow-1" style="height: 8px; background: rgba(0,0,0,0.08); border-radius: 10px;">
                            <div class="progress-bar" role="progressbar" style="width: <?= $bar_pct ?>%; background: linear-gradient(135deg, #ffc107, #ff9800); border-radius: 10px;"></div>
                        </div>
                        <small class="text-muted" style="width: 25px;"><?= $bar_count ?></small>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Individual Reviews -->
            <div class="row g-3">
                <?php foreach ($reviews_list as $rev): ?>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background: #fff5f8; border: 1px solid #fce4ec;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" 
                                 style="width: 38px; height: 38px; background: linear-gradient(135deg, #e91e63, #c2185b); font-size: 0.95rem;">
                                <?= strtoupper(mb_substr($rev['user_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <strong class="d-block" style="font-size: 0.95rem;"><?= htmlspecialchars($rev['user_name']) ?></strong>
                                <small class="text-muted"><?= date('d M Y', strtotime($rev['created_at'])) ?></small>
                            </div>
                        </div>
                        <div class="mb-2">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi <?= $s <= $rev['rating'] ? 'bi-star-fill text-warning' : 'bi-star text-muted' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <?php if (!empty($rev['review_text'])): ?>
                            <p class="mb-0 text-muted" style="font-size: 0.95rem; line-height: 1.6;"><?= htmlspecialchars($rev['review_text']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- No Reviews Yet -->
            <div class="text-center py-4">
                <i class="bi bi-star display-4 text-muted mb-3 d-block"></i>
                <h5 class="fw-bold text-muted">No Reviews Yet</h5>
                <p class="text-muted mb-0">Be the first to review this product after your order is delivered!</p>
            </div>
        <?php endif; ?>
    </div>
</div>


<?php include 'footer.php'; ?>



