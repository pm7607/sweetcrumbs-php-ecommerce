<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';

// Handle Activate / Deactivate Toggle
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $status = intval($_GET['toggle_status']);
    mysqli_query($conn, "UPDATE coupons SET is_active = $status WHERE id = $id");
    header("Location: coupons.php?success=status_updated");
    exit();
}

// Handle Add / Edit
if (isset($_POST['save_coupon'])) {
    $id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;
    $code = strtoupper(mysqli_real_escape_string($conn, trim($_POST['code'])));
    $offer_name = mysqli_real_escape_string($conn, trim($_POST['offer_name']));
    $type = mysqli_real_escape_string($conn, $_POST['discount_type']);
    $value = floatval($_POST['discount_value']);
    $min_order = floatval($_POST['min_order_value']);
    $offer_type = mysqli_real_escape_string($conn, $_POST['offer_type']);
    $max_uses = intval($_POST['max_uses_per_user']);
    
    if ($id > 0) {
        $sql = "UPDATE coupons SET code='$code', offer_name='$offer_name', discount_type='$type', discount_value='$value', min_order_value='$min_order', offer_type='$offer_type', max_uses_per_user='$max_uses' WHERE id=$id";
    } else {
        $sql = "INSERT INTO coupons (code, offer_name, discount_type, discount_value, min_order_value, offer_type, max_uses_per_user, is_active) 
                VALUES ('$code', '$offer_name', '$type', '$value', '$min_order', '$offer_type', '$max_uses', 1)";
    }
    
    if(mysqli_query($conn, $sql)) {
        header("Location: coupons.php?success=saved");
        exit();
    } else {
        $error = "Error saving coupon: " . mysqli_error($conn);
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM coupons WHERE id='$id'");
    header("Location: coupons.php?success=deleted");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Offers & Discounts | Sweet Crumbs Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .page-title { font-family: 'Playfair Display', serif; color: #8b4513; font-weight: 700; font-size: 2rem; }
        
        .offer-card {
            background: #fff;
            border-radius: 20px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden;
            position: relative;
        }
        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .offer-header {
            background: linear-gradient(135deg, #fce4ec 0%, #f8bbd0 100%);
            padding: 20px;
            border-bottom: 2px dashed #f48fb1;
            position: relative;
        }
        .offer-header.inactive {
            background: linear-gradient(135deg, #f5f5f5 0%, #e0e0e0 100%);
            border-bottom: 2px dashed #bdbdbd;
        }
        .offer-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #e91e63;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .offer-badge.inactive { background: #9e9e9e; }
        .offer-code { font-family: monospace; font-size: 1.5rem; font-weight: 700; color: #e91e63; letter-spacing: 2px; }
        .inactive .offer-code { color: #616161; }
        
        .offer-body { padding: 20px; }
        .stat-box {
            background: #fafafa;
            border-radius: 12px;
            padding: 10px;
            text-align: center;
            border: 1px solid #eee;
        }
        .stat-val { font-size: 1.2rem; font-weight: 700; color: #8b4513; }
        .stat-label { font-size: 0.75rem; color: #777; text-transform: uppercase; letter-spacing: 1px; }
        
        .switch {
          position: relative;
          display: inline-block;
          width: 50px;
          height: 24px;
        }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
          position: absolute;
          cursor: pointer;
          top: 0; left: 0; right: 0; bottom: 0;
          background-color: #ccc;
          transition: .4s;
          border-radius: 34px;
        }
        .slider:before {
          position: absolute;
          content: '';
          height: 18px;
          width: 18px;
          left: 3px;
          bottom: 3px;
          background-color: white;
          transition: .4s;
          border-radius: 50%;
        }
        input:checked + .slider { background-color: #4caf50; }
        input:checked + .slider:before { transform: translateX(26px); }
        
        .btn-add { background: #e91e63; color: white; border-radius: 20px; padding: 8px 20px; font-weight: 500; }
        .btn-add:hover { background: #d81b60; color: white; }
    </style>
</head>
<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    <div class="main-content flex-grow-1">
        
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-5">
            <h2 class="page-title mb-0">🎟️ Offers & Discounts</h2>
            <button class="btn btn-add shadow-sm" data-bs-toggle="modal" data-bs-target="#couponModal" onclick="resetForm()">
                <i class="bi bi-plus-lg me-1"></i> Create Offer
            </button>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Changes saved successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php
            // Fetch coupons and usage stats
            $query = "SELECT c.*, 
                             (SELECT COUNT(*) FROM coupon_usage cu WHERE cu.coupon_id = c.id) as total_uses,
                             (SELECT SUM(discount_amount) FROM coupon_usage cu WHERE cu.coupon_id = c.id) as total_discounted
                      FROM coupons c ORDER BY is_active DESC, id DESC";
            $res = mysqli_query($conn, $query);
            
            while ($row = mysqli_fetch_assoc($res)) {
                $is_active = $row['is_active'];
                $status_class = $is_active ? '' : 'inactive';
                $val_display = $row['discount_type'] == 'percentage' ? floatval($row['discount_value']).'%' : '₹'.floatval($row['discount_value']);
                $uses = $row['total_uses'];
                $saved = $row['total_discounted'] ?? 0;
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="offer-card h-100 d-flex flex-column">
                    <div class="offer-header <?= $status_class ?>">
                        <div class="offer-badge <?= $status_class ?>"><?= $is_active ? 'Active' : 'Inactive' ?></div>
                        <div class="small fw-bold text-dark mb-1"><?= htmlspecialchars($row['offer_name'] ?: 'Discount Coupon') ?></div>
                        <div class="offer-code"><?= htmlspecialchars($row['code']) ?></div>
                        <div class="text-dark fw-bold mt-2 fs-5"><?= $val_display ?> OFF</div>
                    </div>
                    
                    <div class="offer-body flex-grow-1">
                        <ul class="list-unstyled small text-muted mb-4">
                            <li class="mb-2"><i class="bi bi-tag-fill me-2 text-pink" style="color: #e91e63;"></i> <strong>Type:</strong> <?= ucfirst(str_replace('_', ' ', $row['offer_type'] ?: 'Standard')) ?></li>
                            <li class="mb-2"><i class="bi bi-cart-check-fill me-2 text-pink" style="color: #e91e63;"></i> <strong>Min Order:</strong> ₹<?= number_format($row['min_order_value'] ?? 0, 2) ?></li>
                            <li class="mb-2"><i class="bi bi-person-badge-fill me-2 text-pink" style="color: #e91e63;"></i> <strong>Max Uses/User:</strong> <?= $row['max_uses_per_user'] > 0 ? $row['max_uses_per_user'] : 'Unlimited' ?></li>
                        </ul>
                        
                        <div class="row g-2 mb-4">
                            <div class="col-6">
                                <div class="stat-box">
                                    <div class="stat-val"><?= $uses ?></div>
                                    <div class="stat-label">Total Uses</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-box">
                                    <div class="stat-val">₹<?= number_format($saved, 0) ?></div>
                                    <div class="stat-label">Total Saved</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex flex-wrap justify-content-between align-items-center mt-auto border-top pt-3">
                            <div class="d-flex align-items-center gap-2">
                                <label class="switch mb-0">
                                    <input type="checkbox" onchange="window.location.href='coupons.php?toggle_status=<?= $is_active ? 0 : 1 ?>&id=<?= $row['id'] ?>'" <?= $is_active ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                                <span class="small fw-bold text-muted"><?= $is_active ? 'Enabled' : 'Disabled' ?></span>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-light rounded-circle text-primary shadow-sm" style="width: 35px; height: 35px;" 
                                        onclick='editCoupon(<?= json_encode($row) ?>)'>
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <a href="coupons.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-light rounded-circle text-danger shadow-sm" style="width: 35px; height: 35px;"
                                   onclick="return confirm('Are you sure you want to permanently delete this offer? Historical usage data may be affected.')">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>

    </div>
</div>

<!-- Add/Edit Coupon Modal -->
<div class="modal fade" id="couponModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold font-playfair" id="modalTitle" style="color: #e91e63;">Create New Offer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="coupons.php" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="coupon_id" id="coupon_id" value="0">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Coupon Code</label>
                            <input type="text" name="code" id="code" class="form-control" required placeholder="e.g. WELCOME100" style="text-transform: uppercase;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Offer Name</label>
                            <input type="text" name="offer_name" id="offer_name" class="form-control" placeholder="e.g. First Order Discount">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Discount Type</label>
                            <select name="discount_type" id="discount_type" class="form-select">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (₹)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Discount Value</label>
                            <input type="number" name="discount_value" id="discount_value" class="form-control" required step="0.01">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Minimum Order (₹)</label>
                            <input type="number" name="min_order_value" id="min_order_value" class="form-control" value="0" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Max Uses Per User (0 = unlmt)</label>
                            <input type="number" name="max_uses_per_user" id="max_uses_per_user" class="form-control" value="0">
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-muted">Offer Category (Rules Engine)</label>
                            <select name="offer_type" id="offer_type" class="form-select">
                                <option value="standard">Standard / General</option>
                                <option value="first_order">First Order Only</option>
                                <option value="group_discount">Group / Bulk Discount</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_coupon" class="btn btn-add rounded-pill px-4">Save Offer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Create New Offer';
    document.getElementById('coupon_id').value = '0';
    document.getElementById('code').value = '';
    document.getElementById('offer_name').value = '';
    document.getElementById('discount_type').value = 'percentage';
    document.getElementById('discount_value').value = '';
    document.getElementById('min_order_value').value = '0';
    document.getElementById('max_uses_per_user').value = '0';
    document.getElementById('offer_type').value = 'standard';
}

function editCoupon(data) {
    document.getElementById('modalTitle').innerText = 'Edit Offer';
    document.getElementById('coupon_id').value = data.id;
    document.getElementById('code').value = data.code;
    document.getElementById('offer_name').value = data.offer_name;
    document.getElementById('discount_type').value = data.discount_type;
    document.getElementById('discount_value').value = data.discount_value;
    document.getElementById('min_order_value').value = data.min_order_value;
    document.getElementById('max_uses_per_user').value = data.max_uses_per_user;
    document.getElementById('offer_type').value = data.offer_type;
    
    new bootstrap.Modal(document.getElementById('couponModal')).show();
}
</script>
</body>
</html>

