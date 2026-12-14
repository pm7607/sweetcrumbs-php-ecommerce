<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';

// ==============================================
// 1. DATE FILTER PROCESSING
// ==============================================
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'this_month';
$today = date('Y-m-d');

switch ($date_filter) {
    case 'today':
        $start_date = $today;
        $end_date = $today;
        $filter_label = "Today (" . date('d M Y') . ")";
        break;
    case 'yesterday':
        $start_date = date('Y-m-d', strtotime('-1 day'));
        $end_date = $start_date;
        $filter_label = "Yesterday (" . date('d M Y', strtotime('-1 day')) . ")";
        break;
    case 'last_7_days':
        $start_date = date('Y-m-d', strtotime('-6 days'));
        $end_date = $today;
        $filter_label = "Last 7 Days (" . date('d M', strtotime($start_date)) . " - " . date('d M Y') . ")";
        break;
    case 'last_30_days':
        $start_date = date('Y-m-d', strtotime('-29 days'));
        $end_date = $today;
        $filter_label = "Last 30 Days (" . date('d M', strtotime($start_date)) . " - " . date('d M Y') . ")";
        break;
    case 'this_month':
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        $filter_label = "This Month (" . date('M Y') . ")";
        break;
    case 'custom':
        $start_date = !empty($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
        $end_date = !empty($_GET['end_date']) ? $_GET['end_date'] : $today;
        $filter_label = "Custom Range (" . date('d M Y', strtotime($start_date)) . " - " . date('d M Y', strtotime($end_date)) . ")";
        break;
    default:
        $date_filter = 'this_month';
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        $filter_label = "This Month (" . date('M Y') . ")";
        break;
}

$start_datetime = $start_date . " 00:00:00";
$end_datetime = $end_date . " 23:59:59";

// Helper function to safely fetch single aggregated numeric value
function fetch_val($conn, $query, $key) {
    $res = mysqli_query($conn, $query);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        return $row[$key] ?? 0;
    }
    return 0;
}

// ==============================================
// 2. FETCH 16 KPI METRICS (ALL DATABASE DRIVEN)
// ==============================================

// Revenue KPIs
$kpi_total_revenue   = fetch_val($conn, "SELECT SUM(total_amount) as val FROM `order` WHERE order_status='Delivered' AND order_date BETWEEN '$start_datetime' AND '$end_datetime'", 'val');
$kpi_today_revenue   = fetch_val($conn, "SELECT SUM(total_amount) as val FROM `order` WHERE order_status='Delivered' AND DATE(order_date) = CURDATE()", 'val');
$kpi_week_revenue    = fetch_val($conn, "SELECT SUM(total_amount) as val FROM `order` WHERE order_status='Delivered' AND YEARWEEK(order_date, 1) = YEARWEEK(CURDATE(), 1)", 'val');
$kpi_month_revenue   = fetch_val($conn, "SELECT SUM(total_amount) as val FROM `order` WHERE order_status='Delivered' AND MONTH(order_date) = MONTH(CURDATE()) AND YEAR(order_date) = YEAR(CURDATE())", 'val');

// Order Status KPIs
$kpi_total_orders     = fetch_val($conn, "SELECT COUNT(*) as val FROM `order` WHERE order_date BETWEEN '$start_datetime' AND '$end_datetime'", 'val');
$kpi_pending_orders   = fetch_val($conn, "SELECT COUNT(*) as val FROM `order` WHERE order_status='Pending' AND order_date BETWEEN '$start_datetime' AND '$end_datetime'", 'val');
$kpi_accepted_orders  = fetch_val($conn, "SELECT COUNT(*) as val FROM `order` WHERE order_status='Accepted' AND order_date BETWEEN '$start_datetime' AND '$end_datetime'", 'val');
$kpi_rejected_orders  = fetch_val($conn, "SELECT COUNT(*) as val FROM `order` WHERE order_status='Rejected' AND order_date BETWEEN '$start_datetime' AND '$end_datetime'", 'val');
$kpi_cancelled_orders = fetch_val($conn, "SELECT COUNT(*) as val FROM `order` WHERE order_status='Cancelled' AND order_date BETWEEN '$start_datetime' AND '$end_datetime'", 'val');
$kpi_delivered_orders = fetch_val($conn, "SELECT COUNT(*) as val FROM `order` WHERE order_status='Delivered' AND order_date BETWEEN '$start_datetime' AND '$end_datetime'", 'val');

// Customer KPIs
$kpi_total_customers = fetch_val($conn, "SELECT COUNT(*) as val FROM user", 'val');
$kpi_new_customers   = fetch_val($conn, "SELECT COUNT(*) as val FROM user WHERE created_at BETWEEN '$start_datetime' AND '$end_datetime'", 'val');

// Product & Inventory KPIs
$kpi_total_products  = fetch_val($conn, "SELECT COUNT(*) as val FROM product", 'val');
$kpi_active_products = fetch_val($conn, "SELECT COUNT(*) as val FROM product WHERE is_active = 1", 'val');
$kpi_out_of_stock    = fetch_val($conn, "SELECT COUNT(*) as val FROM product WHERE stock = 0", 'val');
$kpi_low_stock       = fetch_val($conn, "SELECT COUNT(*) as val FROM product WHERE stock > 0 AND stock <= low_stock_threshold", 'val');

// ==============================================
// 3. FETCH CHART DATA
// ==============================================

// Revenue Chart Data (Daily)
$rev_chart_res = mysqli_query($conn, "
    SELECT DATE(order_date) as order_day, SUM(total_amount) as daily_revenue 
    FROM `order` 
    WHERE order_status = 'Delivered' AND order_date BETWEEN '$start_datetime' AND '$end_datetime' 
    GROUP BY DATE(order_date) 
    ORDER BY DATE(order_date) ASC
");
$rev_labels = [];
$rev_data = [];
while ($r = mysqli_fetch_assoc($rev_chart_res)) {
    $rev_labels[] = date('d M', strtotime($r['order_day']));
    $rev_data[] = (float)$r['daily_revenue'];
}

// Orders Chart Data (Daily)
$orders_chart_res = mysqli_query($conn, "
    SELECT DATE(order_date) as order_day, COUNT(*) as daily_count 
    FROM `order` 
    WHERE order_date BETWEEN '$start_datetime' AND '$end_datetime' 
    GROUP BY DATE(order_date) 
    ORDER BY DATE(order_date) ASC
");
$ord_labels = [];
$ord_data = [];
while ($r = mysqli_fetch_assoc($orders_chart_res)) {
    $ord_labels[] = date('d M', strtotime($r['order_day']));
    $ord_data[] = (int)$r['daily_count'];
}

// Order Status Distribution Chart
$status_chart_res = mysqli_query($conn, "
    SELECT order_status, COUNT(*) as cnt 
    FROM `order` 
    WHERE order_date BETWEEN '$start_datetime' AND '$end_datetime' 
    GROUP BY order_status
");
$status_labels = [];
$status_data = [];
while ($r = mysqli_fetch_assoc($status_chart_res)) {
    $status_labels[] = $r['order_status'];
    $status_data[] = (int)$r['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dynamic Admin Dashboard | Sweet Crumbs Bakery</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .kpi-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border: 1px solid rgba(0,0,0,0.04);
            position: relative;
            overflow: hidden;
        }
        .kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.09);
        }
        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 12px;
        }
        .kpi-title {
            font-size: 0.85rem;
            font-weight: 600;
            color: #71717a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .kpi-value {
            font-size: 1.6rem;
            font-weight: 700;
            color: #27272a;
            margin: 0;
        }
        .filter-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.05);
        }
        .section-header {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: #2d1e16;
            margin-top: 25px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-header i {
            color: #8b4513;
        }
    </style>
</head>

<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>

    <!-- ================= Main Content ================= -->
    <div class="main-content flex-grow-1">

        <!-- Topbar -->
        <nav class="navbar bg-white shadow-sm rounded-4 px-3 px-md-4 py-3 mb-4">
            <div>
                <h3 class="mb-1 fw-bold text-dark">
                    📊 Bakery Management Dashboard
                </h3>
                <small class="text-muted">
                    Showing real-time data for <strong><?= htmlspecialchars($filter_label) ?></strong>
                </small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-dark fs-6 rounded-pill px-3 py-2">
                    <i class="bi bi-clock me-1"></i> <?= date('d M Y') ?>
                </span>
            </div>
        </nav>

        <!-- Date Filters Bar -->
        <div class="filter-card mb-4">
            <form method="GET" action="dashboard.php" class="row g-3 align-items-center">
                <div class="col-12 col-md-auto">
                    <label class="fw-semibold text-secondary me-2"><i class="bi bi-funnel-fill text-primary"></i> Date Filter:</label>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <select name="date_filter" id="date_filter_select" class="form-select rounded-pill px-3" onchange="toggleCustomDates(this.value)">
                        <option value="today" <?= $date_filter == 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="yesterday" <?= $date_filter == 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                        <option value="last_7_days" <?= $date_filter == 'last_7_days' ? 'selected' : '' ?>>Last 7 Days</option>
                        <option value="last_30_days" <?= $date_filter == 'last_30_days' ? 'selected' : '' ?>>Last 30 Days</option>
                        <option value="this_month" <?= $date_filter == 'this_month' ? 'selected' : '' ?>>This Month</option>
                        <option value="custom" <?= $date_filter == 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-5 custom-date-container" style="display: <?= $date_filter == 'custom' ? 'block' : 'none' ?>;">
                    <div class="d-flex align-items-center gap-2">
                        <input type="date" name="start_date" class="form-control rounded-pill" value="<?= htmlspecialchars($start_date) ?>">
                        <span class="text-muted">to</span>
                        <input type="date" name="end_date" class="form-control rounded-pill" value="<?= htmlspecialchars($end_date) ?>">
                    </div>
                </div>
                <div class="col-12 col-md-auto">
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: #8b4513; border: none;">
                        <i class="bi bi-check2-circle me-1"></i> Apply Filter
                    </button>
                    <?php if ($date_filter !== 'this_month'): ?>
                        <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill px-3 ms-1">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- ================= 4 CORE ESSENTIAL KPI CARDS ================= -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="kpi-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-title">Total Revenue</div>
                        <div class="kpi-icon bg-success-subtle text-success mb-0"><i class="bi bi-currency-rupee"></i></div>
                    </div>
                    <div class="kpi-value text-success">₹<?= number_format($kpi_total_revenue, 2) ?></div>
                    <small class="text-muted"><i class="bi bi-calendar-check me-1"></i><?= htmlspecialchars($filter_label) ?></small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="kpi-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-title">Total Orders</div>
                        <div class="kpi-icon bg-primary-subtle text-primary mb-0"><i class="bi bi-bag-check-fill"></i></div>
                    </div>
                    <div class="kpi-value"><?= $kpi_total_orders ?></div>
                    <small class="text-warning fw-semibold"><i class="bi bi-hourglass-split me-1"></i><?= $kpi_pending_orders ?> Pending Orders</small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="kpi-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-title">Active Products</div>
                        <div class="kpi-icon bg-warning-subtle text-warning mb-0"><i class="bi bi-box-seam-fill"></i></div>
                    </div>
                    <div class="kpi-value"><?= $kpi_active_products ?> / <?= $kpi_total_products ?></div>
                    <small class="<?= $kpi_low_stock > 0 ? 'text-danger' : 'text-success' ?> fw-semibold">
                        <i class="bi bi-exclamation-circle me-1"></i><?= $kpi_low_stock ?> Low Stock Item<?= $kpi_low_stock == 1 ? '' : 's' ?>
                    </small>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="kpi-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-title">Total Customers</div>
                        <div class="kpi-icon bg-info-subtle text-info mb-0"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <div class="kpi-value text-dark"><?= $kpi_total_customers ?></div>
                    <small class="text-info fw-semibold"><i class="bi bi-person-plus-fill me-1"></i><?= $kpi_new_customers ?> New in period</small>
                </div>
            </div>
        </div>

        <!-- ================= CHARTS SECTION ================= -->
        <div class="row g-4 mb-4">
            <!-- Revenue Trend Chart -->
            <div class="col-12 col-lg-8">
                <div class="glass-card p-4 h-100 bg-white rounded-4 shadow-sm border">
                    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-graph-up-arrow text-success me-2"></i>Revenue Trend (₹)</h5>
                    <div style="min-height: 280px; position: relative;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Order Status Breakdown Doughnut Chart -->
            <div class="col-12 col-lg-4">
                <div class="glass-card p-4 h-100 bg-white rounded-4 shadow-sm border">
                    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Order Status</h5>
                    <div style="min-height: 280px; display: flex; align-items: center; justify-content: center;">
                        <canvas id="statusChart" style="max-height: 250px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= DATA TABLES ================= -->
        <div class="row g-4">
            <!-- Recent Orders -->
            <div class="col-12 col-lg-7">
                <div class="glass-card p-4 h-100 bg-white rounded-4 shadow-sm border">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history text-primary me-2"></i>Recent Orders</h5>
                        <a href="orders.php" class="btn btn-sm btn-outline-primary rounded-pill">View All Orders</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $recent_orders_res = mysqli_query($conn, "
                                    SELECT o.order_id, u.user_name as customer, o.total_amount, o.order_status 
                                    FROM `order` o 
                                    JOIN user u ON o.user_id = u.user_id 
                                    WHERE o.order_date BETWEEN '$start_datetime' AND '$end_datetime' 
                                    ORDER BY o.order_id DESC 
                                    LIMIT 6
                                ");
                                if ($recent_orders_res && mysqli_num_rows($recent_orders_res) > 0) {
                                    while ($ro = mysqli_fetch_assoc($recent_orders_res)) {
                                        $st_badge = 'bg-secondary';
                                        if ($ro['order_status'] == 'Pending') $st_badge = 'bg-warning text-dark';
                                        elseif ($ro['order_status'] == 'Delivered') $st_badge = 'bg-success';
                                        elseif ($ro['order_status'] == 'Accepted' || $ro['order_status'] == 'Preparing') $st_badge = 'bg-info text-dark';
                                        elseif ($ro['order_status'] == 'Cancelled' || $ro['order_status'] == 'Rejected') $st_badge = 'bg-danger';

                                        echo "<tr>
                                            <td class='fw-bold'>#{$ro['order_id']}</td>
                                            <td>" . htmlspecialchars($ro['customer']) . "</td>
                                            <td>₹" . number_format($ro['total_amount'], 2) . "</td>
                                            <td><span class='badge {$st_badge}'>" . htmlspecialchars($ro['order_status']) . "</span></td>
                                        </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center text-muted py-4'>No recent orders in selected range</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Top 5 Best Selling Products & Low Stock Alerts -->
            <div class="col-12 col-lg-5">
                <div class="d-flex flex-column gap-4 h-100">
                    <!-- Best Selling Products -->
                    <div class="glass-card p-4 bg-white rounded-4 shadow-sm border">
                        <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-trophy-fill text-warning me-2"></i>Best-Selling Products</h5>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Sold</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $bestsellers_res = mysqli_query($conn, "
                                        SELECT p.product_name, SUM(oi.quantity) as total_qty, SUM(oi.quantity * oi.price) as total_sales 
                                        FROM cart oi 
                                        JOIN product p ON oi.product_id = p.product_id 
                                        JOIN `order` o ON oi.order_id = o.order_id 
                                        WHERE o.order_date BETWEEN '$start_datetime' AND '$end_datetime' 
                                        GROUP BY oi.product_id 
                                        ORDER BY total_qty DESC 
                                        LIMIT 4
                                    ");
                                    if ($bestsellers_res && mysqli_num_rows($bestsellers_res) > 0) {
                                        while ($bs = mysqli_fetch_assoc($bestsellers_res)) {
                                            echo "<tr>
                                                <td class='fw-medium text-dark'>" . htmlspecialchars($bs['product_name']) . "</td>
                                                <td><span class='badge bg-light text-dark border px-2 py-1'>" . $bs['total_qty'] . "</span></td>
                                                <td class='fw-bold text-success'>₹" . number_format($bs['total_sales'], 2) . "</td>
                                            </tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='3' class='text-center text-muted py-3'>No sales data for selected period</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Low Stock Alerts -->
                    <div class="glass-card p-4 bg-white rounded-4 shadow-sm border">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Low Stock Alerts</h5>
                            <a href="products.php" class="btn btn-sm btn-outline-secondary rounded-pill">Manage</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $low_stock_res = mysqli_query($conn, "
                                        SELECT product_name, stock, low_stock_threshold 
                                        FROM product 
                                        WHERE stock <= low_stock_threshold 
                                        ORDER BY stock ASC 
                                        LIMIT 4
                                    ");
                                    if ($low_stock_res && mysqli_num_rows($low_stock_res) > 0) {
                                        while ($ls = mysqli_fetch_assoc($low_stock_res)) {
                                            $badge = ($ls['stock'] == 0) ? 'bg-danger' : 'bg-warning text-dark';
                                            $st_text = ($ls['stock'] == 0) ? 'Out of Stock' : 'Low Stock';
                                            echo "<tr>
                                                <td class='fw-medium text-dark'>" . htmlspecialchars($ls['product_name']) . "</td>
                                                <td class='fw-bold'>" . $ls['stock'] . "</td>
                                                <td><span class='badge {$badge}'>{$st_text}</span></td>
                                            </tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='3' class='text-center text-success py-3'><i class='bi bi-check-circle me-1'></i> All stock levels healthy!</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- JavaScript for Filter Toggle & Chart Rendering -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleCustomDates(val) {
    const container = document.querySelector('.custom-date-container');
    if (val === 'custom') {
        container.style.display = 'block';
    } else {
        container.style.display = 'none';
    }
}

document.addEventListener("DOMContentLoaded", function() {
    // 1. Revenue Chart
    const revCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($rev_labels) ?>,
            datasets: [{
                label: 'Revenue (₹)',
                data: <?= json_encode($rev_data) ?>,
                borderColor: '#2e7d32',
                backgroundColor: 'rgba(46, 125, 50, 0.08)',
                borderWidth: 3,
                fill: true,
                tension: 0.3,
                pointRadius: 4,
                pointBackgroundColor: '#2e7d32'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(val) { return '₹' + val; }
                    }
                }
            }
        }
    });

    // 2. Order Status Doughnut Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($status_labels) ?>,
            datasets: [{
                data: <?= json_encode($status_data) ?>,
                backgroundColor: [
                    '#ffc107', // Pending
                    '#17a2b8', // Accepted/Preparing
                    '#28a745', // Delivered
                    '#dc3545', // Rejected/Cancelled
                    '#6c757d'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>
</body>
</html>


