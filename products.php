<?php
session_start();

// Enable database error handling
mysqli_report(MYSQLI_REPORT_OFF);

// Include database configuration
require_once 'config.php';

// Fetch current category info
$current_category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$current_category_name = "All Products";
$page_subtitle = "Explore our handcrafted premium products made fresh daily.";

if ($current_category_id > 0) {
    $cat_q = mysqli_query($conn, "SELECT category_name FROM categories WHERE category_id = '$current_category_id'");
    if ($cat_row = mysqli_fetch_assoc($cat_q)) {
        $current_category_name = htmlspecialchars($cat_row['category_name']);
        $page_subtitle = "Delicious " . $current_category_name . " baked just for you.";
    }
}

// Initialize feedback message variable
$success_msg = '';

// ==========================================
// HANDLE "ADD TO CART" BUTTON SUBMISSION
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if(!isset($_SESSION['user_id'])){
        $msg = urlencode("Please login to add products to your cart.");
        header("Location: login.php?msg=$msg&redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
    
    $p_id    = $_POST['product_id'] ?? 0;
    $p_name  = $_POST['product_name'] ?? 'Cake Item';
    $p_price = $_POST['product_price'] ?? 0;
    $p_img   = $_POST['product_image'] ?? '';

    // Initialize session cart array if not existing
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }

    // Increment item quantity if already in cart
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

    $success_msg = "<strong>" . htmlspecialchars($p_name) . "</strong> added to cart successfully! 🍰";
}

// Get dynamic cart count
$cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<?php include 'header.php'; ?>

<!-- SUCCESS NOTIFICATION TOAST -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show alert-floating" role="alert">
        <?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!--==================================
        HERO SECTION
===================================-->
<section class="hero-section py-4">
    <div class="container text-center">
        <span class="badge-pink">Freshly Baked Everyday</span>
        <h1 class="section-title mt-2 text-capitalize"><?php echo $current_category_name; ?></h1>
        <p class="section-subtitle">
            <?php echo $page_subtitle; ?>
        </p>
    </div>
</section>

<!--==================================
        DYNAMIC CAKES GRID
===================================-->
<section class="cakes-section py-4" id="cakes">
    <div class="container">
    <div class="mb-4">
        <!-- <a href="categories.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Categories</a> -->
         <a href="categories.php" class="btn-back"><i class="bi bi-arrow-left me-1" style="color: #730a4d;"></i></i> Back to Categories</a>
    </div>
        <div class="row g-4">

            <?php
            if (!$conn) {
                echo '<div class="col-12"><div class="alert alert-danger text-center">Database connection failed. Please check config.php</div></div>';
            } else {
                if ($current_category_id > 0) {
                    $query = "SELECT * FROM product WHERE category_id = '$current_category_id' ORDER BY product_id DESC";
                } else {
                    $query = "SELECT * FROM product ORDER BY product_id DESC";
                }
                
                $result = mysqli_query($conn, $query);

                if (!$result) {
                    echo '<div class="col-12"><div class="alert alert-danger text-center">Query Error: ' . mysqli_error($conn) . '</div></div>';
                } elseif (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {

                        $p_id    = $row['product_id'] ?? $row['id'] ?? 0;
                        $p_name  = $row['product_name'] ?? $row['name'] ?? 'Delicious Cake';
                        $p_price = $row['product_price'] ?? $row['price'] ?? 0;
                        $p_img   = trim($row['product_image'] ?? $row['image'] ?? '');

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
                        <!-- DYNAMIC CAKE CARD -->
                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="cake-card glass hover-up text-center p-3 h-100 d-flex flex-column justify-content-between">
                                
                                <div>
                                    <!-- Cake Image -->
                                    <img src="<?php echo htmlspecialchars($image_src); ?>" 
                                         onerror="this.onerror=null; this.src='https://placehold.co/400x300?text=Cake+Image';"
                                         class="img-fluid rounded-4 mb-3" 
                                         style="height: 220px; width: 100%; object-fit: cover;" 
                                         alt="<?php echo htmlspecialchars($p_name); ?>">

                                    <!-- Cake Title -->
                                    <h4 class="mb-1 text-capitalize"><?php echo htmlspecialchars($p_name); ?></h4>

                                    <!-- Cake Price -->
                                    <div class="price mb-3 fw-bold text-pink fs-5">₹<?php echo number_format((float)$p_price, 2); ?></div>
                                </div>

                                <div>
                                    <!-- VIEW DETAILS BUTTON -->
                                    <a href="product_details.php?id=<?php echo $p_id; ?>" class="btn btn-view py-2 mb-2 w-100">
                                        View Details
                                    </a>

                                    <!-- ADD TO CART FORM -->
                                    <form method="POST">
                                        <input type="hidden" name="product_id" value="<?php echo $p_id; ?>">
                                        <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($p_name); ?>">
                                        <input type="hidden" name="product_price" value="<?php echo $p_price; ?>">
                                        <input type="hidden" name="product_image" value="<?php echo htmlspecialchars($p_img); ?>">
                                        
                                        <!-- <button type="submit" name="add_to_cart" class="btn btn-cart py-2 w-100">
                                            Add To Cart
                                        </button> -->
                                        <button type="submit" name="add_to_cart" class="btn py-2 w-100" style="background-color: #ba005d; border-color: #ff69b4; color: #fff;"> Add To Cart </button>
                                    </form>
                                </div>

                            </div>
                        </div>
            <?php 
                    } // end while
                } else {
            ?>
                    <!-- <div class="col-12 text-center py-5">
                        <h3 class="text-muted">No cakes found in database.</h3>
                        <p>Make sure cakes are assigned <code>category_id = 10</code> in your database.</p>
                    </div> -->
            <?php 
                } // end else
            } 
            ?>

        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
