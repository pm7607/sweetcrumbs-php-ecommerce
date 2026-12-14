<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';
$admin_id = $_SESSION['admin_id'] ?? 1;

// ==============================================
// 1. PHP BACKEND: Handle ADD Product Form
// ==============================================


$count=0;
if(isset($_POST['add_product']))
{
    $product_name        = mysqli_real_escape_string($conn, trim($_POST['product_name']));
    $category_id         = intval($_POST['category_id']);
    $product_price       = mysqli_real_escape_string($conn, trim($_POST['product_price']));
    $product_description = mysqli_real_escape_string($conn, trim($_POST['product_description']));

    if(empty($product_name) || empty($category_id) || empty($product_price)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please fill in all required fields', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
        exit();
    }

    $image_name = $_FILES['product_image']['name'];
    $image_tmp  = $_FILES['product_image']['tmp_name'];

    if(empty($image_name)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please Select a Product Image', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
        exit();
    }

    $target_dir = "uploads/";
    if(!is_dir($target_dir)){
        mkdir($target_dir, 0777, true);
    }

    $new_image_name = time() . "_" . basename($image_name);
    $target_file    = $target_dir . $new_image_name;

    if(move_uploaded_file($image_tmp, $target_file)) {
        $sql = "INSERT INTO product (category_id, product_name, product_price, product_description, product_image) 
                VALUES ('$category_id', '$product_name', '$product_price', '$product_description', '$new_image_name')";

        if(mysqli_query($conn, $sql)) {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Product Added Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
            exit();
        } else {
            echo "<script>alert('Error: " . mysqli_error($conn) . "'); window.location='products.php';</script>";
            exit();
        }
    } else {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Failed to Upload Image. Please try again.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
        exit();
    }
}

// ==============================================
// 2. PHP BACKEND: Handle EDIT/UPDATE Product Form
// ==============================================
if(isset($_POST['update_product']))
{   
    $prod_id             = intval($_POST['product_id']);
    $product_name        = mysqli_real_escape_string($conn, trim($_POST['product_name']));
    $category_id         = intval($_POST['category_id']);
    $product_price       = mysqli_real_escape_string($conn, trim($_POST['product_price']));
    $product_description = mysqli_real_escape_string($conn, trim($_POST['product_description']));

    if(empty($product_name) || empty($category_id) || empty($product_price)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please fill in all required fields', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
        exit();
    }

    // Check if user uploaded a NEW image
    if(!empty($_FILES['product_image']['name'])) {
        $image_name = $_FILES['product_image']['name'];
        $image_tmp  = $_FILES['product_image']['tmp_name'];

        $target_dir = "uploads/";
        $new_image_name = time() . "_" . basename($image_name);
        $target_file    = $target_dir . $new_image_name;

        if(move_uploaded_file($image_tmp, $target_file)) {
            // Delete old image file
            $old_img_query = mysqli_query($conn, "SELECT product_image FROM product WHERE product_id = '$prod_id'");
            if($old_row = mysqli_fetch_assoc($old_img_query)) {
                if(!empty($old_row['product_image']) && file_exists("uploads/" . $old_row['product_image'])) {
                    unlink("uploads/" . $old_row['product_image']);
                }
            }
            // Update table with new image
            $sql = "UPDATE product 
                    SET category_id = '$category_id',
                        product_name = '$product_name', 
                        product_price = '$product_price',
                        product_description = '$product_description',
                        product_image = '$new_image_name' 
                    WHERE product_id = '$prod_id'";
        }
    } else {
        // Update table without changing image
        $sql = "UPDATE product 
                SET category_id = '$category_id',
                    product_name = '$product_name', 
                    product_price = '$product_price',
                    product_description = '$product_description'
                WHERE product_id = '$prod_id'";
    }

    if(mysqli_query($conn, $sql)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Product Updated Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
        exit();
    } else {
        echo "<script>alert('Error: " . mysqli_error($conn) . "'); window.location='products.php';</script>";
        exit();
    }
}

// ==============================================
// 3. PHP BACKEND: Handle DELETE Product Action
// ==============================================
if(isset($_GET['delete_id']))
{
    $delete_id = intval($_GET['delete_id']);

    // Get image filename to delete physical file
    $get_img = mysqli_query($conn, "SELECT product_image FROM product WHERE product_id = '$delete_id'");
    if($img_row = mysqli_fetch_assoc($get_img)) {
        $img_path = "uploads/" . $img_row['product_image'];
        if(file_exists($img_path) && !empty($img_row['product_image'])) {
            unlink($img_path);
        }
    }
 
    // Delete record from database
    $delete_sql = "DELETE FROM product WHERE product_id = '$delete_id'";
    if(mysqli_query($conn, $delete_sql)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Product Deleted Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='products.php'; }); });</script>";
        exit();
    } else {
        echo "<script>alert('Error deleting product: " . mysqli_error($conn) . "'); window.location='products.php';</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Products | Sweet Crumbs Bakery</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/cake.css">
    <link rel="stylesheet" href="css/category.css">
</head>

<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    <!-- ================= Main Content ================= -->
    <div class="main-content flex-grow-1">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <h2 class="page-title">
                <i class="bi bi-box-seam-fill"></i> Products
            </h2>

            <!-- BUTTON TRIGGERS ADD PRODUCT MODAL -->
            <button type="button" class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="bi bi-plus-circle"></i> Add Product
            </button>
        </div>

        <div class="card p-4">

            <!-- FILTER FORM -->
            <form method="GET" action="products.php" class="row mb-4 g-2">
                <div class="col-lg-5 search-box">
                    <input type="text" name="search" class="form-control" placeholder="Search Product" 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </div>

                <div class="col-lg-4">
                    <select name="filter_category" class="form-select">
                        <option value="">ALL CATEGORIES</option>
                        <?php
                        $cat_list_query = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
                        while($cat_row = mysqli_fetch_assoc($cat_list_query)) {
                            $selected = (isset($_GET['filter_category']) && $_GET['filter_category'] == $cat_row['category_id']) ? 'selected' : '';
                            echo "<option value='{$cat_row['category_id']}' $selected>" . htmlspecialchars($cat_row['category_name']) . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-add px-3">Filter</button>
                    <?php if(!empty($_GET['filter_category']) || !empty($_GET['search'])): ?>
                        <a href="products.php" class="btn btn-secondary px-3">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Sr</th>
                            <th>Product Image</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // PHP SQL Query with JOIN to fetch Category Name
                        $where_clauses = [];

                        if (!empty($_GET['filter_category'])) {
                            $filter_cat = intval($_GET['filter_category']);
                            $where_clauses[] = "p.category_id = '$filter_cat'";
                        }

                        if (!empty($_GET['search'])) {
                            $search_term = mysqli_real_escape_string($conn, $_GET['search']);
                            $where_clauses[] = "p.product_name LIKE '%$search_term%'";
                        }

                        $query = "SELECT p.*, c.category_name 
                                  FROM product p 
                                  LEFT JOIN categories c ON p.category_id = c.category_id";

                        if (count($where_clauses) > 0) {
                            $query .= " WHERE " . implode(" AND ", $where_clauses);
                        }
                        $query .= " ORDER BY p.product_id DESC";

                        $result = mysqli_query($conn, $query);

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $count=$count+1;
                                $prod_id    = $row['product_id'];
                                $prod_name  = htmlspecialchars($row['product_name']);
                                $cat_id_row = $row['category_id'];
                                $cat_name   = htmlspecialchars($row['category_name'] ?? 'Uncategorized');
                                $prod_price = htmlspecialchars($row['product_price']);
                                $prod_desc  = htmlspecialchars($row['product_description']);
                                $prod_img   = htmlspecialchars($row['product_image']);
                                ?>
                                <tr>
                                    <td><?php echo $count; ?></td>
                                    <td>
                                        <img src="uploads/<?php echo $prod_img; ?>" 
                                             alt="<?php echo $prod_name; ?>" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                    </td>
                                    <td><?php echo $prod_name; ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $cat_name; ?></span></td>
                                    <td style="max-width: 200px;" class="text-truncate">
                                        <?php echo !empty($prod_desc) ? $prod_desc : '<span class="text-muted">-</span>'; ?>
                                    </td>
                                    <td>₹<?php echo $prod_price; ?></td>
                                    <td>
                                        <!-- EDIT BUTTON -->
                                        <button type="button" class="action-btn edit-btn" data-bs-toggle="modal" data-bs-target="#editProductModal<?php echo $prod_id; ?>">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>

                                        <!-- DELETE BUTTON -->
                                        <a href="products.php?delete_id=<?php echo $prod_id; ?>" 
                                           class="action-btn delete-btn d-inline-flex align-items-center justify-content-center text-decoration-none"
                                           onclick="return confirm('Are you sure you want to delete product \'<?php echo $prod_name; ?>\'?');">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </td>
                                </tr>

                                <!-- EDIT PRODUCT POP-UP MODAL -->
                                <div class="modal fade" id="editProductModal<?php echo $prod_id; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content style-modal" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                                            
                                            <div class="modal-header border-0 pb-0">
                                                <h5 class="modal-title fw-bold" style="color: #8b4513;">Edit Product</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>

                                            <form action="products.php" method="POST" enctype="multipart/form-data">
                                                <div class="modal-body py-3">
                                                    
                                                    <input type="hidden" name="product_id" value="<?php echo $prod_id; ?>">

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Product Name</label>
                                                        <input type="text" name="product_name" class="form-control" value="<?php echo $prod_name; ?>" required style="border-radius: 10px; padding: 10px 15px;">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Category</label>
                                                        <select name="category_id" class="form-select" required style="border-radius: 10px; padding: 10px 15px;">
                                                            <?php
                                                            $cats = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
                                                            while($c = mysqli_fetch_assoc($cats)) {
                                                                $sel = ($c['category_id'] == $cat_id_row) ? 'selected' : '';
                                                                echo "<option value='{$c['category_id']}' $sel>{$c['category_name']}</option>";
                                                            }
                                                            ?>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Product Price (₹)</label>
                                                        <input type="text" name="product_price" class="form-control" value="<?php echo $prod_price; ?>" required style="border-radius: 10px; padding: 10px 15px;">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Description</label>
                                                        <textarea name="product_description" class="form-control" rows="3" style="border-radius: 10px; padding: 10px 15px;"><?php echo $prod_desc; ?></textarea>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Product Image</label>
                                                        <div class="d-flex align-items-center mb-2">
                                                            <img src="uploads/<?php echo $prod_img; ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;" class="me-2">
                                                            <small class="text-muted">Current Image</small>
                                                        </div>
                                                        <input type="file" name="product_image" class="form-control" accept="image/*" style="border-radius: 10px; padding: 10px 15px;">
                                                        <small class="text-muted fs-7">Leave blank to keep current image</small>
                                                    </div>

                                                </div>

                                                <div class="modal-footer border-0 pt-0">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                                                    <button type="submit" name="update_product" class="btn btn-add px-4">Update Product</button>
                                                </div>

                                            </form>

                                        </div>
                                    </div>
                                </div>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-4'>No products found. Click 'Add Product' to create one!</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

</div>

<!-- ADD PRODUCT POP-UP MODAL -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content style-modal" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: #8b4513;">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="products.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body py-3">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product Name</label>
                        <input type="text" name="product_name" class="form-control" placeholder="e.g. Chocolate Truffle Cake" required style="border-radius: 10px; padding: 10px 15px;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category_id" class="form-select" required style="border-radius: 10px; padding: 10px 15px;">
                            <option value="">Select Category</option>
                            <?php
                            $add_cats = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
                            while($ac = mysqli_fetch_assoc($add_cats)) {
                                echo "<option value='{$ac['category_id']}'>{$ac['category_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product Price (₹)</label>
                        <input type="text" name="product_price" class="form-control" placeholder="e.g. 599" required style="border-radius: 10px; padding: 10px 15px;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="product_description" class="form-control" placeholder="Enter product description..." rows="3" style="border-radius: 10px; padding: 10px 15px;"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product Image</label>
                        <input type="file" name="product_image" class="form-control" accept="image/*" required style="border-radius: 10px; padding: 10px 15px;">
                    </div>

                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" name="add_product" class="btn btn-add px-4">Save Product</button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
