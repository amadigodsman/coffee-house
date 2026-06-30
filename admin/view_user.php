<<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...
if (!isset($_GET['id'])) {
  header('Location: manage_users.php');
  exit;
}

$user_id = intval($_GET['id']);
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

if (!$user) {
  header('Location: manage_users.php');
  exit;
}

$message = '';

// Update user role
if (isset($_POST['update_role'])) {
  $role = $_POST['role'] === 'admin' ? 'admin' : 'user';

  // Prevent admin from changing their own role
  if ($user_id == $_SESSION['user_id']) {
    $message = '<div class="alert alert-danger alert-dismissible fade show"><i class="fa fa-exclamation-circle me-2"></i>You cannot change your own role.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
  } else {
    $admin_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];

    if ($role != 'admin' && $admin_count <= 1 && $user['role'] == 'admin') {
      $message = '<div class="alert alert-danger alert-dismissible fade show"><i class="fa fa-exclamation-circle me-2"></i>Cannot remove the last admin!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } else {
      $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
      $stmt->bind_param("si", $role, $user_id);
      $stmt->execute();
      $user['role'] = $role;
      $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fa fa-check-circle me-2"></i>User role updated successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
  }
}

// Update user status (activate/deactivate)
if (isset($_POST['toggle_status'])) {
  $new_status = ($_POST['status'] ?? '') == 'active' ? 1 : 0;
  $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
  $stmt->bind_param("ii", $new_status, $user_id);
  $stmt->execute();
  $user['is_active'] = $new_status;
  header("Location: view_user.php?id=$user_id&updated=1");
  exit;
}

// Get user statistics
$stats = [
  'total_orders' => $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = $user_id")->fetch_assoc()['count'],
  'completed_orders' => $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc()['count'],
  'pending_orders' => $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = $user_id AND status = 'pending'")->fetch_assoc()['count'],
  'processing_orders' => $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = $user_id AND status = 'processing'")->fetch_assoc()['count'],
  'cancelled_orders' => $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = $user_id AND status = 'cancelled'")->fetch_assoc()['count'],
  'total_spent' => $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc()['total'],
  'avg_order_value' => $conn->query("SELECT COALESCE(AVG(total_amount), 0) as avg FROM orders WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc()['avg']
];

// Get recent orders
$orders = $conn->query("SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10");

// Get pending orders count for sidebar badge
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
?>

  <!DOCTYPE html>
  <html lang="en" data-bs-theme="light">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>View User - Coffee House Admin</title>

    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link
      href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

      .top-header .header-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
      }

      .top-header .btn-secondary:hover {
        background: #5a6268;
        color: white;
      }

      .top-header .btn-warning:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(243, 150, 28, 0.3);
      }

      /* User Profile Card */
      .user-profile-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        margin-bottom: 20px;
        transition: all 0.3s;
      }

      .user-profile-card:hover {
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
      }

      .user-profile-card h4 {
        font-weight: 600;
        color: #1a1a2e;
      }

      .user-profile-card h5 {
        font-weight: 600;
        color: #1a1a2e;
      }

      .user-profile-card h5 i {
        color: #f3961c;
      }

      .user-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: white;
        margin-right: 20px;
        flex-shrink: 0;
      }

      .info-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
      }

      .info-row:last-child {
        border-bottom: none;
      }

      .info-label {
        color: #6c757d;
        font-size: 0.85rem;
        font-weight: 500;
      }

      .info-value {
        font-weight: 500;
        text-align: right;
        font-size: 0.9rem;
      }

      /* Status Badge */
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

      /* Stat Cards */
      .stat-card {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 15px 10px;
        text-align: center;
        transition: all 0.3s;
      }

      .stat-card:hover {
        background: #e9ecef;
      }

      .stat-card h4 {
        font-size: 1.3rem;
        font-weight: 700;
        margin-bottom: 2px;
      }

      .stat-card p {
        margin: 0;
        color: #6c757d;
        font-size: 0.75rem;
        font-weight: 500;
      }

      /* Table */
      .table-container {
        overflow-x: auto;
        margin-bottom: 15px;
      }

      .table thead th {
        font-weight: 600;
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6c757d;
        border-top: none;
        padding: 10px 12px;
        background: #f8f9fa;
        white-space: nowrap;
      }

      .table tbody td {
        vertical-align: middle;
        padding: 10px 12px;
        font-size: 0.85rem;
      }

      .chart-container {
        position: relative;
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

        .top-header .header-actions {
          width: 100%;
        }

        .top-header .header-actions .btn {
          flex: 1;
          justify-content: center;
        }

        .user-avatar {
          width: 60px;
          height: 60px;
          font-size: 1.8rem;
        }

        .info-row {
          flex-direction: column;
          align-items: flex-start;
          padding: 6px 0;
        }

        .info-value {
          text-align: left;
          margin-top: 2px;
        }
      }

      @media (max-width: 576px) {
        .top-header h3 {
          font-size: 1.2rem;
        }

        .top-header p {
          font-size: 0.8rem;
        }

        .user-profile-card {
          padding: 15px;
        }

        .user-avatar {
          width: 50px;
          height: 50px;
          font-size: 1.4rem;
          margin-right: 12px;
        }

        .table thead th,
        .table tbody td {
          padding: 6px 8px;
          font-size: 0.7rem;
        }

        .stat-card h4 {
          font-size: 1rem;
        }

        .stat-card p {
          font-size: 0.65rem;
        }

        .header-actions .btn span {
          display: none !important;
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
        .top-header .btn,
        .user-profile-card .btn {
          display: none !important;
        }

        .main-content {
          margin: 0 !important;
          padding: 20px !important;
        }

        .user-profile-card {
          box-shadow: none !important;
          border: 1px solid #ddd !important;
          break-inside: avoid;
        }

        body {
          padding: 0 !important;
          background: white !important;
        }

        .top-header {
          box-shadow: none !important;
          border-bottom: 2px solid #ddd;
        }
      }
    </style>
  </head>

  <body>
    <!-- Mobile Top Navigation -->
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
        <h4 class="text-white mb-0">☕ Coffee<span>House</span></h4>
        <p class="text-white-50 mb-0 mt-2">Admin Panel v2.0</p>
      </div>

      <div class="user-info">
        <div class="d-flex align-items-center">
          <div class="avatar me-3">
            <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)) ?>
          </div>
          <div>
            <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
            <br>
            <small><i class="fa fa-shield-alt me-1"></i>Administrator</small>
          </div>
        </div>
      </div>

      <nav class="nav flex-column pb-4">
        <a class="nav-link" href="admin_dashboard.php">
          <i class="fa fa-dashboard"></i>Dashboard
        </a>
        <a class="nav-link" href="manage_products.php">
          <i class="fa fa-coffee"></i>Products
        </a>
        <a class="nav-link" href="manage_orders.php">
          <i class="fa fa-shopping-cart"></i>Orders
          <?php if ($pending_orders > 0): ?>
            <span class="badge bg-danger ms-2"><?= $pending_orders ?></span>
          <?php endif; ?>
        </a>
        <a class="nav-link active" href="manage_users.php">
          <i class="fa fa-users"></i>Users
        </a>
        <a class="nav-link" href="reports.php">
          <i class="fa fa-chart-bar"></i>Reports
        </a>
        <div class="border-top border-secondary my-3 mx-3" style="border-color: rgba(255,255,255,0.08) !important;">
        </div>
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
        <a href="admin_dashboard.php" class="mobile-nav-item">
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
        <a href="manage_users.php" class="mobile-nav-item active">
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
      <div class="top-header">
        <div>
          <h3><i class="fa fa-user me-2"></i>User Details</h3>
          <p class="text-muted mb-0">View and manage user information</p>
        </div>
        <div class="header-actions">
          <a href="manage_users.php" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i>
            <span class="d-none d-sm-inline ms-1">Back to Users</span>
          </a>
          <button class="btn btn-warning" onclick="window.print()">
            <i class="fa fa-print"></i>
            <span class="d-none d-sm-inline ms-1">Print</span>
          </button>
        </div>
      </div>

      <?= $message ?>

      <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <i class="fa fa-check-circle me-2"></i>User status updated successfully!
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-lg-8">
          <!-- User Profile Card -->
          <div class="user-profile-card">
            <div class="d-flex align-items-start">
              <div class="user-avatar">
                <?= strtoupper(substr($user['full_name'] ?: $user['username'], 0, 1)) ?>
              </div>
              <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                  <div>
                    <h4 class="mb-1"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h4>
                    <p class="text-muted mb-2">@<?= htmlspecialchars($user['username']) ?></p>
                    <span class="badge bg-<?= $user['role'] == 'admin' ? 'danger' : 'primary' ?> me-2">
                      <?= strtoupper($user['role']) ?>
                    </span>
                    <span class="badge bg-<?= ($user['is_active'] ?? 1) == 1 ? 'success' : 'secondary' ?>">
                      <?= ($user['is_active'] ?? 1) == 1 ? 'ACTIVE' : 'INACTIVE' ?>
                    </span>
                  </div>
                  <div>
                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                      <button class="btn btn-outline-warning btn-sm"
                        onclick="toggleStatus(<?= $user_id ?>, '<?= ($user['is_active'] ?? 1) == 1 ? 'active' : 'inactive' ?>')">
                        <i class="fa fa-power-off me-1"></i>
                        <?= ($user['is_active'] ?? 1) == 1 ? 'Deactivate' : 'Activate' ?>
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <hr class="my-4">

            <div class="row">
              <div class="col-md-6">
                <div class="info-row">
                  <span class="info-label"><i class="fa fa-envelope me-2"></i>Email:</span>
                  <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <div class="info-row">
                  <span class="info-label"><i class="fa fa-phone me-2"></i>Phone:</span>
                  <span class="info-value"><?= htmlspecialchars($user['phone'] ?: 'Not provided') ?></span>
                </div>
              </div>
              <div class="col-md-6">
                <div class="info-row">
                  <span class="info-label"><i class="fa fa-calendar me-2"></i>Joined:</span>
                  <span class="info-value"><?= date('F j, Y', strtotime($user['created_at'])) ?></span>
                </div>
                <div class="info-row">
                  <span class="info-label"><i class="fa fa-clock me-2"></i>Member for:</span>
                  <span class="info-value">
                    <?php
                    $joined = new DateTime($user['created_at']);
                    $now = new DateTime();
                    $diff = $joined->diff($now);
                    echo $diff->days . ' days';
                    ?>
                  </span>
                </div>
              </div>
            </div>

            <div class="info-row">
              <span class="info-label"><i class="fa fa-map-marker me-2"></i>Address:</span>
              <span class="info-value"><?= nl2br(htmlspecialchars($user['address'] ?: 'Not provided')) ?></span>
            </div>

            <!-- Role Update Form -->
            <div class="mt-4 p-3 bg-light rounded">
              <form method="POST" class="row g-3 align-items-end">
                <div class="col-md-8">
                  <label class="form-label fw-bold">Update User Role</label>
                  <select name="role" class="form-select" <?= $user['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                    <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>User (Customer)</option>
                    <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin (Administrator)</option>
                  </select>
                  <?php if ($user['id'] == $_SESSION['user_id']): ?>
                    <small class="text-muted">You cannot change your own role.</small>
                  <?php endif; ?>
                </div>
                <div class="col-md-4">
                  <button type="submit" name="update_role" class="btn btn-warning w-100"
                    <?= $user['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                    <i class="fa fa-save me-2"></i>Update Role
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Recent Orders -->
          <div class="user-profile-card">
            <h5 class="mb-4"><i class="fa fa-shopping-bag me-2"></i>Recent Orders</h5>

            <?php if ($orders && $orders->num_rows > 0): ?>
              <div class="table-container">
                <table class="table table-hover">
                  <thead>
                    <tr>
                      <th>Order #</th>
                      <th>Date</th>
                      <th>Total</th>
                      <th>Payment</th>
                      <th>Status</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                      <tr>
                        <td>
                          <strong><?= htmlspecialchars($order['order_number']) ?></strong>
                        </td>
                        <td>
                          <?= date('M d, Y', strtotime($order['created_at'])) ?>
                          <br>
                          <small class="text-muted"><?= date('h:i A', strtotime($order['created_at'])) ?></small>
                        </td>
                        <td>
                          <strong class="text-success">₦<?= number_format($order['total_amount'], 2) ?></strong>
                        </td>
                        <td>
                          <span class="badge bg-secondary"><?= ucfirst($order['payment_method']) ?></span>
                        </td>
                        <td>
                          <span class="status-badge status-<?= $order['status'] ?>">
                            <?= ucfirst($order['status']) ?>
                          </span>
                        </td>
                        <td>
                          <a href="view_order.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fa fa-eye"></i>
                          </a>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  </tbody>
                </table>
              </div>
              <a href="manage_orders.php?search=<?= urlencode($user['email']) ?>" class="btn btn-outline-warning btn-sm">
                <i class="fa fa-list me-2"></i>View All Orders
              </a>
            <?php else: ?>
              <div class="text-center py-4 text-muted">
                <i class="fa fa-inbox fa-3x mb-3 opacity-50"></i>
                <p>No orders yet</p>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-4">
          <!-- Statistics -->
          <div class="user-profile-card">
            <h5 class="mb-4"><i class="fa fa-chart-bar me-2"></i>Order Statistics</h5>

            <div class="row g-3">
              <div class="col-6">
                <div class="stat-card">
                  <h4 class="text-primary"><?= $stats['total_orders'] ?></h4>
                  <p>Total Orders</p>
                </div>
              </div>
              <div class="col-6">
                <div class="stat-card">
                  <h4 class="text-success">₦<?= number_format($stats['total_spent'], 0) ?></h4>
                  <p>Total Spent</p>
                </div>
              </div>
              <div class="col-6">
                <div class="stat-card">
                  <h4 class="text-info">₦<?= number_format($stats['avg_order_value'], 0) ?></h4>
                  <p>Avg. Order Value</p>
                </div>
              </div>
              <div class="col-6">
                <div class="stat-card">
                  <h4 class="text-warning"><?= $stats['pending_orders'] ?></h4>
                  <p>Pending Orders</p>
                </div>
              </div>
            </div>

            <hr class="my-4">

            <h6 class="mb-3">Order Breakdown</h6>
            <div class="chart-container" style="height: 200px;">
              <canvas id="orderStatusChart"></canvas>
            </div>

            <div class="mt-3">
              <div class="d-flex justify-content-between mb-2">
                <span><i class="fa fa-circle text-warning me-2"></i>Pending</span>
                <strong><?= $stats['pending_orders'] ?></strong>
              </div>
              <div class="d-flex justify-content-between mb-2">
                <span><i class="fa fa-circle text-info me-2"></i>Processing</span>
                <strong><?= $stats['processing_orders'] ?></strong>
              </div>
              <div class="d-flex justify-content-between mb-2">
                <span><i class="fa fa-circle text-success me-2"></i>Completed</span>
                <strong><?= $stats['completed_orders'] ?></strong>
              </div>
              <div class="d-flex justify-content-between">
                <span><i class="fa fa-circle text-danger me-2"></i>Cancelled</span>
                <strong><?= $stats['cancelled_orders'] ?></strong>
              </div>
            </div>
          </div>

          <!-- Account Actions -->
          <div class="user-profile-card">
            <h5 class="mb-4"><i class="fa fa-cog me-2"></i>Account Actions</h5>

            <div class="d-grid gap-2">
              <button class="btn btn-outline-primary" onclick="sendPasswordReset()">
                <i class="fa fa-key me-2"></i>Send Password Reset
              </button>

              <?php if ($user['id'] != $_SESSION['user_id']): ?>
                <button class="btn btn-outline-danger"
                  onclick="deleteUser(<?= $user_id ?>, '<?= htmlspecialchars($user['username']) ?>')">
                  <i class="fa fa-trash me-2"></i>Delete User
                </button>
              <?php endif; ?>

              <a href="mailto:<?= htmlspecialchars($user['email']) ?>" class="btn btn-outline-secondary">
                <i class="fa fa-envelope me-2"></i>Send Email
              </a>
            </div>
          </div>

          <!-- Activity Log (Placeholder) -->
          <div class="user-profile-card">
            <h5 class="mb-3"><i class="fa fa-history me-2"></i>Recent Activity</h5>
            <div class="text-center py-3 text-muted">
              <i class="fa fa-clock fa-2x mb-2 opacity-50"></i>
              <p class="mb-0 small">Activity tracking coming soon</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Toggle Status Form -->
    <form id="toggleStatusForm" method="POST" style="display: none;">
      <input type="hidden" name="status" id="toggle_status_value">
      <input type="hidden" name="toggle_status" value="1">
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

      mobileMenuBtn?.addEventListener('click', openSidebar);
      mobileMoreBtn?.addEventListener('click', openSidebar);
      closeSidebar?.addEventListener('click', closeSidebarFunc);
      sidebarOverlay?.addEventListener('click', closeSidebarFunc);

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('active')) {
          closeSidebarFunc();
        }
      });

      document.querySelectorAll('.sidebar .nav-link').forEach(link => {
        link.addEventListener('click', () => {
          if (window.innerWidth <= 992) setTimeout(closeSidebarFunc, 150);
        });
      });

      // Order Status Chart
      const ctx = document.getElementById('orderStatusChart').getContext('2d');
      new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: ['Pending', 'Processing', 'Completed', 'Cancelled'],
          datasets: [{
            data: [
              <?= $stats['pending_orders'] ?>,
              <?= $stats['processing_orders'] ?>,
              <?= $stats['completed_orders'] ?>,
              <?= $stats['cancelled_orders'] ?>
            ],
            backgroundColor: ['#ffc107', '#0dcaf0', '#198754', '#dc3545'],
            borderWidth: 2,
            borderColor: '#fff'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false }
          },
          cutout: '60%'
        }
      });

      // Toggle user status
      function toggleStatus(userId, currentStatus) {
        const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
        const action = newStatus === 'active' ? 'Activate' : 'Deactivate';

        Swal.fire({
          title: `${action} User?`,
          text: `Are you sure you want to ${action.toLowerCase()} this user?`,
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: newStatus === 'active' ? '#198754' : '#dc3545',
          confirmButtonText: `Yes, ${action.toLowerCase()}!`
        }).then((result) => {
          if (result.isConfirmed) {
            document.getElementById('toggle_status_value').value = newStatus;
            document.getElementById('toggleStatusForm').submit();
          }
        });
      }

      // Delete user
      function deleteUser(userId, username) {
        Swal.fire({
          title: 'Delete User?',
          text: `Are you sure you want to delete "${username}"? This action cannot be undone!`,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#dc3545',
          confirmButtonText: 'Yes, delete user!'
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = `manage_users.php?delete=${userId}`;
          }
        });
      }

      // Send password reset
      function sendPasswordReset() {
        Swal.fire({
          title: 'Send Password Reset?',
          text: 'A password reset link will be sent to the user\'s email.',
          icon: 'info',
          showCancelButton: true,
          confirmButtonColor: '#f3961c',
          confirmButtonText: 'Yes, send it!'
        }).then((result) => {
          if (result.isConfirmed) {
            Swal.fire({
              title: 'Coming Soon',
              text: 'Password reset functionality will be available soon!',
              icon: 'info'
            });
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