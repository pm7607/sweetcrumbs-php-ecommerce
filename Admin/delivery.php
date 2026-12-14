<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';

$alert_text = '';
$alert_icon = 'success';

// Add a delivery area
if (isset($_POST['add_pincode'])) {
    $pincode   = trim($_POST['pincode'] ?? '');
    $area_name = trim($_POST['area_name'] ?? '');
    $charge    = max(0, floatval($_POST['delivery_charge'] ?? 0));
    $time      = trim($_POST['estimated_time'] ?? '');
    if ($time === '') { $time = '45 mins'; }

    if (!preg_match('/^[0-9]{6}$/', $pincode)) {
        $alert_text = 'Please enter a valid 6-digit pincode.';
        $alert_icon = 'error';
    } else {
        $chk = mysqli_prepare($conn, "SELECT id FROM delivery_areas WHERE pincode = ?");
        mysqli_stmt_bind_param($chk, 's', $pincode);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        $exists = mysqli_stmt_num_rows($chk) > 0;
        mysqli_stmt_close($chk);

        if ($exists) {
            $alert_text = "Pincode $pincode already exists.";
            $alert_icon = 'warning';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO delivery_areas (pincode, area_name, delivery_charge, estimated_time) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssds', $pincode, $area_name, $charge, $time);
            if (mysqli_stmt_execute($stmt)) {
                $alert_text = 'Delivery area added.';
            } else {
                $alert_text = 'Could not add delivery area.';
                $alert_icon = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Delete a delivery area
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM delivery_areas WHERE id = '$id'");
    $alert_text = 'Delivery area deleted.';
}

$res = mysqli_query($conn, "SELECT * FROM delivery_areas ORDER BY pincode");
$areas = [];
while ($row = mysqli_fetch_assoc($res)) {
    $areas[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Areas | Sweet Crumbs Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .page-title { font-family: 'Playfair Display', serif; color: #8b4513; font-weight: 700; font-size: 2rem; }

        .panel-card {
            background: #fff;
            border-radius: 20px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            padding: 25px;
        }
        .panel-title {
            font-family: 'Playfair Display', serif;
            color: #8b4513;
            font-weight: 700;
            font-size: 1.25rem;
            margin-bottom: 20px;
        }
        .form-label { font-weight: 500; font-size: 0.9rem; color: #555; }
        .form-control {
            border-radius: 10px;
            padding: 10px 15px;
            border: 1px solid #eee;
            background: #fafafa;
        }
        .form-control:focus {
            border-color: #f48fb1;
            box-shadow: 0 0 0 0.2rem rgba(233, 30, 99, 0.15);
            background: #fff;
        }

        .btn-add { background: #e91e63; color: white; border-radius: 20px; padding: 10px 20px; font-weight: 500; border: none; }
        .btn-add:hover { background: #d81b60; color: white; }

        .area-table { margin-bottom: 0; }
        .area-table thead th {
            background: #fce4ec;
            color: #8b4513;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            padding: 14px 16px;
        }
        .area-table thead th:first-child { border-radius: 12px 0 0 12px; }
        .area-table thead th:last-child  { border-radius: 0 12px 12px 0; }
        .area-table tbody td { padding: 14px 16px; vertical-align: middle; border-color: #f3f3f3; color: #444; }
        .area-table tbody tr:hover td { background: #fff8fb; }

        .pincode-badge {
            font-family: monospace;
            font-size: 1rem;
            font-weight: 700;
            color: #e91e63;
            letter-spacing: 1px;
        }
        .charge-free { background: #e8f5e9; color: #2e7d32; border-radius: 20px; padding: 4px 12px; font-size: 0.8rem; font-weight: 600; }
        .btn-delete {
            width: 35px; height: 35px;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 50%;
            background: #fff;
            color: #e53935;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            text-decoration: none;
            transition: background 0.2s, color 0.2s;
        }
        .btn-delete:hover { background: #e53935; color: #fff; }
        .count-pill { background: #fce4ec; color: #e91e63; border-radius: 20px; padding: 4px 12px; font-size: 0.8rem; font-weight: 600; }
    </style>
</head>
<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    <div class="main-content flex-grow-1">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-5">
            <h2 class="page-title mb-0">🚚 Delivery Areas</h2>
        </div>

        <div class="row g-4">
            <!-- Add form -->
            <div class="col-lg-4">
                <div class="panel-card">
                    <div class="panel-title"><i class="bi bi-plus-circle me-2" style="color:#e91e63;"></i>Add New Area</div>
                    <form action="delivery.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label">Pincode *</label>
                            <input type="text" name="pincode" class="form-control" required maxlength="6" pattern="[0-9]{6}" title="6-digit pincode" placeholder="e.g. 360001">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Area Name</label>
                            <input type="text" name="area_name" class="form-control" placeholder="e.g. Kalavad Road, Rajkot">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Delivery Charge (₹)</label>
                            <input type="number" name="delivery_charge" class="form-control" value="0.00" step="0.01" min="0">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Estimated Time</label>
                            <input type="text" name="estimated_time" class="form-control" value="45 mins">
                        </div>
                        <button type="submit" name="add_pincode" class="btn btn-add w-100 shadow-sm">
                            <i class="bi bi-plus-lg me-1"></i> Add Area
                        </button>
                    </form>
                </div>
            </div>

            <!-- List -->
            <div class="col-lg-8">
                <div class="panel-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="panel-title mb-0"><i class="bi bi-geo-alt-fill me-2" style="color:#e91e63;"></i>Serviceable Areas</div>
                        <span class="count-pill"><?= count($areas) ?> area<?= count($areas) === 1 ? '' : 's' ?></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table area-table">
                            <thead>
                                <tr>
                                    <th>Pincode</th>
                                    <th>Area</th>
                                    <th>Charge</th>
                                    <th>Time</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($areas)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-5">
                                    <i class="bi bi-truck fs-1 d-block mb-2" style="color:#f48fb1;"></i>No delivery areas yet. Add one using the form.
                                </td></tr>
                            <?php else: foreach ($areas as $row): ?>
                                <tr>
                                    <td><span class="pincode-badge"><?= htmlspecialchars($row['pincode']) ?></span></td>
                                    <td><?= htmlspecialchars($row['area_name'] ?: '—') ?></td>
                                    <td>
                                        <?php if ((float)$row['delivery_charge'] <= 0): ?>
                                            <span class="charge-free">Free</span>
                                        <?php else: ?>
                                            ₹<?= number_format($row['delivery_charge'], 2) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><i class="bi bi-clock me-1 text-muted"></i><?= htmlspecialchars($row['estimated_time']) ?></td>
                                    <td class="text-center">
                                        <a href="delivery.php?delete=<?= (int)$row['id'] ?>" class="btn-delete" title="Delete"
                                           onclick="return confirm('Delete delivery area <?= htmlspecialchars($row['pincode']) ?>?')">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($alert_text !== ''): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    Swal.fire({
        text: <?= json_encode($alert_text) ?>,
        icon: <?= json_encode($alert_icon) ?>,
        confirmButtonColor: '#e91e63',
        customClass: { popup: 'rounded-4' }
    }).then(() => { window.location = 'delivery.php'; });
</script>
<?php endif; ?>
</body>
</html>
