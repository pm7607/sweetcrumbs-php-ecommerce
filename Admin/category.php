<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';
$admin_id = $_SESSION['admin_id'] ?? 1;

// Enable mysqli exception throwing for try...catch blocks
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function normalize_category_name($name) {
    $name = trim(preg_replace('/\s+/', ' ', $name));
    $lower = strtolower($name);
    
    $mapping = [
        'cake' => 'Cakes',
        'cakes' => 'Cakes',
        'pastry' => 'Pastries',
        'pastries' => 'Pastries',
        'cookie' => 'Cookies',
        'cookies' => 'Cookies',
        'bread' => 'Breads',
        'breads' => 'Breads',
        'fresh bread' => 'Breads',
        'fresh breads' => 'Breads',
        'gift hamper' => 'Gift Hampers',
        'gift hampers' => 'Gift Hampers',
        'chocolate bowl' => 'Chocolate Bowls',
        'chocolate bowls' => 'Chocolate Bowls'
    ];
    
    if (isset($mapping[$lower])) return $mapping[$lower];
    
    return ucwords($lower); // Fallback: Title Case
}

// ==============================================
// 1. PHP BACKEND: Handle ADD Category Form
// ==============================================
if(isset($_POST['add_category']))
{
    $raw_name = trim($_POST['category_name']);
    if(empty($raw_name)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please fill in all required fields', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        exit();
    }
    
    $normalized_name = normalize_category_name($raw_name);
    $category_name = mysqli_real_escape_string($conn, $normalized_name);

    // Check for duplicate category before adding
    $check_dup = mysqli_query($conn, "SELECT * FROM categories WHERE LOWER(category_name) = LOWER('$category_name')");
    if(mysqli_num_rows($check_dup) > 0) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Category already exists!', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        exit();
    }

    $image_name = $_FILES['category_image']['name'];
    $image_tmp  = $_FILES['category_image']['tmp_name'];

    if(empty($image_name)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please Select a Category Image', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        exit();
    }

    $target_dir = "uploads/";
    if(!is_dir($target_dir)){
        mkdir($target_dir, 0777, true);
    }

    $new_image_name = time() . "_" . basename($image_name);
    $target_file    = $target_dir . $new_image_name;

    if(move_uploaded_file($image_tmp, $target_file)) {
        $sql = "INSERT INTO categories (category_name, category_image) 
                VALUES ('$category_name', '$new_image_name')";

        if(mysqli_query($conn, $sql)) {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Category Added Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
            exit();
        }
    } else {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Failed to Upload Image. Please try again.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        exit();
    }
}

// ==============================================
// 2. PHP BACKEND: Handle EDIT/UPDATE Category Form
// ==============================================
if(isset($_POST['update_category']))
{   
    $cat_id        = intval($_POST['category_id']);
    $raw_name = trim($_POST['category_name']);

    if(empty($raw_name)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please fill in all required fields', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        exit();
    }
    
    $normalized_name = normalize_category_name($raw_name);
    $category_name = mysqli_real_escape_string($conn, $normalized_name);
    
    // Check for duplicate category (ignoring current category)
    $check_dup = mysqli_query($conn, "SELECT * FROM categories WHERE LOWER(category_name) = LOWER('$category_name') AND category_id != '$cat_id'");
    if(mysqli_num_rows($check_dup) > 0) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Another category with this name already exists!', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        exit();
    }

    // Check if user uploaded a NEW image
    if(!empty($_FILES['category_image']['name'])) {
        $image_name = $_FILES['category_image']['name'];
        $image_tmp  = $_FILES['category_image']['tmp_name'];

        $target_dir = "uploads/";
        $new_image_name = time() . "_" . basename($image_name);
        $target_file    = $target_dir . $new_image_name;

        if(move_uploaded_file($image_tmp, $target_file)) {
            // Delete old image file
            $old_img_query = mysqli_query($conn, "SELECT category_image FROM categories WHERE category_id = '$cat_id'");
            if($old_row = mysqli_fetch_assoc($old_img_query)) {
                if(!empty($old_row['category_image']) && file_exists("uploads/" . $old_row['category_image'])) {
                    unlink("uploads/" . $old_row['category_image']);
                }
            }
            // Update table with new image
            $sql = "UPDATE categories 
                    SET category_name = '$category_name', 
                        category_image = '$new_image_name' 
                    WHERE category_id = '$cat_id'";
        }
    } else {
        // Update table without changing image
        $sql = "UPDATE categories 
                SET category_name = '$category_name' 
                WHERE category_id = '$cat_id'";
    }

    if(mysqli_query($conn, $sql)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Category Updated Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        exit();
    }
}

// ==============================================
// 3. PHP BACKEND: Handle DELETE Category Action
// ==============================================
if(isset($_GET['delete_id']))
{
    $delete_id = intval($_GET['delete_id']);

    try {
        // Step 1: Fetch image filename first (before removing database record)
        $get_img = mysqli_query($conn, "SELECT category_image FROM categories WHERE category_id = '$delete_id'");
        $img_name = "";
        if($img_row = mysqli_fetch_assoc($get_img)) {
            $img_name = $img_row['category_image'];
        }

        // Step 2: Delete record from database
        $delete_sql = "DELETE FROM categories WHERE category_id = '$delete_id'";
        if(mysqli_query($conn, $delete_sql)) {
            
            // Delete image file from server only after DB row is safely removed
            $img_path = "uploads/" . $img_name;
            if(!empty($img_name) && file_exists($img_path)) {
                unlink($img_path);
            }

            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Category Deleted Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
            exit();
        }

    } catch (mysqli_sql_exception $e) {
        // MySQL Error Code 1451: Foreign Key Constraint Violation (products exist in this category)
        if ($e->getCode() === 1451) {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Cannot delete category! There are products linked to this category. Please delete or reassign those products first.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='category.php'; }); });</script>";
        } else {
            echo "<script>alert('Database Error: " . addslashes($e->getMessage()) . "'); window.location='category.php';</script>";
        }
        exit();
    } catch (Exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.location='category.php';</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard | Sweet Crumbs Bakery</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/cake.css">
</head>

<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>

    <!-- ================= Main Content ================= -->
    <link rel="stylesheet" href="css/category.css">

    <div class="main-content flex-grow-1">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <h2 class="page-title">
                <i class="bi bi-grid-fill"></i> Categories
            </h2>

            <!-- BUTTON TRIGGERS ADD CATEGORY MODAL -->
            <button type="button" class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="bi bi-plus-circle"></i> Add Category
            </button>
        </div>

        <div class="card p-4">

            <!-- FILTER FORM -->
            <form method="GET" action="category.php" class="row mb-4 g-2">
                <div class="col-lg-5 search-box">
                    <input type="text" name="search" class="form-control" placeholder="Search Category" 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </div>

                <div class="col-lg-4">
                    <select name="filter_category" class="form-select">
                        <option value="">ALL CATEGORIES</option>
                          <?php
                          $cat_opts_query = mysqli_query($conn, "SELECT DISTINCT category_name FROM categories ORDER BY category_name ASC");
                          while($cat_opt = mysqli_fetch_assoc($cat_opts_query)) {
                              $opt = htmlspecialchars($cat_opt['category_name']);
                              $selected = (isset($_GET['filter_category']) && $_GET['filter_category'] === $opt) ? 'selected' : '';
                              echo "<option value=\"$opt\" $selected>$opt</option>";
                          }
                          ?>
                    </select>
                </div>

                <div class="col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-add px-3">Filter</button>
                    <?php if(!empty($_GET['filter_category']) || !empty($_GET['search'])): ?>
                        <a href="category.php" class="btn btn-secondary px-3">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Sr</th>
                            <th>Category Image</th>
                            <th>Category Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $where_clauses = [];

                        if (!empty($_GET['filter_category'])) {
                            $filter_cat = mysqli_real_escape_string($conn, $_GET['filter_category']);
                            $where_clauses[] = "LOWER(category_name) = LOWER('$filter_cat')";
                        }

                        if (!empty($_GET['search'])) {
                            $search_term = mysqli_real_escape_string($conn, $_GET['search']);
                            $where_clauses[] = "category_name LIKE '%$search_term%'";
                        }

                        $query = "SELECT * FROM categories";
                        if (count($where_clauses) > 0) {
                            $query .= " WHERE " . implode(" AND ", $where_clauses);
                        }
                        $query .= " ORDER BY category_id DESC";

                        $result = mysqli_query($conn, $query);
                        $categories = []; // Array to store categories for modal loops
                        $count = 0;

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $categories[] = $row;
                                $count++;
                                $db_cat_id = $row['category_id'];
                                $cat_name  = htmlspecialchars($row['category_name']);
                                $cat_img   = htmlspecialchars($row['category_image']);
                                ?>
                                <tr>
                                    <td><?php echo $count; ?></td>
                                    <td>
                                        <img src="uploads/<?php echo $cat_img; ?>" 
                                             alt="<?php echo $cat_name; ?>" 
                                             class="category-img"
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                    </td>
                                    <td><?php echo $cat_name; ?></td>
                                    <td>
                                        <!-- EDIT BUTTON -->
                                        <button type="button" class="action-btn edit-btn" data-bs-toggle="modal" data-bs-target="#editCategoryModal<?php echo $db_cat_id; ?>">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>

                                        <!-- DELETE BUTTON -->
                                        <a href="category.php?delete_id=<?php echo $db_cat_id; ?>" 
                                           class="action-btn delete-btn d-inline-flex align-items-center justify-content-center text-decoration-none"
                                           onclick="return confirm('Are you sure you want to delete category \'<?php echo $cat_name; ?>\'?');">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center py-4'>No categories found. Click 'Add Category' to create one!</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

</div>

<!-- ================= EDIT CATEGORY POP-UP MODALS ================= -->
<!-- Rendered outside table to keep DOM clean and valid -->
<?php foreach ($categories as $cat): 
    $db_cat_id = $cat['category_id'];
    $cat_name  = htmlspecialchars($cat['category_name']);
    $cat_img   = htmlspecialchars($cat['category_image']);
?>
<div class="modal fade" id="editCategoryModal<?php echo $db_cat_id; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $db_cat_id; ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content style-modal" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="editModalLabel<?php echo $db_cat_id; ?>" style="color: #8b4513;">Edit Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="category.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body py-3">
                    
                    <input type="hidden" name="category_id" value="<?php echo $db_cat_id; ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name</label>
                        <input type="text" name="category_name" class="form-control" value="<?php echo $cat_name; ?>" required style="border-radius: 10px; padding: 10px 15px;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Image</label>
                        <div class="d-flex align-items-center mb-2">
                            <img src="uploads/<?php echo $cat_img; ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;" class="me-2">
                            <small class="text-muted">Current Image</small>
                        </div>
                        <input type="file" name="category_image" class="form-control" accept="image/*" style="border-radius: 10px; padding: 10px 15px;">
                        <small class="text-muted fs-7">Leave blank to keep existing image</small>
                    </div>

                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" name="update_category" class="btn btn-add px-4">Update Category</button>
                </div>

            </form>

        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- ================= ADD CATEGORY POP-UP MODAL ================= -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content style-modal" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="addCategoryModalLabel" style="color: #8b4513;">Add New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="category.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body py-3">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name</label>
                        <input type="text" name="category_name" class="form-control" placeholder="e.g. Red Velvet" required style="border-radius: 10px; padding: 10px 15px;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Image</label>
                        <input type="file" name="category_image" class="form-control" accept="image/*" required style="border-radius: 10px; padding: 10px 15px;">
                    </div>

                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" name="add_category" class="btn btn-add px-4">Save Category</button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
