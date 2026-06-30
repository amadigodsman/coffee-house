<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...

$message = '';

// Delete order
if (isset($_GET['delete'])) {
  $order_id = intval($_GET['delete']);
  $conn->query("DELETE FROM orders WHERE id = $order_id");
  header('Location: manage_orders.php?msg=deleted');
  exit;
}

// Filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE 1=1";
if ($status_filter)
  $sql .= " AND o.status = '" . $conn->real_escape_string($status_filter) . "'";
if ($search)
  $sql .= " AND (o.order_number LIKE '%$search%' OR o.customer_name LIKE '%$search%' OR o.customer_phone LIKE '%$search%')";
$sql .= " ORDER BY o.created_at DESC";

$orders = $conn->query($sql);

// Stats
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
$processing_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'processing'")->fetch_assoc()['count'];
$completed_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'completed'")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Manage Orders - Coffee House Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

    .top-header .btn-outline-primary:hover {
      background: #0d6efd;
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
    }

    /* Stats Row */
    .stats-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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

    .stat-card h4 {
      font-size: 1.8rem;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .stat-card p {
      margin: 0;
      color: #6c757d;
      font-size: 0.85rem;
      font-weight: 500;
    }

    .stat-card.total {
      border-top-color: #0d6efd;
    }

    .stat-card.pending {
      border-top-color: #ffc107;
    }

    .stat-card.processing {
      border-top-color: #0dcaf0;
    }

    .stat-card.completed {
      border-top-color: #28a745;
    }

    /* Filter Bar */
    .filter-bar {
      background: white;
      border-radius: 15px;
      padding: 20px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
      margin-bottom: 25px;
    }

    .filter-bar .form-select,
    .filter-bar .form-control {
      border-radius: 10px;
      border: 2px solid #e9ecef;
      padding: 10px 15px;
      transition: all 0.3s;
    }

    .filter-bar .form-select:focus,
    .filter-bar .form-control:focus {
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

    /* Orders Table */
    .orders-table {
      background: white;
      border-radius: 15px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
      overflow: hidden;
    }

    .table-container {
      padding: 0;
      overflow-x: auto;
    }

    .table-container table {
      margin-bottom: 0;
      width: 100%;
    }

    .table-container table th {
      font-weight: 600;
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #6c757d;
      border-top: none;
      padding: 15px 15px;
      background: #f8f9fa;
      white-space: nowrap;
    }

    .table-container table td {
      vertical-align: middle;
      padding: 12px 15px;
      font-size: 0.9rem;
    }

    .table-container table tr:hover {
      background: #f8f9fa;
    }

    .status-select {
      border-radius: 10px;
      padding: 4px 10px;
      font-size: 0.8rem;
      font-weight: 500;
      border: 2px solid #e9ecef;
      min-width: 120px;
      transition: all 0.3s;
    }

    .status-select:focus {
      border-color: #f3961c;
      box-shadow: none;
    }

    .status-select.status-pending {
      border-color: #ffc107;
      background: #fff3cd;
    }

    .status-select.status-processing {
      border-color: #0dcaf0;
      background: #cce5ff;
    }

    .status-select.status-completed {
      border-color: #28a745;
      background: #d4edda;
    }

    .status-select.status-cancelled {
      border-color: #dc3545;
      background: #f8d7da;
    }

    .badge-payment {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 600;
    }

    .badge-cash_on_delivery {
      background: #d4edda;
      color: #155724;
    }

    .badge-bank_transfer {
      background: #cce5ff;
      color: #004085;
    }

    .badge-card_payment {
      background: #fff3cd;
      color: #856404;
    }

    .btn-group .btn {
      border-radius: 8px;
      padding: 4px 10px;
      font-size: 0.8rem;
    }

    .btn-group .btn-outline-primary:hover {
      background: #0d6efd;
      color: white;
    }

    .btn-group .btn-outline-danger:hover {
      background: #dc3545;
      color: white;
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

      .table-container table td,
      .table-container table th {
        padding: 8px 8px;
        font-size: 0.75rem;
        white-space: nowrap;
      }

      .status-select {
        min-width: 90px;
        font-size: 0.7rem;
        padding: 2px 6px;
      }

      .btn-group .btn {
        padding: 2px 6px;
        font-size: 0.7rem;
      }

      .main-content {
        padding: 10px;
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
      <a class="nav-link active" href="manage_orders.php"><i class="fa fa-shopping-cart"></i>Orders
        <?php if ($pending_orders > 0): ?>
          <span class="badge bg-danger ms-2"><?= $pending_orders ?></span>
        <?php endif; ?>
      </a>
      <a class="nav-link" href="manage_users.php"><i class="fa fa-users"></i>Users</a>
      <a class="nav-link" href="reports.php"><i class="fa fa-chart-bar"></i>Reports</a>
      <div class="border-top border-secondary my-3 mx-3" style="border-color: rgba(255,255,255,0.08) !important;"></div>
      <a class="nav-link" href="../index.php" target="_blank">
        <i class="fa fa-eye"></i>View Site
      </a>
      <a class="nav-link text-danger" href="../auth/logout.php"><i class="fa fa-sign-out"></i>Logout</a>
    </nav>
  </div>

  <!-- Mobile Bottom Navigation -->
  <div class="mobile-bottom-nav">
    <div class="mobile-bottom-nav-container">
      <a href="admin_dashboard.php" class="mobile-nav-item"><i class="fa fa-dashboard"></i><span>Dashboard</span></a>
      <a href="manage_products.php" class="mobile-nav-item"><i class="fa fa-coffee"></i><span>Products</span></a>
      <a href="manage_orders.php" class="mobile-nav-item active"><i class="fa fa-shopping-cart"></i><span>Orders</span>
        <?php if ($pending_orders > 0): ?>
          <span class="mobile-nav-badge"><?= $pending_orders ?></span>
        <?php endif; ?>
      </a>
      <a href="manage_users.php" class="mobile-nav-item"><i class="fa fa-users"></i><span>Users</span></a>
      <a href="#" class="mobile-nav-item" id="mobileMoreBtn"><i class="fa fa-ellipsis-h"></i><span>More</span></a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="top-header">
      <div>
        <h3><i class="fa fa-shopping-cart me-2 text-warning"></i>Manage Orders</h3>
        <p class="text-muted mb-0">View and manage customer orders</p>
      </div>
      <a href="manage_orders.php" class="btn btn-outline-primary"><i class="fa fa-sync-alt me-1"></i>Refresh</a>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <i class="fa fa-check-circle me-2"></i>Order status updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
      <div class="alert alert-info alert-dismissible fade show">
        <i class="fa fa-info-circle me-2"></i>Order deleted successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'error'): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <i class="fa fa-exclamation-circle me-2"></i>Failed to update order status. Please try again.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-row">
      <div class="stat-card total">
        <div class="icon"><i class="fa fa-shopping-cart"></i></div>
        <h4 class="text-primary"><?= $total_orders ?></h4>
        <p>Total Orders</p>
      </div>
      <div class="stat-card pending">
        <div class="icon"><i class="fa fa-clock"></i></div>
        <h4 class="text-warning"><?= $pending_orders ?></h4>
        <p>Pending</p>
      </div>
      <div class="stat-card processing">
        <div class="icon"><i class="fa fa-spinner"></i></div>
        <h4 class="text-info"><?= $processing_orders ?></h4>
        <p>Processing</p>
      </div>
      <div class="stat-card completed">
        <div class="icon"><i class="fa fa-check-circle"></i></div>
        <h4 class="text-success"><?= $completed_orders ?></h4>
        <p>Completed</p>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label fw-bold small text-muted"><i class="fa fa-filter me-1"></i>Status</label>
          <select name="status" class="form-select">
            <option value="">All Status</option>
            <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="processing" <?= $status_filter == 'processing' ? 'selected' : '' ?>>Processing</option>
            <option value="completed" <?= $status_filter == 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="cancelled" <?= $status_filter == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label fw-bold small text-muted"><i class="fa fa-search me-1"></i>Search</label>
          <input type="text" name="search" class="form-control" placeholder="Order #, customer name or phone..."
            value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-warning w-100"><i class="fa fa-filter me-2"></i>Apply Filters</button>
        </div>
      </form>
    </div>

    <!-- Orders Table -->
    <div class="orders-table">
      <div class="table-container">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Contact</th>
              <th>Total</th>
              <th>Payment</th>
              <th>Status</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($orders && $orders->num_rows > 0): ?>
              <?php while ($order = $orders->fetch_assoc()): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($order['order_number']) ?></strong></td>
                  <td><?= htmlspecialchars($order['customer_name'] ?: ($order['username'] ?: 'Guest')) ?></td>
                  <td><small><?= htmlspecialchars($order['customer_phone'] ?: 'N/A') ?></small></td>
                  <td><strong class="text-success">₦<?= number_format($order['total_amount'], 2) ?></strong></td>
                  <td>
                    <span class="badge-payment badge-<?= $order['payment_method'] ?>">
                      <?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?>
                    </span>
                  </td>
                  <td>
                    <select class="form-select form-select-sm status-select status-<?= $order['status'] ?>"
                      onchange="updateStatus(<?= $order['id'] ?>, this.value)">
                      <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                      <option value="processing" <?= $order['status'] == 'processing' ? 'selected' : '' ?>>Processing</option>
                      <option value="completed" <?= $order['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                      <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                  </td>
                  <td><small><?= date('M d, Y', strtotime($order['created_at'])) ?></small></td>
                  <td>
                    <div class="btn-group">
                      <a href="view_order.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fa fa-eye"></i>
                      </a>
                      <button class="btn btn-sm btn-outline-danger" onclick="deleteOrder(<?= $order['id'] ?>)">
                        <i class="fa fa-trash"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                  <i class="fa fa-inbox fa-3x mb-3 opacity-50 d-block"></i>
                  <p class="mb-0">No orders found</p>
                  <small>Try adjusting your filters</small>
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

    function updateStatus(orderId, status) {
      Swal.fire({
        title: 'Update Status?',
        text: `Change order status to ${status}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#f3961c',
        confirmButtonText: 'Yes, update it!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          // Show loading state
          Swal.fire({
            title: 'Updating...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });

          // AJAX request to update status
          fetch(`update_order_status.php?id=${orderId}&status=${status}`, {
            method: 'GET',
            headers: {
              'X-Requested-With': 'XMLHttpRequest'
            }
          })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                Swal.fire({
                  icon: 'success',
                  title: 'Success!',
                  text: data.message,
                  timer: 2000,
                  showConfirmButton: false
                }).then(() => {
                  location.reload();
                });
              } else {
                Swal.fire({
                  icon: 'error',
                  title: 'Error!',
                  text: data.message
                }).then(() => {
                  location.reload();
                });
              }
            })
            .catch(error => {
              Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Failed to update status. Please try again.'
              }).then(() => {
                location.reload();
              });
            });
        } else {
          // Reset select to previous value
          location.reload();
        }
      });
    }

    function deleteOrder(orderId) {
      Swal.fire({
        title: 'Delete Order?',
        text: "This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = `?delete=${orderId}`;
        }
      });
    }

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