<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';

$admin_id = $_SESSION['admin_id'] ?? 1;
$message = '';
$error = '';

// Handle Profile Update
if (isset($_POST['update_profile'])) {
    $admin_name = mysqli_real_escape_string($conn, trim($_POST['admin_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    if (empty($admin_name) || empty($email)) {
        $error = "Name and Email cannot be empty.";
    } else {
        // Check if email is already taken by another admin
        $chk_sql = "SELECT admin_id FROM admin WHERE admin_email = '$email' AND admin_id != '$admin_id'";
        $chk_res = mysqli_query($conn, $chk_sql);
        if (mysqli_num_rows($chk_res) > 0) {
            $error = "This email is already registered to another admin account.";
        } else {
            // Build update query
            $sql = "UPDATE admin SET admin_name = '$admin_name', admin_email = '$email'";
            
            if (!empty($new_password)) {
                if (strlen($new_password) < 6) {
                    $error = "Password must be at least 6 characters long.";
                } elseif ($new_password !== $confirm_password) {
                    $error = "New Password and Confirm Password do not match.";
                } else {
                    $hashed_password = mysqli_real_escape_string($conn, password_hash($new_password, PASSWORD_DEFAULT));
                    $sql .= ", admin_password = '$hashed_password'";
                }
            }
            
            if (empty($error)) {
                if (mysqli_query($conn, $sql)) {
                    $_SESSION['admin_email'] = $email;
                    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Profile Updated Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='profile.php'; }); });</script>";
                    exit();
                } else {
                    $error = "Database Error: " . mysqli_error($conn);
                }
            }
        }
    }
}

// Fetch current admin details
$admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM admin WHERE admin_id = '$admin_id'"));
$initials = strtoupper(substr($admin['admin_name'] ?: 'Admin', 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile | Sweet Crumbs Bakery Admin</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .profile-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            border: 1px solid rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .profile-header {
            background: linear-gradient(135deg, #2d1e16 0%, #8b4513 100%);
            color: #ffffff;
            padding: 35px 30px;
            position: relative;
        }
        .avatar-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #e91e63;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 700;
            border: 4px solid rgba(255,255,255,0.3);
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }
        .btn-save {
            background-color: #8b4513;
            color: #ffffff;
            border-radius: 30px;
            padding: 12px 30px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-save:hover {
            background-color: #6a340d;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139,69,19,0.3);
        }
        .form-control {
            border-radius: 12px;
            padding: 12px 18px;
            border: 1.5px solid #e2e8f0;
        }
        .form-control:focus {
            border-color: #8b4513;
            box-shadow: 0 0 0 3px rgba(139,69,19,0.15);
        }
        .input-group-text {
            border-radius: 12px 0 0 12px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-right: none;
        }
        .input-group .form-control {
            border-radius: 0 12px 12px 0;
        }
    </style>
</head>
<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content flex-grow-1">
        <div class="container py-4" style="max-width: 850px;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="page-title fw-bold text-dark m-0"><i class="bi bi-person-circle text-danger me-2"></i>Admin Profile Settings</h2>
                <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill px-3"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
            </div>

            <?php if (!empty($error)): ?>
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <div class="profile-card mb-5">
                <!-- Profile Header Banner -->
                <div class="profile-header d-flex flex-column flex-sm-row align-items-center gap-4">
                    <div class="avatar-circle">
                        <?= $initials ?>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-1"><?= htmlspecialchars($admin['admin_name']) ?></h3>
                        <p class="mb-1 text-white-50"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($admin['admin_email']) ?></p>
                        <span class="badge bg-success rounded-pill px-3 py-1"><i class="bi bi-shield-check me-1"></i>System Administrator (Active)</span>
                    </div>
                </div>

                <!-- Profile Form -->
                <div class="p-4 p-md-5">
                    <form action="profile.php" method="POST" id="profileForm">
                        <div class="row g-4">
                            
                            <div class="col-12">
                                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-person-lines-fill text-pink me-2" style="color: #e91e63;"></i>Personal Information</h5>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold text-secondary">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person text-muted"></i></span>
                                    <input type="text" name="admin_name" class="form-control" value="<?= htmlspecialchars($admin['admin_name']) ?>" required>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold text-secondary">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['admin_email']) ?>" required>
                                </div>
                            </div>

                            <div class="col-12 mt-4">
                                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-lock-fill text-pink me-2" style="color: #e91e63;"></i>Security & Password</h5>
                                <p class="text-muted small mb-3">Leave password fields blank if you do not wish to change your password.</p>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold text-secondary">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key text-muted"></i></span>
                                    <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Min. 6 characters">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass('new_password', this)" style="border-radius: 0 12px 12px 0;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold text-secondary">Confirm New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key-fill text-muted"></i></span>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter new password">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass('confirm_password', this)" style="border-radius: 0 12px 12px 0;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-12 text-end pt-3">
                                <button type="submit" name="update_profile" class="btn btn-save shadow">
                                    <i class="bi bi-check2-circle me-1"></i> Save Changes
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePass(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>
</body>
</html>
