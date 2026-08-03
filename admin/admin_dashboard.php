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
    <link rel="stylesheet" href="../css/admindash.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    
  </style>
</head>

<body>
  <!-- Page Loader Overlay -->
  <div id="pageLoader">
    <div class="loader-coffee">☕</div>
    <div class="loader-spinner"></div>
    <div class="loader-text">Loading Dashboard</div>
    <div class="loader-dots">
      <span></span>
      <span></span>
      <span></span>
    </div>
  </div>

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
      <a class="nav-link text-danger" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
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
      <a href="#" class="mobile-nav-item" data-bs-toggle="modal" data-bs-target="#logoutModal">
        <i class="fa fa-sign-out-alt text-danger"></i>
        <span>Logout</span>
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

  <!-- Logout Confirmation Modal -->
  <div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="fa fa-sign-out-alt me-2 text-danger"></i>Confirm Logout
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center py-4">
          <i class="fa fa-question-circle fa-3x text-warning mb-3"></i>
          <h6>Are you sure you want to logout?</h6>
          <p class="text-muted small">You will be redirected to the admin login page.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="fa fa-times me-1"></i>Cancel
          </button>
          <a href="admin_logout.php" class="btn btn-danger">
            <i class="fa fa-sign-out-alt me-1"></i>Logout
          </a>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Page Loader - Show on page load
    document.addEventListener('DOMContentLoaded', function () {
      const pageLoader = document.getElementById('pageLoader');

      // Show loader immediately
      pageLoader.classList.add('active');

      // Hide loader after page is fully loaded with all assets
      window.addEventListener('load', function () {
        setTimeout(function () {
          pageLoader.classList.remove('active');
        }, 800); // Slightly longer to ensure smooth transition
      });

      // Fallback: Hide loader after 5 seconds maximum
      setTimeout(function () {
        if (pageLoader.classList.contains('active')) {
          pageLoader.classList.remove('active');
        }
      }, 5000);
    });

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

    // Refresh button loader
    document.querySelector('.btn-outline-primary')?.addEventListener('click', function (e) {
      const pageLoader = document.getElementById('pageLoader');
      pageLoader.classList.add('active');
      // Reload will happen, but loader shows immediately
    });
  </script>
</body>

</html>