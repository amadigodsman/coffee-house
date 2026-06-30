<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...

$message = '';

// Update user role
if (isset($_POST['update_role'])) {
  $user_id = intval($_POST['user_id']);
  $role = mysqli_real_escape_string($conn, $_POST['role']);

  $admin_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
  $is_current_admin = $conn->query("SELECT role FROM users WHERE id = $user_id")->fetch_assoc()['role'] == 'admin';

  if ($role != 'admin' && $admin_count <= 1 && $is_current_admin) {
    $message = '<div class="alert alert-danger alert-dismissible fade show"><i class="fa fa-exclamation-circle me-2"></i>Cannot remove the last admin!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
  } else {
    $conn->query("UPDATE users SET role = '$role' WHERE id = $user_id");
    $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fa fa-check-circle me-2"></i>User role updated successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
  }
}

// Delete user
if (isset($_GET['delete'])) {
  $user_id = intval($_GET['delete']);
  $admin_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
  $is_admin = $conn->query("SELECT role FROM users WHERE id = $user_id")->fetch_assoc()['role'] == 'admin';

  if ($admin_count <= 1 && $is_admin) {
    $message = '<div class="alert alert-danger alert-dismissible fade show"><i class="fa fa-exclamation-circle me-2"></i>Cannot delete the last admin!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
  } else {
    $conn->query("DELETE FROM users WHERE id = $user_id");
    header('Location: manage_users.php?msg=deleted');
    exit;
  }
}

// Filters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';

$sql = "SELECT * FROM users WHERE 1=1";
if ($search)
  $sql .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%' OR phone LIKE '%$search%')";
if ($role_filter)
  $sql .= " AND role = '$role_filter'";
$sql .= " ORDER BY created_at DESC";

$users = $conn->query($sql);

$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_admins = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
$active_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch_assoc()['count'];
$inactive_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 0")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Manage Users - Coffee House Admin</title>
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

    .top-header .btn-success:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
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

    .stat-card.active {
      border-top-color: #28a745;
    }

    .stat-card.inactive {
      border-top-color: #dc3545;
    }

    .stat-card.admins {
      border-top-color: #ffc107;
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

    .filter-bar .btn-outline-secondary:hover {
      background: #6c757d;
      color: white;
    }

    /* Users Table */
    .users-table {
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

    .role-badge {
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 600;
      display: inline-block;
    }

    .role-admin {
      background: #f8d7da;
      color: #721c24;
    }

    .role-user {
      background: #d4edda;
      color: #155724;
    }

    .status-badge {
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 600;
      display: inline-block;
    }

    .status-active {
      background: #d4edda;
      color: #155724;
    }

    .status-inactive {
      background: #f8d7da;
      color: #721c24;
    }

    .role-select {
      border-radius: 8px;
      padding: 4px 8px;
      font-size: 0.8rem;
      border: 2px solid #e9ecef;
      min-width: 100px;
    }

    .role-select:focus {
      border-color: #f3961c;
      box-shadow: none;
    }

    .role-select:disabled {
      opacity: 0.6;
      cursor: not-allowed;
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

      .role-select {
        min-width: 80px;
        font-size: 0.7rem;
        padding: 2px 4px;
      }

      .btn-group .btn {
        padding: 2px 6px;
        font-size: 0.7rem;
      }

      .role-badge,
      .status-badge {
        font-size: 0.6rem;
        padding: 2px 8px;
      }

      .main-content {
        padding: 10px;
      }
    }

    @media (max-width: 400px) {
      .stats-row {
        grid-template-columns: 1fr 1fr;
        gap: 6px;
      }

      .stat-card h4 {
        font-size: 0.9rem;
      }

      .stat-card p {
        font-size: 0.6rem;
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
      <a class="nav-link active" href="manage_users.php"><i class="fa fa-users"></i>Users</a>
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
      <a href="manage_orders.php" class="mobile-nav-item"><i
          class="fa fa-shopping-cart"></i><span>Orders</span><?php if ($pending_orders > 0): ?><span
            class="mobile-nav-badge"><?= $pending_orders ?></span><?php endif; ?></a>
      <a href="manage_users.php" class="mobile-nav-item active"><i class="fa fa-users"></i><span>Users</span></a>
      <a href="#" class="mobile-nav-item" id="mobileMoreBtn"><i class="fa fa-ellipsis-h"></i><span>More</span></a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="top-header">
      <div>
        <h3><i class="fa fa-users me-2"></i>Manage Users</h3>
        <p class="text-muted mb-0">View and manage all registered users</p>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a href="manage_users.php" class="btn btn-outline-primary"><i class="fa fa-sync-alt me-1"></i>Refresh</a>
        <a href="export_users.php" class="btn btn-success"><i class="fa fa-download me-1"></i>Export CSV</a>
      </div>
    </div>

    <?= $message ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
      <div class="alert alert-info alert-dismissible fade show"><i class="fa fa-info-circle me-2"></i>User deleted
        successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-row">
      <div class="stat-card total">
        <div class="icon"><i class="fa fa-users"></i></div>
        <h4 class="text-primary"><?= $total_users ?></h4>
        <p>Total Users</p>
      </div>
      <div class="stat-card active">
        <div class="icon"><i class="fa fa-check-circle"></i></div>
        <h4 class="text-success"><?= $active_users ?></h4>
        <p>Active</p>
      </div>
      <div class="stat-card inactive">
        <div class="icon"><i class="fa fa-times-circle"></i></div>
        <h4 class="text-danger"><?= $inactive_users ?></h4>
        <p>Inactive</p>
      </div>
      <div class="stat-card admins">
        <div class="icon"><i class="fa fa-user-shield"></i></div>
        <h4 class="text-warning"><?= $total_admins ?></h4>
        <p>Administrators</p>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label fw-bold small text-muted"><i class="fa fa-user-tag me-1"></i>Role</label>
          <select name="role" class="form-select">
            <option value="">All Roles</option>
            <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="user" <?= $role_filter == 'user' ? 'selected' : '' ?>>User</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-bold small text-muted"><i class="fa fa-search me-1"></i>Search</label>
          <input type="text" name="search" class="form-control" placeholder="Name, email or phone..."
            value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-warning w-100"><i class="fa fa-filter me-2"></i>Filter</button>
        </div>
        <div class="col-md-3">
          <a href="manage_users.php" class="btn btn-outline-secondary w-100"><i class="fa fa-times me-2"></i>Clear
            Filters</a>
        </div>
      </form>
    </div>

    <!-- Users Table -->
    <div class="users-table">
      <div class="table-container">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>#</th>
              <th>User</th>
              <th>Contact</th>
              <th>Role</th>
              <th>Status</th>
              <th>Joined</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($users && $users->num_rows > 0): ?>
              <?php $counter = 1;
              while ($user = $users->fetch_assoc()): ?>
                <tr>
                  <td><?= $counter++ ?></td>
                  <td>
                    <strong><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></strong><br>
                    <small class="text-muted">@<?= htmlspecialchars($user['username']) ?></small>
                  </td>
                  <td>
                    <small><i class="fa fa-envelope me-1"></i><?= htmlspecialchars($user['email']) ?><br>
                      <i class="fa fa-phone me-1"></i><?= htmlspecialchars($user['phone'] ?: 'N/A') ?></small>
                  </td>
                  <td>
                    <select class="form-select role-select" onchange="updateRole(<?= $user['id'] ?>, this.value)"
                      <?= ($user['id'] == $_SESSION['user_id']) ? 'disabled' : '' ?>>
                      <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>User</option>
                      <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                  </td>
                  <td>
                    <span class="status-badge status-<?= $user['is_active'] == 1 ? 'active' : 'inactive' ?>">
                      <?= $user['is_active'] == 1 ? 'Active' : 'Inactive' ?>
                    </span>
                  </td>
                  <td><small><?= date('M d, Y', strtotime($user['created_at'])) ?></small></td>
                  <td>
                    <div class="btn-group">
                      <a href="view_user.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fa fa-eye"></i>
                      </a>
                      <?php if ($user['id'] != $_SESSION['user_id']): ?>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?= $user['id'] ?>)">
                          <i class="fa fa-trash"></i>
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="7" class="text-center py-5 text-muted">
                  <i class="fa fa-users fa-3x mb-3 opacity-50 d-block"></i>
                  <p class="mb-0">No users found</p>
                  <small>Try adjusting your filters</small>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Role Form -->
  <form id="roleForm" method="POST" style="display:none;">
    <input type="hidden" name="user_id" id="role_user_id">
    <input type="hidden" name="role" id="role_value">
    <input type="hidden" name="update_role" value="1">
  </form>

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

    function updateRole(userId, role) {
      Swal.fire({
        title: 'Update Role?',
        text: `Change user role to ${role}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#f3961c',
        confirmButtonText: 'Yes, update it!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('role_user_id').value = userId;
          document.getElementById('role_value').value = role;
          document.getElementById('roleForm').submit();
        } else {
          location.reload();
        }
      });
    }

    function deleteUser(userId) {
      Swal.fire({
        title: 'Delete User?',
        text: "This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = `?delete=${userId}`;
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