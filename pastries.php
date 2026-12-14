<?php
session_start();

// Enable database error handling
mysqli_report(MYSQLI_REPORT_OFF);

// Include database configuration
require_once 'config.php';

// Initialize success notification message
$success_msg = '';

// ==========================================
// HANDLE "ADD TO CART" FORM SUBMISSION
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        $msg = urlencode("Please login to add products to your cart.");
        header("Location: login.php?msg=$msg&redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
    
    $p_id    = $_POST['product_id'] ?? 0;
    $p_name  = $_POST['product_name'] ?? 'Pastry Item';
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

    $success_msg = "<strong>" . htmlspecialchars($p_name) . "</strong> added to cart successfully! 🥐";
}

// Get dynamic cart count
$cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<?php include 'header.php'; ?>

<!-- SUCCESS TOAST NOTIFICATION -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show alert-floating" role="alert">
        <?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!--==================================
            HERO SECTION
===================================-->
<section class="hero-section py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge-pink">Freshly Baked Everyday</span>
                <h1 class="section-title mt-3">Our Delicious Pastries</h1>
                <p class="section-subtitle">
                    Freshly baked pastries made with love and premium ingredients.
                </p>
                <div class="d-flex gap-3 flex-wrap mt-4">
                    <a href="#pastries" class="btn btn-order">Shop Now</a>
                </div>
            </div>

            <!-- <div class="col-lg-6 text-center">
                <img src="images/cake-banner.png" 
                     onerror="this.src='https://placehold.co/600x400?text=Pastry+Banner'" 
                     class="img-fluid hover-up" 
                     alt="Pastry Banner">
            </div> -->
        </div>
    </div>
</section>

<!--==================================
        DYNAMIC PASTRIES GRID
===================================-->
<section class="cakes-section py-5" id="pastries">
    <div class="container"> 
        <div class="row g-4">

            <?php
            if (!$conn) {
                echo '<div class="col-12"><div class="alert alert-danger text-center">Database connection error. Please check config.php</div></div>';
            } else {
                // Fetch products where category name contains 'pastry' or 'pastries'
                $query = "SELECT p.* FROM product p JOIN categories c ON p.category_id = c.category_id WHERE LOWER(c.category_name) LIKE '%pastry%' OR LOWER(c.category_name) LIKE '%pastries%' ORDER BY p.product_id DESC";
                $result = mysqli_query($conn, $query);

                // Fallback query if no category matches, search by product name
                if (!$result || mysqli_num_rows($result) == 0) {
                    $query = "SELECT * FROM product WHERE LOWER(product_name) LIKE '%pastry%' OR LOWER(product_name) LIKE '%danish%' ORDER BY 1 DESC";
                    $result = mysqli_query($conn, $query);
                }

                if ($result && mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {

                        // Flexible database column mappings
                        $p_id    = $row['product_id'] ?? $row['id'] ?? 0;
                        $p_name  = $row['product_name'] ?? $row['name'] ?? $row['title'] ?? 'Delicious Pastry';
                        $p_price = $row['product_price'] ?? $row['price'] ?? 0;
                        $p_img   = trim($row['product_image'] ?? $row['image'] ?? '');

                        // Smart Image Path Resolution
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
                        <!-- DYNAMIC PASTRY CARD -->
                        <div class="col-lg-4 col-md-6">
                            <div class="glass-card cake-card h-100 d-flex flex-column justify-content-between p-3 text-center">
                                
                                <div>
                                    <!-- Image -->
                                    <img src="<?php echo htmlspecialchars($image_src); ?>" 
                                         onerror="this.onerror=null; this.src='https://placehold.co/400x300?text=Pastry+Image';" 
                                         class="card-img-top rounded-4 mb-3"
                                         style="height: 220px; object-fit: cover; width: 100%;" 
                                         alt="<?php echo htmlspecialchars($p_name); ?>">

                                    <!-- Title -->
                                    <h4 class="mb-1 text-capitalize"><?php echo htmlspecialchars($p_name); ?></h4>

                                    <!-- Price -->
                                    <p class="price fw-bold text-pink fs-5 mb-3">₹<?php echo number_format((float)$p_price, 2); ?></p>
                                </div>

                                <div class="d-grid gap-2">
                                    <!-- VIEW DETAILS LINK -->
                                    <a href="pastry_details.php?id=<?php echo $p_id; ?>" class="btn btn-view py-2">
                                        View Details
                                    </a>

                                    <!-- ADD TO CART FORM -->
                                    <form action="pastries.php" method="POST">
                                        <input type="hidden" name="product_id" value="<?php echo $p_id; ?>">
                                        <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($p_name); ?>">
                                        <input type="hidden" name="product_price" value="<?php echo $p_price; ?>">
                                        <input type="hidden" name="product_image" value="<?php echo htmlspecialchars($p_img); ?>">
                                        
                                        <button type="submit" name="add_to_cart" class="btn btn-cart py-2 w-100">
                                            Add To Cart
                                        </button>
                                    </form>
                                </div>

                            </div>
                        </div>
            <?php 
                    } // end while
                } else {
            ?>
                    <!-- Fallback when no pastries exist in DB -->
                    <div class="col-12 text-center py-5">
                        <h3 class="text-muted">No pastries found in database.</h3>
                        <p>Please add products linked to <code>category_id = 11</code> in your database table.</p>
                    </div>
            <?php 
                } // end else
            } 
            ?>

        </div>
    </div>
</section>

<!--==================================
            FOOTER
===================================-->
<footer class="footer">
    <div class="container">
        <div class="row gy-5">

            <!-- About -->
            <div class="col-lg-4 col-md-6">
                <h3 class="footer-logo">🍰 Sweet Crumbs</h3>
                <p>
                    Sweet Crumbs Bakery brings freshness, happiness and unforgettable
                    flavours to every celebration. Every dessert is baked with love
                    and delivered with care.
                </p>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="products.php">Cakes</a></li>
                    <li><a href="pastries.php">Pastries</a></li>
                    <li><a href="gift_hampers.php">Gift Hampers</a></li>
                </ul>
            </div>

            <!-- Customer Service -->
            <div class="col-lg-3 col-md-6">
                <h4>Customer Service</h4>
                <ul class="footer-links">
                    <li><a href="#">Track Order</a></li>
                    <li><a href="#">FAQs</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms & Conditions</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div class="col-lg-3 col-md-6">
                <h4>Contact</h4>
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

        <div class="copyright text-center">
            © <?php echo date('Y'); ?> Sweet Crumbs Bakery | Designed & Developed by Pratik Mehta
        </div>
    </div>
</footer>

<?php include 'footer.php'; ?>

