<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Handle Profile Image Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_image'])) {
    $curr_user_q = mysqli_query($conn, "SELECT profile_image FROM user WHERE user_id='$user_id'");
    $curr_user = mysqli_fetch_assoc($curr_user_q);
    if (!empty($curr_user['profile_image']) && file_exists($curr_user['profile_image'])) {
        unlink($curr_user['profile_image']);
    }
    mysqli_query($conn, "UPDATE user SET profile_image = NULL WHERE user_id='$user_id'");
    $success_msg = "Profile photo removed successfully.";
}

// Handle Profile Update (including photo upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['user_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['user_email']));
    $number = mysqli_real_escape_string($conn, trim($_POST['user_number']));
    $address = mysqli_real_escape_string($conn, trim($_POST['user_address']));
    
    if (!empty($number) && !preg_match('/^[6-9][0-9]{9}$/', $number)) {
        $error_msg = "Please enter a valid 10-digit Indian mobile number.";
    } else {
        // Check if email already exists for a different user
        $check_email = mysqli_query($conn, "SELECT user_id FROM user WHERE user_email='$email' AND user_id != '$user_id'");
        if (mysqli_num_rows($check_email) > 0) {
            $error_msg = "This email address is already in use by another account.";
        } else {
        // Fetch current user details to check old image
        $curr_user_q = mysqli_query($conn, "SELECT profile_image FROM user WHERE user_id='$user_id'");
        $curr_user = mysqli_fetch_assoc($curr_user_q);
        $profile_img_path = $curr_user['profile_image'] ?? null;
        
        $image_updated = false;

        // Handle Profile Image Upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['profile_image']['tmp_name'];
            $file_name = $_FILES['profile_image']['name'];
            $file_size = $_FILES['profile_image']['size'];
            
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Validate MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file_tmp);
            finfo_close($finfo);
            
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
            
            if (!in_array($file_ext, $allowed_exts) || !in_array($mime_type, $allowed_mimes)) {
                $error_msg = "Invalid image file type. Please upload a JPG, PNG, or WebP image.";
            } elseif ($file_size > 5 * 1024 * 1024) {
                $error_msg = "Image file size must be less than 5MB.";
            } else {
                $target_dir = "uploads/profiles/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $new_filename = "profile_" . $user_id . "_" . time() . "_" . rand(100, 999) . "." . $file_ext;
                $target_path = $target_dir . $new_filename;
                
                if (move_uploaded_file($file_tmp, $target_path)) {
                    // Delete old profile image if exists and valid file
                    if (!empty($profile_img_path) && file_exists($profile_img_path) && strpos($profile_img_path, 'default') === false) {
                        @unlink($profile_img_path);
                    }
                    $profile_img_path = $target_path;
                    $image_updated = true;
                } else {
                    $error_msg = "Failed to upload image file.";
                }
            }
        }
        
        if (empty($error_msg)) {
            $img_sql_val = $profile_img_path ? "'" . mysqli_real_escape_string($conn, $profile_img_path) . "'" : "NULL";
            $update_query = "UPDATE user SET user_name='$name', user_email='$email', user_number='$number', user_address='$address', profile_image=$img_sql_val WHERE user_id='$user_id'";
            
            if (mysqli_query($conn, $update_query)) {
                $success_msg = "Your profile has been updated successfully.";
                if ($image_updated) {
                    $act_desc = mysqli_real_escape_string($conn, "Customer $name (ID: $user_id) updated profile photo");
                    
                }
            } else {
                $error_msg = "Error updating profile in database.";
            }
        }
    }
}
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];
    
    if ($new_pass !== $confirm_pass) {
        $error_msg = "Passwords do not match.";
    } elseif (strlen($new_pass) < 8) {
        $error_msg = "Password must be at least 8 characters.";
    } else {
        $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        $new_pass_db = mysqli_real_escape_string($conn, $hashed_pass);
        $update_pass = "UPDATE user SET user_password='$new_pass_db' WHERE user_id='$user_id'";
        if (mysqli_query($conn, $update_pass)) {
            $success_msg = "Password changed successfully.";
        } else {
            $error_msg = "Error changing password.";
        }
    }
}

// Fetch User Info
$user_q = mysqli_query($conn, "SELECT * FROM user WHERE user_id='$user_id'");
$user = mysqli_fetch_assoc($user_q);

$avatar_src = (!empty($user['profile_image']) && file_exists($user['profile_image'])) 
    ? htmlspecialchars($user['profile_image']) 
    : 'image/default_avatar.svg';

include 'header.php';
?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="index.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Home</a>
    </div>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <?php if($success_msg): ?>
                <div class="alert alert-success rounded-pill text-center"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if($error_msg): ?>
                <div class="alert alert-danger rounded-pill text-center"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <!-- VIEW MODE -->
            <div id="view_mode" class="glass p-5 rounded-4 shadow-sm mb-5 text-center">
                <div class="mb-4">
                    <div class="profile-avatar mb-3 mx-auto" style="width: 110px; height: 110px; border-radius: 50%; overflow: hidden; border: 4px solid #fff; box-shadow: 0 5px 15px rgba(233,30,99,0.3); background: #fff0f5;">
                        <img src="<?php echo $avatar_src; ?>" alt="<?php echo htmlspecialchars($user['user_name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                    <h1 class="font-playfair text-pink mb-0"><?php echo htmlspecialchars($user['user_name']); ?></h1>
                    <p class="text-muted"><?php echo htmlspecialchars($user['user_email']); ?></p>
                </div>

                <div class="row text-start mb-4 bg-white p-4 rounded-4 bg-opacity-50">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small fw-bold">Mobile Number</label>
                        <div class="fs-5"><?php echo !empty($user['user_number']) ? htmlspecialchars($user['user_number']) : '<span class="text-muted fst-italic">Not set</span>'; ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small fw-bold">Delivery Address</label>
                        <div class="fs-5"><?php echo !empty($user['user_address']) ? htmlspecialchars($user['user_address']) : '<span class="text-muted fst-italic">Not set</span>'; ?></div>
                    </div>
                </div>

                <button type="button" id="edit_btn" class="btn btn-pink rounded-pill px-5 py-2 mb-3"><i class="bi bi-pencil-square me-2"></i> Edit Profile & Photo</button>
            </div>

            <!-- EDIT MODE (HIDDEN BY DEFAULT) -->
            <div id="edit_mode" style="display: none;">
                <div class="glass p-5 rounded-4 shadow-sm mb-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="font-playfair mb-0">Edit Profile</h3>
                        <button type="button" id="cancel_btn" class="btn-close"></button>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-4 text-center">
                            <div class="mx-auto mb-2" style="width: 90px; height: 90px; border-radius: 50%; overflow: hidden; border: 3px solid #e91e63; background: #fff0f5;">
                                <img src="<?php echo $avatar_src; ?>" id="avatar_preview" alt="Avatar Preview" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <label class="form-label fw-semibold text-pink">Profile Photo</label>
                            <input type="file" name="profile_image" id="profile_image_input" class="form-control rounded-pill px-4" accept="image/jpeg,image/png,image/webp">
                            <small class="text-muted d-block mb-2">Allowed formats: JPG, PNG, WebP (Max 5MB)</small>
                            <?php if (!empty($user['profile_image'])): ?>
                                <button type="submit" name="delete_image" id="deleteImageBtn" class="btn btn-sm btn-outline-danger rounded-pill mt-1" formnovalidate>
                                    <i class="bi bi-trash"></i> Remove Photo
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="user_name" class="form-control rounded-pill px-4" value="<?php echo htmlspecialchars($user['user_name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="user_email" class="form-control rounded-pill px-4" value="<?php echo htmlspecialchars($user['user_email']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mobile Number</label>
                            <input type="tel" name="user_number" class="form-control rounded-pill px-4" value="<?php echo htmlspecialchars($user['user_number'] ?? ''); ?>" required minlength="10" maxlength="10" pattern="[6-9][0-9]{9}">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Delivery Address</label>
                            <textarea name="user_address" class="form-control rounded-4 px-4" rows="3"><?php echo htmlspecialchars($user['user_address'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-pink rounded-pill px-5 py-2 w-100">Save Profile</button>
                    </form>
                </div>
                
                <div class="glass p-5 rounded-4 shadow-sm mb-5">
                    <h3 class="font-playfair mb-4">Change Password</h3>
                    <form method="POST">
                        <div class="mb-3 position-relative">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" id="new_password" class="form-control rounded-pill px-4" required minlength="8">
                            <i class="bi bi-eye-slash position-absolute" id="toggleNew" style="right: 15px; top: 40px; cursor: pointer;"></i>
                        </div>
                        <div class="mb-4 position-relative">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control rounded-pill px-4" required minlength="8">
                            <i class="bi bi-eye-slash position-absolute" id="toggleConfirm" style="right: 15px; top: 40px; cursor: pointer;"></i>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-outline-pink rounded-pill px-5 py-2 w-100">Update Password</button>
                    </form>
                </div>
            </div>

            <div class="text-center d-flex justify-content-center flex-wrap gap-3">
                <a href="my_orders.php" class="btn btn-outline-dark rounded-pill px-5 py-3"><i class="bi bi-box-seam me-2"></i> View My Orders</a>
                <a href="logout.php" class="btn btn-outline-danger rounded-pill px-5 py-3"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </div>
            
        </div>
    </div>
</div>

<script>
    // Toggle View/Edit Mode
    const viewMode = document.getElementById('view_mode');
    const editMode = document.getElementById('edit_mode');
    const editBtn = document.getElementById('edit_btn');
    const cancelBtn = document.getElementById('cancel_btn');

    editBtn.addEventListener('click', () => {
        viewMode.style.display = 'none';
        editMode.style.display = 'block';
    });

    cancelBtn.addEventListener('click', () => {
        editMode.style.display = 'none';
        viewMode.style.display = 'block';
    });

    // Image preview
    const profileImgInput = document.getElementById('profile_image_input');
    const avatarPreview = document.getElementById('avatar_preview');
    if (profileImgInput && avatarPreview) {
        profileImgInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    avatarPreview.src = evt.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Toggle Password Visibility
    function togglePass(toggleId, inputId) {
        const toggle = document.getElementById(toggleId);
        const input = document.getElementById(inputId);
        if(toggle && input) {
            toggle.addEventListener('click', function () {
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                this.classList.toggle('bi-eye');
                this.classList.toggle('bi-eye-slash');
            });
        }
    }
    togglePass('toggleNew', 'new_password');
    togglePass('toggleConfirm', 'confirm_password');
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const delBtn = document.getElementById('deleteImageBtn');
    if(delBtn) {
        delBtn.addEventListener('click', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Remove Photo?',
                text: "Are you sure you want to remove your profile photo?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e91e63',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, remove it!',
                customClass: { popup: 'rounded-4' }
            }).then((result) => {
                if (result.isConfirmed) {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'delete_image';
                    hiddenInput.value = '1';
                    const form = delBtn.closest('form');
                    form.appendChild(hiddenInput);
                    // Form must not validate required fields for delete
                    form.noValidate = true;
                    form.submit();
                }
            });
        });
    }
});
</script>

<?php include 'footer.php'; ?>
