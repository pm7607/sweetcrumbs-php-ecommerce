<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Logout | Sweet Crumbs Admin</title>
<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/dashboard.css">
<link rel="stylesheet" href="css/logout.css">
</head>
<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div class="main-content flex-grow-1 d-flex align-items-center justify-content-center" style="min-height: 80vh; background: #f8f5f1;">
        <div style="max-width: 400px; width: 100%;">
            <!-- Logout Card -->
            <div class="text-center" style="background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 15px 40px rgba(139,69,19,0.12);">
                <!-- Top Gradient Banner -->
                <div style="background: linear-gradient(135deg, #8b4513, #a0522d, #cd853f); padding: 35px 30px 30px;">
                    <div style="width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; backdrop-filter: blur(10px);">
                        <i class="bi bi-door-open" style="font-size: 1.8rem; color: #fff;"></i>
                    </div>
                    <h4 class="font-playfair text-white mb-1">Leaving So Soon?</h4>
                    <p class="mb-0" style="color: rgba(255,255,255,0.7); font-size: 0.85rem;">We'll miss you! 👋</p>
                </div>

                <!-- Body -->
                <div style="padding: 30px;">
                    <p class="text-muted mb-4" style="font-size: 0.95rem; line-height: 1.6;">
                        You're about to sign out of the<br>
                        <strong style="color: #8b4513;">SweetCrumbs Admin Panel</strong>
                    </p>

                    <div class="d-grid gap-2">
                        <a href="process_logout.php" class="btn text-white rounded-pill py-2 fw-semibold" 
                           style="background: linear-gradient(135deg, #dc3545, #c82333); border: none; font-size: 0.95rem; transition: all 0.3s;">
                            <i class="bi bi-box-arrow-right me-2"></i>Yes, Logout
                        </a>
                        <a href="dashboard.php" class="btn rounded-pill py-2 fw-semibold" 
                           style="background: transparent; border: 2px solid #8b4513; color: #8b4513; font-size: 0.95rem; transition: all 0.3s;">
                            <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
