<?php
require_once '../config/db.php';
require_once '../config/functions.php';

// Check if user is admin using secure authentication
requireAdmin($conn);

$message = '';

// Handle admin registration (max 2 admins)
if (isset($_POST['register'])) {
  $countQuery = $conn->query("SELECT id FROM users WHERE role = 'admin'");
  if ($countQuery && $countQuery->num_rows >= 2) {
    $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fa fa-exclamation-circle me-2"></i>Registration Locked: Maximum of 2 admins reached.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
  } else {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Validate input
    if (empty($name) || empty($email) || empty($password)) {
      $message = '<div class="alert alert-danger alert-dismissible fade show">
                <i class="fa fa-exclamation-circle me-2"></i>Please fill in all fields.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $message = '<div class="alert alert-danger alert-dismissible fade show">
                <i class="fa fa-exclamation-circle me-2"></i>Invalid email address.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
    } elseif (strlen($password) < 8) {
      $message = '<div class="alert alert-danger alert-dismissible fade show">
                <i class="fa fa-exclamation-circle me-2"></i>Password must be at least 8 characters.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
    } else {
      // Use prepared statement to prevent SQL injection
      $hashed_password = password_hash($password, PASSWORD_BCRYPT);
      $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active) VALUES (?, ?, ?, 'admin', TRUE)");
      if ($stmt) {
        $stmt->bind_param("sss", $name, $email, $hashed_password);

        if ($stmt->execute()) {
          $message = '<div class="alert alert-success alert-dismissible fade show">
                        <i class="fa fa-check-circle me-2"></i>Admin Created Successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>';
        } else {
          $message = '<div class="alert alert-danger alert-dismissible fade show">
                        <i class="fa fa-exclamation-circle me-2"></i>Error: Email might already exist.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>';
        }
        $stmt->close();
      }
    }
  }
}

// Get statistics with date filters
$today = date('Y-m-d');
$this_month = date('Y-m-01');

// Today's stats
$today_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = '$today'")->fetch_assoc()['count'] ?? 0;
$today_revenue = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE DATE(created_at) = '$today' AND status = 'completed'")->fetch_assoc()['total'] ?? 0;

// Monthly stats
$month_revenue = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE created_at >= '$this_month' AND status = 'completed'")->fetch_assoc()['total'] ?? 0;

// Overall stats
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'] ?? 0;
$total_revenue = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'completed'")->fetch_assoc()['total'] ?? 0;
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'] ?? 0;
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'] ?? 0;
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$processing_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'processing'")->fetch_assoc()['count'] ?? 0;
$completed_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'completed'")->fetch_assoc()['count'] ?? 0;

// Low stock products
$low_stock = $conn->query("SELECT * FROM products WHERE stock < 10 ORDER BY stock ASC LIMIT 5");

// Recent orders
$recent_orders = $conn->query("
    SELECT o.*, u.username, u.full_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 10
");

// Top selling products
$top_products = $conn->query("
    SELECT p.name, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.price) as revenue 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    GROUP BY p.id 
    ORDER BY total_sold DESC 
    LIMIT 5
");

// Sales chart data (last 7 days)
$sales_data = [];
$sales_dates = [];
for ($i = 6; $i >= 0; $i--) {
  $date = date('Y-m-d', strtotime("-$i days"));
  $result = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE DATE(created_at) = '$date' AND status = 'completed'");
  $sales_data[] = $result->fetch_assoc()['total'] ?? 0;
  $sales_dates[] = date('D', strtotime("-$i days"));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Admin Dashboard - Coffee House</title>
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
      color: #fff;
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

    .sidebar .nav-link .badge.bg-secondary {
      background: #6c757d !important;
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

    .header-title h3 {
      font-weight: 600;
      color: #1a1a2e;
    }

    .header-title p {
      margin: 0;
      color: #6c757d;
      font-size: 0.9rem;
    }

    .header-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .header-actions .btn {
      border-radius: 25px;
      padding: 8px 20px;
      font-weight: 500;
      transition: all 0.3s;
    }

    .header-actions .btn-outline-primary:hover {
      background: #0d6efd;
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
    }

    .header-actions .btn-warning:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(243, 150, 28, 0.4);
    }

    /* Stat Cards */
    .stat-card {
      background: white;
      border-radius: 15px;
      padding: 22px 20px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
      border-left: 4px solid #0d6efd;
      transition: all 0.3s;
      height: 100%;
      position: relative;
      overflow: hidden;
    }

    .stat-card::after {
      content: '';
      position: absolute;
      top: -50%;
      right: -20%;
      width: 100px;
      height: 100px;
      background: rgba(255, 255, 255, 0.03);
      border-radius: 50%;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
    }

    .stat-icon {
      font-size: 1.8rem;
      color: #6c757d;
      margin-bottom: 8px;
      opacity: 0.5;
    }

    .stat-value {
      font-size: 1.6rem;
      font-weight: 700;
      color: #1a1a2e;
      margin-bottom: 4px;
    }

    .stat-label {
      color: #6c757d;
      font-size: 0.85rem;
      font-weight: 500;
    }

    .stat-card .trend {
      font-size: 0.7rem;
      font-weight: 600;
      padding: 2px 10px;
      border-radius: 20px;
      display: inline-block;
      margin-top: 5px;
    }

    .stat-card .trend.up {
      color: #28a745;
      background: #d4edda;
    }

    .stat-card .trend.down {
      color: #dc3545;
      background: #f8d7da;
    }

    /* Dashboard Cards */
    .dashboard-card {
      background: white;
      border-radius: 15px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
      overflow: hidden;
      height: 100%;
      transition: all 0.3s;
    }

    .dashboard-card:hover {
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    }

    .card-header-custom {
      padding: 18px 22px;
      border-bottom: 1px solid #e9ecef;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .card-header-custom h5 {
      font-weight: 600;
      margin: 0;
      font-size: 0.95rem;
    }

    .card-header-custom .btn-sm {
      border-radius: 20px;
      padding: 4px 15px;
      font-size: 0.75rem;
    }

    .chart-container {
      padding: 20px;
      height: 280px;
      position: relative;
    }

    .table-container {
      padding: 0 20px 20px;
      overflow-x: auto;
    }

    .table-container table {
      margin-bottom: 0;
    }

    .table-container table th {
      font-weight: 600;
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #6c757d;
      border-top: none;
    }

    .table-container table td {
      vertical-align: middle;
      padding: 12px 8px;
    }

    .status-badge {
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 600;
      display: inline-block;
    }

    .status-pending {
      background: #fff3cd;
      color: #856404;
    }

    .status-processing {
      background: #cce5ff;
      color: #004085;
    }

    .status-completed {
      background: #d4edda;
      color: #155724;
    }

    .status-cancelled {
      background: #f8d7da;
      color: #721c24;
    }

    .progress-custom {
      width: 60%;
      height: 6px;
      background: #e9ecef;
      border-radius: 3px;
      overflow: hidden;
    }

    .progress-bar-custom {
      height: 100%;
      background: linear-gradient(90deg, #f3961c, #e67e22);
      transition: width 0.5s ease;
      border-radius: 3px;
    }

    /* Modal Styling */
    .modal-content {
      border-radius: 15px;
      border: none;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
    }

    .modal-header {
      border-bottom: 1px solid #e9ecef;
      padding: 20px 25px;
    }

    .modal-header .modal-title {
      font-weight: 600;
    }

    .modal-body {
      padding: 25px;
    }

    .modal-footer {
      border-top: 1px solid #e9ecef;
      padding: 15px 25px;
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

      .header-actions {
        width: 100%;
      }

      .header-actions .btn {
        flex: 1;
        justify-content: center;
      }

      .stat-card {
        padding: 15px;
      }

      .stat-value {
        font-size: 1.2rem;
      }

      .chart-container {
        height: 200px;
        padding: 15px;
      }

      .table-container {
        padding: 0 10px 10px;
      }

      .table-container table {
        font-size: 0.8rem;
      }

      .table-container td,
      .table-container th {
        padding: 8px 6px;
        white-space: nowrap;
      }
    }

    @media (max-width: 576px) {
      .stat-card .stat-icon {
        font-size: 1.3rem;
      }

      .stat-value {
        font-size: 1rem;
      }

      .stat-label {
        font-size: 0.7rem;
      }

      .card-header-custom {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
        padding: 15px;
      }

      .card-header-custom .btn {
        width: 100%;
      }

      .modal-dialog {
        margin: 10px;
      }

      .header-actions .btn {
        font-size: 0.8rem;
        padding: 6px 12px;
      }

      .top-header {
        padding: 12px 15px;
      }

      .header-title h3 {
        font-size: 1.2rem;
      }
    }
  </style>
</head>

<body>
  <!-- Mobile Top Navigation Bar -->
  <div class="mobile-top-nav">
    <div class="mobile-top-nav-content">
      <a href="admin_dashboard.php" class="mobile-brand">
        <i class="fa fa-coffee"></i>Coffee House Admin
      </a>
      <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fa fa-bars"></i>
      </button>
    </div>
  </div>

  <!-- Sidebar Overlay -->
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- Desktop Sidebar -->
  <div class="sidebar" id="sidebar">
    <button class="close-sidebar" id="closeSidebar">
      <i class="fa fa-times"></i>
    </button>

    <div class="sidebar-header">
      <h4 class="mb-0">☕ Coffee<span>House</span></h4>
      <p class="mb-0 mt-1">Admin Panel v2.0</p>
    </div>

    <div class="user-info">
      <div class="d-flex align-items-center">
        <div class="avatar me-3">
          <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)) ?>
        </div>
        <div>
          <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong>
          <br>
          <small><i class="fa fa-shield-alt me-1"></i>Administrator</small>
        </div>
      </div>
    </div>

    <nav class="nav flex-column pb-4">
      <a class="nav-link active" href="admin_dashboard.php">
        <i class="fa fa-dashboard"></i>Dashboard
      </a>
      <a class="nav-link" href="manage_products.php">
        <i class="fa fa-coffee"></i>Products
        <span class="badge bg-secondary"><?= $total_products ?></span>
      </a>
      <a class="nav-link" href="manage_orders.php">
        <i class="fa fa-shopping-cart"></i>Orders
        <?php if ($pending_orders > 0): ?>
          <span class="badge bg-danger"><?= $pending_orders ?></span>
        <?php endif; ?>
      </a>
      <a class="nav-link" href="manage_users.php">
        <i class="fa fa-users"></i>Users
        <span class="badge bg-secondary"><?= $total_users ?></span>
      </a>
      <a class="nav-link" href="reports.php">
        <i class="fa fa-chart-bar"></i>Reports
      </a>
      <div class="border-top border-secondary my-3 mx-3" style="border-color: rgba(255,255,255,0.08) !important;"></div>
      <a class="nav-link" href="../index.php" target="_blank">
        <i class="fa fa-eye"></i>View Site
      </a>
      <a class="nav-link text-danger" href="../auth/logout.php">
        <i class="fa fa-sign-out"></i>Logout
      </a>
    </nav>
  </div>

  <!-- Mobile Bottom Navigation -->
  <div class="mobile-bottom-nav">
    <div class="mobile-bottom-nav-container">
      <a href="admin_dashboard.php" class="mobile-nav-item active">
        <i class="fa fa-dashboard"></i>
        <span>Dashboard</span>
      </a>
      <a href="manage_products.php" class="mobile-nav-item">
        <i class="fa fa-coffee"></i>
        <span>Products</span>
      </a>
      <a href="manage_orders.php" class="mobile-nav-item">
        <i class="fa fa-shopping-cart"></i>
        <span>Orders</span>
        <?php if ($pending_orders > 0): ?>
          <span class="mobile-nav-badge"><?= $pending_orders ?></span>
        <?php endif; ?>
      </a>
      <a href="manage_users.php" class="mobile-nav-item">
        <i class="fa fa-users"></i>
        <span>Users</span>
      </a>
      <a href="#" class="mobile-nav-item" id="mobileMoreBtn">
        <i class="fa fa-ellipsis-h"></i>
        <span>More</span>
      </a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <!-- Header -->
    <div class="top-header">
      <div class="header-title">
        <h3 class="mb-0">📊 Dashboard Overview</h3>
        <p class="text-muted mb-0">Welcome back, <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></p>
      </div>
      <div class="header-actions">
        <button class="btn btn-outline-primary" onclick="window.location.reload()">
          <i class="fa fa-sync-alt"></i>
          <span class="d-none d-sm-inline ms-1">Refresh</span>
        </button>
        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addAdminModal">
          <i class="fa fa-user-plus"></i>
          <span class="d-none d-sm-inline ms-1">Add Admin</span>
        </button>
      </div>
    </div>

    <?= $message ?>

    <!-- Quick Stats Row 1 -->
    <div class="row g-3 g-md-4 mb-3 mb-md-4">
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #0d6efd;">
          <div class="stat-icon"><i class="fa fa-shopping-cart"></i></div>
          <div class="stat-value"><?= $today_orders ?></div>
          <div class="stat-label">Today's Orders</div>
          <?php if ($today_orders > 0): ?>
            <span class="trend up"><i class="fa fa-arrow-up me-1"></i>Active</span>
          <?php else: ?>
            <span class="trend down"><i class="fa fa-minus me-1"></i>No orders</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #28a745;">
          <div class="stat-icon"><i class="fa fa-money-bill-wave"></i></div>
          <div class="stat-value">₦<?= number_format($today_revenue, 0) ?></div>
          <div class="stat-label">Today's Revenue</div>
          <?php if ($today_revenue > 0): ?>
            <span class="trend up"><i class="fa fa-arrow-up me-1"></i>Earning</span>
          <?php else: ?>
            <span class="trend down"><i class="fa fa-minus me-1"></i>No revenue</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #ffc107;">
          <div class="stat-icon"><i class="fa fa-clock"></i></div>
          <div class="stat-value"><?= $pending_orders ?></div>
          <div class="stat-label">Pending Orders</div>
          <?php if ($pending_orders > 0): ?>
            <span class="trend up"><i class="fa fa-exclamation-circle me-1"></i>Awaiting</span>
          <?php else: ?>
            <span class="trend down"><i class="fa fa-check me-1"></i>All processed</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #dc3545;">
          <div class="stat-icon"><i class="fa fa-exclamation-triangle"></i></div>
          <div class="stat-value"><?= $low_stock->num_rows ?></div>
          <div class="stat-label">Low Stock Items</div>
          <?php if ($low_stock->num_rows > 0): ?>
            <span class="trend down"><i class="fa fa-exclamation-circle me-1"></i>Needs attention</span>
          <?php else: ?>
            <span class="trend up"><i class="fa fa-check me-1"></i>Stock healthy</span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Quick Stats Row 2 -->
    <div class="row g-3 g-md-4 mb-3 mb-md-4">
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #6f42c1;">
          <div class="stat-icon"><i class="fa fa-chart-line"></i></div>
          <div class="stat-value">₦<?= number_format($month_revenue, 0) ?></div>
          <div class="stat-label">Monthly Revenue</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #fd7e14;">
          <div class="stat-icon"><i class="fa fa-box"></i></div>
          <div class="stat-value"><?= $total_products ?></div>
          <div class="stat-label">Total Products</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #20c997;">
          <div class="stat-icon"><i class="fa fa-users"></i></div>
          <div class="stat-value"><?= $total_users ?></div>
          <div class="stat-label">Active Users</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card" style="border-left-color: #0dcaf0;">
          <div class="stat-icon"><i class="fa fa-check-circle"></i></div>
          <div class="stat-value">₦<?= number_format($total_revenue, 0) ?></div>
          <div class="stat-label">Total Revenue</div>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 g-md-4 mb-3 mb-md-4">
      <div class="col-lg-8">
        <div class="dashboard-card">
          <div class="card-header-custom">
            <h5><i class="fa fa-chart-area me-2 text-warning"></i>Sales Overview (Last 7 Days)</h5>
          </div>
          <div class="chart-container">
            <canvas id="salesChart"></canvas>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="dashboard-card">
          <div class="card-header-custom">
            <h5><i class="fa fa-pie-chart me-2 text-primary"></i>Order Status</h5>
          </div>
          <div class="chart-container" style="height: 250px;">
            <canvas id="orderStatusChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Orders & Top Products -->
    <div class="row g-3 g-md-4">
      <div class="col-lg-7">
        <div class="dashboard-card">
          <div class="card-header-custom">
            <h5><i class="fa fa-list me-2 text-primary"></i>Recent Orders</h5>
            <a href="manage_orders.php" class="btn btn-sm btn-outline-warning">View All</a>
          </div>
          <div class="table-container">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>Order #</th>
                  <th>Customer</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                  <?php while ($order = $recent_orders->fetch_assoc()): ?>
                    <tr>
                      <td>
                        <a href="view_order.php?id=<?= $order['id'] ?>" class="text-decoration-none fw-bold">
                          <?= htmlspecialchars($order['order_number'] ?? '#' . str_pad($order['id'], 6, '0', STR_PAD_LEFT)) ?>
                        </a>
                      </td>
                      <td><?= htmlspecialchars($order['full_name'] ?: ($order['username'] ?: 'Guest')) ?></td>
                      <td class="fw-bold text-success">₦<?= number_format($order['total_amount'], 2) ?></td>
                      <td>
                        <span class="status-badge status-<?= $order['status'] ?>">
                          <?= ucfirst($order['status']) ?>
                        </span>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="4" class="text-center py-4 text-muted">
                      <i class="fa fa-inbox fa-2x d-block mb-2 opacity-50"></i>
                      No orders yet
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="dashboard-card">
          <div class="card-header-custom">
            <h5><i class="fa fa-trophy me-2 text-warning"></i>Top Selling Products</h5>
          </div>
          <div style="padding: 20px;">
            <?php if ($top_products && $top_products->num_rows > 0): ?>
              <?php $rank = 1;
              while ($product = $top_products->fetch_assoc()): ?>
                <div class="mb-3">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                      <span class="badge bg-secondary me-2">#<?= $rank ?></span>
                      <strong><?= htmlspecialchars($product['name']) ?></strong>
                    </div>
                    <span class="text-success fw-bold">₦<?= number_format($product['revenue'], 0) ?></span>
                  </div>
                  <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted"><?= $product['total_sold'] ?> units sold</small>
                    <div class="progress-custom">
                      <div class="progress-bar-custom" style="width: <?= min(($product['total_sold'] / 50) * 100, 100) ?>%">
                      </div>
                    </div>
                  </div>
                </div>
                <?php $rank++; endwhile; ?>
            <?php else: ?>
              <div class="text-center text-muted py-4">
                <i class="fa fa-chart-simple fa-2x d-block mb-2 opacity-50"></i>
                No sales data available
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Add Admin Modal -->
  <div class="modal fade" id="addAdminModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fa fa-user-plus me-2 text-warning"></i>Add New Admin</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST">
          <div class="modal-body">
            <div class="alert alert-info d-flex align-items-center">
              <i class="fa fa-info-circle fa-2x me-3"></i>
              <div>
                <strong>Maximum of 2 admin accounts allowed.</strong>
                <p class="mb-0 small">Only administrators can create new admin accounts.</p>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Username</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fa fa-user"></i></span>
                <input type="text" name="name" class="form-control" required placeholder="Enter username">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Email Address</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                <input type="email" name="email" class="form-control" required placeholder="Enter email">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Password</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                <input type="password" name="password" class="form-control" required minlength="8"
                  placeholder="Enter password">
              </div>
              <small class="text-muted"><i class="fa fa-info-circle me-1"></i>Minimum 8 characters</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
              <i class="fa fa-times me-1"></i>Cancel
            </button>
            <button type="submit" name="register" class="btn btn-warning">
              <i class="fa fa-user-plus me-1"></i>Create Admin
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Sidebar functionality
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

    // Open sidebar from mobile buttons
    if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', openSidebar);
    if (mobileMoreBtn) mobileMoreBtn.addEventListener('click', openSidebar);

    // Close sidebar
    if (closeSidebar) closeSidebar.addEventListener('click', closeSidebarFunc);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebarFunc);

    // Close sidebar on escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('active')) {
        closeSidebarFunc();
      }
    });

    // Close sidebar when clicking a nav link on mobile
    document.querySelectorAll('.sidebar .nav-link').forEach(link => {
      link.addEventListener('click', () => {
        if (window.innerWidth <= 992) {
          setTimeout(closeSidebarFunc, 150);
        }
      });
    });

    // Sales Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
      type: 'line',
      data: {
        labels: <?= json_encode($sales_dates) ?>,
        datasets: [{
          label: 'Sales (₦)',
          data: <?= json_encode($sales_data) ?>,
          borderColor: '#f3961c',
          backgroundColor: 'rgba(243, 150, 28, 0.1)',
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

    // Order Status Chart
    const statusCtx = document.getElementById('orderStatusChart').getContext('2d');
    new Chart(statusCtx, {
      type: 'doughnut',
      data: {
        labels: ['Pending', 'Processing', 'Completed'],
        datasets: [{
          data: [<?= $pending_orders ?>, <?= $processing_orders ?>, <?= $completed_orders ?>],
          backgroundColor: ['#ffc107', '#0dcaf0', '#28a745'],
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
        cutout: '60%'
      }
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function () {
      const alerts = document.querySelectorAll('.alert-dismissible');
      alerts.forEach(function (alert) {
        const closeBtn = alert.querySelector('.btn-close');
        if (closeBtn) {
          setTimeout(function () {
            closeBtn.click();
          }, 5000);
        }
      });
    }, 1000);
  </script>
</body>

</html>