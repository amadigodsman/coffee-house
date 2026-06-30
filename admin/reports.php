<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$report_type = isset($_GET['type']) ? $_GET['type'] : 'sales';

$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];

// Sales summary
$summary = $conn->query("
  SELECT COUNT(*) as total_orders, COALESCE(SUM(total_amount),0) as total_revenue, AVG(total_amount) as avg_order
  FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND status = 'completed'
")->fetch_assoc();

// Sales data for chart
$sales_data = $conn->query("
  SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(total_amount) as revenue
  FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND status = 'completed'
  GROUP BY DATE(created_at) ORDER BY date
");

$chart_labels = [];
$chart_revenue = [];
$chart_orders = [];
while ($row = $sales_data->fetch_assoc()) {
    $chart_labels[] = date('M d', strtotime($row['date']));
    $chart_revenue[] = $row['revenue'];
    $chart_orders[] = $row['orders'];
}

// Top products
$top_products = $conn->query("
  SELECT p.name, p.category, SUM(oi.quantity) as sold, SUM(oi.quantity * oi.price) as revenue
  FROM order_items oi JOIN products p ON oi.product_id = p.id
  JOIN orders o ON oi.order_id = o.id
  WHERE DATE(o.created_at) BETWEEN '$start_date' AND '$end_date' AND o.status = 'completed'
  GROUP BY p.id ORDER BY sold DESC LIMIT 5
");

// Payment methods breakdown
$payment_methods = $conn->query("
  SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total
  FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND status = 'completed'
  GROUP BY payment_method
");

// Order status breakdown
$status_counts = $conn->query("
  SELECT status, COUNT(*) as count 
  FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
  GROUP BY status
");
$status_data = ['pending' => 0, 'processing' => 0, 'completed' => 0, 'cancelled' => 0];
while ($row = $status_counts->fetch_assoc()) {
    $status_data[$row['status']] = $row['count'];
}

// Total customers who ordered
$total_customers = $conn->query("
  SELECT COUNT(DISTINCT user_id) as count 
  FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND status = 'completed'
")->fetch_assoc()['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Reports - Coffee House Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
            padding-top: 60px;
            padding-bottom: 70px;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #1a1a2e 0%, #2c3e50 100%);
            color: white;
            transition: all 0.3s ease;
            z-index: 1050;
            overflow-y: auto;
            padding: 20px 0;
        }

        .sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 2px;
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar-header {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sidebar-header h4 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }

        .sidebar-header h4 span {
            color: #f3961c;
        }

        .sidebar-header p {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.75rem;
            letter-spacing: 1px;
        }

        .user-info {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .user-info .avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f3961c, #e67e22);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: 700;
            color: white;
        }

        .user-info strong {
            color: white;
            font-weight: 600;
        }

        .user-info small {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.75rem;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.6);
            padding: 12px 25px;
            transition: all 0.3s;
            border-radius: 0;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            border-left: 3px solid transparent;
        }

        .sidebar .nav-link i {
            width: 24px;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.05);
            border-left-color: #f3961c;
        }

        .sidebar .nav-link .badge {
            margin-left: auto;
            background: #dc3545;
        }

        .sidebar .nav-link.text-danger:hover {
            color: #dc3545 !important;
            background: rgba(220, 53, 69, 0.1);
        }

        .close-sidebar {
            position: absolute;
            top: 10px;
            right: 15px;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            display: none;
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            display: none;
        }

        .sidebar-overlay.active {
            display: block;
        }

        /* Mobile Top Nav */
        .mobile-top-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #1a1a2e 0%, #2c3e50 100%);
            color: white;
            padding: 12px 20px;
            z-index: 1030;
            display: none;
        }

        .mobile-top-nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .mobile-brand {
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .mobile-brand i {
            margin-right: 8px;
            color: #f3961c;
        }

        .mobile-menu-btn {
            background: none;
            border: none;
            color: white;
            font-size: 22px;
            cursor: pointer;
            padding: 5px;
        }

        /* Mobile Bottom Nav */
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.08);
            z-index: 1030;
            display: none;
            border-top: 1px solid #e9ecef;
        }

        .mobile-bottom-nav-container {
            display: flex;
            justify-content: space-around;
            padding: 6px 0;
        }

        .mobile-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.6rem;
            padding: 4px 12px;
            position: relative;
            transition: all 0.3s;
            background: none;
            border: none;
        }

        .mobile-nav-item i {
            font-size: 1.2rem;
            margin-bottom: 2px;
        }

        .mobile-nav-item.active {
            color: #f3961c;
        }

        .mobile-nav-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 1px 6px;
            font-size: 0.55rem;
            min-width: 18px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            margin-left: 0;
            padding: 20px;
            transition: all 0.3s;
            max-width: 1400px;
            margin: 0 auto;
        }

        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
            padding: 20px 25px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        }

        .top-header h3 {
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 0;
        }

        .top-header h3 i {
            color: #f3961c;
        }

        .top-header p {
            margin: 0;
            color: #6c757d;
            font-size: 0.9rem;
        }

        .top-header .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .top-header .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(243, 150, 28, 0.3);
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .filter-bar .form-control,
        .filter-bar .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 10px 15px;
            transition: all 0.3s;
        }

        .filter-bar .form-control:focus,
        .filter-bar .form-select:focus {
            border-color: #f3961c;
            box-shadow: 0 0 0 0.2rem rgba(243, 150, 28, 0.15);
        }

        .filter-bar .btn-warning {
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .filter-bar .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(243, 150, 28, 0.4);
        }

        /* Stats Row */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            border-top: 4px solid #0d6efd;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        .stat-card .icon {
            font-size: 1.8rem;
            margin-bottom: 8px;
            opacity: 0.5;
        }

        .stat-card p {
            margin: 0;
            color: #6c757d;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .stat-card h4 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stat-card.revenue {
            border-top-color: #28a745;
        }

        .stat-card.orders {
            border-top-color: #0d6efd;
        }

        .stat-card.avg {
            border-top-color: #6f42c1;
        }

        .stat-card.customers {
            border-top-color: #fd7e14;
        }

        /* Chart Containers */
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .chart-container h5 {
            font-weight: 600;
            color: #1a1a2e;
        }

        .chart-box {
            height: 300px;
            position: relative;
        }

        .chart-box-sm {
            height: 250px;
            position: relative;
        }

        /* Payment Methods */
        .payment-methods {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 15px;
        }

        .payment-item {
            flex: 1;
            min-width: 120px;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .payment-item:hover {
            background: #e9ecef;
        }

        .payment-item .label {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .payment-item .value {
            font-weight: 700;
            font-size: 1.1rem;
        }

        /* Responsive */
        @media (min-width: 992px) {
            .sidebar {
                left: 0;
                width: 260px;
            }

            .main-content {
                margin-left: 260px;
                padding: 30px;
            }

            body {
                padding-top: 0;
                padding-bottom: 0;
            }

            .close-sidebar {
                display: none !important;
            }

            .mobile-top-nav,
            .mobile-bottom-nav {
                display: none !important;
            }
        }

        @media (max-width: 991px) {
            .mobile-top-nav {
                display: block;
            }

            .mobile-bottom-nav {
                display: block;
            }

            .close-sidebar {
                display: block;
            }

            .sidebar {
                left: -280px;
            }

            .sidebar.active {
                left: 0;
            }

            .main-content {
                padding: 15px;
                margin-left: 0;
            }

            .top-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 15px 20px;
            }

            .top-header .btn {
                width: 100%;
                justify-content: center;
            }

            .stats-row {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .stat-card h4 {
                font-size: 1.3rem;
            }

            .filter-bar .row {
                gap: 10px;
            }

            .filter-bar .btn {
                width: 100%;
            }

            .chart-box {
                height: 220px;
            }

            .payment-methods {
                flex-direction: column;
            }
        }

        @media (max-width: 576px) {
            .stats-row {
                grid-template-columns: 1fr 1fr;
                gap: 8px;
            }

            .stat-card {
                padding: 12px 10px;
            }

            .stat-card h4 {
                font-size: 1.1rem;
            }

            .stat-card p {
                font-size: 0.7rem;
            }

            .stat-card .icon {
                font-size: 1.3rem;
            }

            .top-header h3 {
                font-size: 1.2rem;
            }

            .top-header p {
                font-size: 0.8rem;
            }

            .chart-box {
                height: 180px;
            }

            .chart-container {
                padding: 15px;
            }

            .main-content {
                padding: 10px;
            }
        }

        @media print {

            .sidebar,
            .mobile-top-nav,
            .mobile-bottom-nav,
            .sidebar-overlay,
            .filter-bar,
            .top-header .btn {
                display: none !important;
            }

            .main-content {
                margin: 0 !important;
                padding: 20px !important;
            }

            .stat-card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }

            .chart-container {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
                break-inside: avoid;
            }

            body {
                padding: 0 !important;
                background: white !important;
            }
        }
    </style>
</head>

<body>
    <!-- Mobile Top Navigation -->
    <div class="mobile-top-nav">
        <div class="mobile-top-nav-content">
            <a href="admin_dashboard.php" class="mobile-brand"><i class="fa fa-coffee"></i>Coffee House Admin</a>
            <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fa fa-bars"></i></button>
        </div>
    </div>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Desktop Sidebar -->
    <div class="sidebar" id="sidebar">
        <button class="close-sidebar" id="closeSidebar"><i class="fa fa-times"></i></button>
        <div class="sidebar-header">
            <h4 class="text-white mb-0">☕ Coffee<span>House</span></h4>
            <p class="text-white-50 mb-0 mt-2">Admin Panel v2.0</p>
        </div>
        <div class="user-info">
            <div class="d-flex align-items-center">
                <div class="avatar me-3">
                    <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)) ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($_SESSION['username']) ?></strong><br>
                    <small><i class="fa fa-shield-alt me-1"></i>Administrator</small>
                </div>
            </div>
        </div>
        <nav class="nav flex-column pb-4">
            <a class="nav-link" href="admin_dashboard.php"><i class="fa fa-dashboard"></i>Dashboard</a>
            <a class="nav-link" href="manage_products.php"><i class="fa fa-coffee"></i>Products</a>
            <a class="nav-link" href="manage_orders.php"><i
                    class="fa fa-shopping-cart"></i>Orders<?php if ($pending_orders > 0): ?><span
                        class="badge bg-danger ms-2"><?= $pending_orders ?></span><?php endif; ?></a>
            <a class="nav-link" href="manage_users.php"><i class="fa fa-users"></i>Users</a>
            <a class="nav-link active" href="reports.php"><i class="fa fa-chart-bar"></i>Reports</a>
            <div class="border-top border-secondary my-3 mx-3" style="border-color: rgba(255,255,255,0.08) !important;">
            </div>
            <a class="nav-link" href="../index.php" target="_blank">
                <i class="fa fa-eye"></i>View Site
            </a>
            <a class="nav-link text-danger" href="../auth/logout.php"><i class="fa fa-sign-out"></i>Logout</a>
        </nav>
    </div>

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav">
        <div class="mobile-bottom-nav-container">
            <a href="admin_dashboard.php" class="mobile-nav-item"><i
                    class="fa fa-dashboard"></i><span>Dashboard</span></a>
            <a href="manage_products.php" class="mobile-nav-item"><i class="fa fa-coffee"></i><span>Products</span></a>
            <a href="manage_orders.php" class="mobile-nav-item"><i
                    class="fa fa-shopping-cart"></i><span>Orders</span><?php if ($pending_orders > 0): ?><span
                        class="mobile-nav-badge"><?= $pending_orders ?></span><?php endif; ?></a>
            <a href="manage_users.php" class="mobile-nav-item"><i class="fa fa-users"></i><span>Users</span></a>
            <a href="#" class="mobile-nav-item" id="mobileMoreBtn"><i class="fa fa-ellipsis-h"></i><span>More</span></a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="top-header">
            <div>
                <h3><i class="fa fa-chart-bar me-2"></i>Reports & Analytics</h3>
                <p class="text-muted mb-0">View sales and performance reports</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-success"
                    onclick="window.location.href='export_report.php?type=<?= $report_type ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>'">
                    <i class="fa fa-download me-1"></i>Export
                </button>
                <button class="btn btn-warning" onclick="window.print()"><i class="fa fa-print me-1"></i>Print</button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-muted"><i class="fa fa-file me-1"></i>Report
                        Type</label>
                    <select name="type" class="form-select">
                        <option value="sales" <?= $report_type == 'sales' ? 'selected' : '' ?>>Sales Report</option>
                        <option value="products" <?= $report_type == 'products' ? 'selected' : '' ?>>Product Performance
                        </option>
                        <option value="customers" <?= $report_type == 'customers' ? 'selected' : '' ?>>Customer Report
                        </option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-muted"><i class="fa fa-calendar-start me-1"></i>Start
                        Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-muted"><i class="fa fa-calendar-end me-1"></i>End
                        Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-warning w-100"><i
                            class="fa fa-filter me-2"></i>Generate</button>
                </div>
            </form>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card revenue">
                <div class="icon"><i class="fa fa-money-bill-wave"></i></div>
                <h4 class="text-success">₦<?= number_format($summary['total_revenue'], 2) ?></h4>
                <p>Total Revenue</p>
            </div>
            <div class="stat-card orders">
                <div class="icon"><i class="fa fa-shopping-cart"></i></div>
                <h4 class="text-primary"><?= number_format($summary['total_orders']) ?></h4>
                <p>Total Orders</p>
            </div>
            <div class="stat-card avg">
                <div class="icon"><i class="fa fa-calculator"></i></div>
                <h4 class="text-purple">₦<?= number_format($summary['avg_order'], 2) ?></h4>
                <p>Average Order Value</p>
            </div>
            <div class="stat-card customers">
                <div class="icon"><i class="fa fa-users"></i></div>
                <h4 class="text-warning"><?= $total_customers ?></h4>
                <p>Unique Customers</p>
            </div>
        </div>

        <!-- Chart -->
        <div class="chart-container">
            <h5><i class="fa fa-chart-line me-2 text-warning"></i>Sales Trend</h5>
            <div class="chart-box">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <!-- Two Column Charts -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5><i class="fa fa-pie-chart me-2 text-primary"></i>Payment Methods</h5>
                    <div class="chart-box-sm">
                        <canvas id="paymentChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5><i class="fa fa-chart-pie me-2 text-info"></i>Order Status</h5>
                    <div class="chart-box-sm">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="chart-container">
            <h5><i class="fa fa-trophy me-2 text-warning"></i>Top Selling Products</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank = 1;
                        if ($top_products && $top_products->num_rows > 0): ?>
                            <?php while ($p = $top_products->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $rank++ ?></td>
                                    <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($p['category']) ?></span></td>
                                    <td><?= $p['sold'] ?></td>
                                    <td class="text-success fw-bold">₦<?= number_format($p['revenue'], 2) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="fa fa-chart-simple fa-2x d-block mb-2 opacity-50"></i>
                                    No sales data available
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMoreBtn = document.getElementById('mobileMoreBtn');
        const closeSidebar = document.getElementById('closeSidebar');

        function openSidebar() {
            sidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeSidebarFunc() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', openSidebar);
        if (mobileMoreBtn) mobileMoreBtn.addEventListener('click', openSidebar);
        if (closeSidebar) closeSidebar.addEventListener('click', closeSidebarFunc);
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebarFunc);

        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 992) setTimeout(closeSidebarFunc, 150);
            });
        });

        // Sales Chart
        new Chart(document.getElementById('salesChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    label: 'Revenue (₦)',
                    data: <?= json_encode($chart_revenue) ?>,
                    borderColor: '#f3961c',
                    backgroundColor: 'rgba(243,150,28,0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#f3961c',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return '₦' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return '₦' + value.toLocaleString();
                            }
                        },
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Payment Methods Chart
        <?php
        $payment_labels = [];
        $payment_data = [];
        $payment_colors = ['#28a745', '#0d6efd', '#ffc107', '#6f42c1'];
        $color_index = 0;
        while ($row = $payment_methods->fetch_assoc()) {
            $payment_labels[] = ucfirst(str_replace('_', ' ', $row['payment_method']));
            $payment_data[] = $row['count'];
        }
        ?>

        new Chart(document.getElementById('paymentChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($payment_labels) ?: '["No Data"]' ?>,
                datasets: [{
                    data: <?= json_encode($payment_data) ?: '[1]' ?>,
                    backgroundColor: ['#28a745', '#0d6efd', '#ffc107', '#6f42c1', '#dc3545'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    }
                },
                cutout: '55%'
            }
        });

        // Order Status Chart
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Processing', 'Completed', 'Cancelled'],
                datasets: [{
                    data: [
                        <?= $status_data['pending'] ?>,
                        <?= $status_data['processing'] ?>,
                        <?= $status_data['completed'] ?>,
                        <?= $status_data['cancelled'] ?>
                    ],
                    backgroundColor: ['#ffc107', '#0dcaf0', '#28a745', '#dc3545'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    }
                },
                cutout: '55%'
            }
        });
    </script>
</body>

</html>