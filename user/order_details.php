<?php
// Order Details - /cofee/user/order_details.php
require_once '../config/db.php';
require_once '../config/functions.php';

// Check if user is logged in using the new function
requireLogin($conn);

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id == 0) {
  header('Location: orders.php');
  exit;
}

// Get order details - make sure it belongs to this user
$order = $conn->query("SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id")->fetch_assoc();

if (!$order) {
  header('Location: orders.php');
  exit;
}

// Get order items
$items = $conn->query("SELECT * FROM order_items WHERE order_id = $order_id");

// Get cart count for mobile badge
$cart_count = isset($_SESSION['cart_count']) ? $_SESSION['cart_count'] : 0;

// Get user details for fallback address
$user = getUserById($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Order Details - Coffee House</title>

  <!-- Stylesheets -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <style>
    body {
      background: #f4f6f9;
      padding-bottom: 80px;
    }

    .desktop-nav {
      background: #2c3e50 !important;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      padding: 10px 0;
    }

    .desktop-nav .navbar-brand {
      font-weight: 700;
      font-size: 1.5rem;
    }

    .order-details-container {
      max-width: 900px;
      margin: 30px auto;
      padding: 0 20px;
    }

    .order-header-card {
      background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
      color: white;
      padding: 30px;
      border-radius: 15px;
      margin-bottom: 30px;
    }

    .order-details-card {
      border: none;
      border-radius: 15px;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    }

    .status-badge {
      padding: 5px 15px;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: 600;
    }

    .status-pending {
      background: #ffc107;
      color: #000;
    }

    .status-processing {
      background: #17a2b8;
      color: #fff;
    }

    .status-completed {
      background: #28a745;
      color: #fff;
    }

    .status-cancelled {
      background: #dc3545;
      color: #fff;
    }

    .btn-back-orders {
      background: #6c757d;
      color: white;
      border: none;
      padding: 10px 25px;
      border-radius: 25px;
      transition: 0.3s;
    }

    .btn-back-orders:hover {
      background: #5a6268;
      color: white;
    }

    .item-image {
      width: 50px;
      height: 50px;
      object-fit: cover;
      border-radius: 8px;
    }

    .mobile-top-nav,
    .mobile-bottom-nav,
    .mobile-sidebar {
      display: none;
    }

    @media (max-width: 768px) {
      .desktop-nav {
        display: none !important;
      }

      .mobile-top-nav,
      .mobile-bottom-nav,
      .mobile-sidebar {
        display: block;
      }

      .order-details-container {
        margin-top: 70px;
        padding: 0 15px;
      }
    }

    /* Mobile Styles */
    .mobile-top-nav {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      background: #2c3e50;
      padding: 12px 20px;
      z-index: 1000;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }

    .mobile-top-nav-content {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .mobile-brand {
      color: white;
      text-decoration: none;
      font-weight: 700;
      font-size: 1.2rem;
    }

    .mobile-brand i {
      margin-right: 10px;
    }

    .mobile-menu-btn {
      background: none;
      border: none;
      color: white;
      font-size: 1.5rem;
    }

    .mobile-bottom-nav {
      display: none;
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: white;
      box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
      z-index: 1000;
      padding: 8px 0;
    }

    .mobile-bottom-nav-container {
      display: flex;
      justify-content: space-around;
      align-items: center;
    }

    .mobile-nav-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      color: #6c757d;
      text-decoration: none;
      font-size: 0.7rem;
      padding: 5px 10px;
      position: relative;
      background: none;
      border: none;
    }

    .mobile-nav-item i {
      font-size: 1.2rem;
      margin-bottom: 2px;
    }

    .mobile-nav-item.active {
      color: #28a745;
    }

    .mobile-nav-badge {
      position: absolute;
      top: -5px;
      right: -5px;
      background: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 0.6rem;
      min-width: 18px;
      text-align: center;
    }

    .mobile-sidebar {
      display: none;
      position: fixed;
      top: 0;
      left: -300px;
      width: 280px;
      height: 100%;
      background: #2c3e50;
      z-index: 1001;
      transition: left 0.3s ease;
      padding: 20px;
      overflow-y: auto;
    }

    .mobile-sidebar.active {
      left: 0;
    }

    .sidebar-overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.5);
      z-index: 1000;
    }

    .sidebar-overlay.active {
      display: block;
    }

    .mobile-sidebar-header {
      color: white;
      padding-bottom: 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      position: relative;
    }

    .mobile-sidebar-close {
      position: absolute;
      top: 0;
      right: 0;
      background: none;
      border: none;
      color: white;
      font-size: 1.5rem;
    }

    .mobile-sidebar-menu {
      margin-top: 20px;
    }

    .mobile-sidebar-menu a {
      display: block;
      color: rgba(255, 255, 255, 0.8);
      text-decoration: none;
      padding: 12px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.05);
      transition: 0.3s;
    }

    .mobile-sidebar-menu a:hover,
    .mobile-sidebar-menu a.active {
      color: #ffc107;
    }

    .mobile-sidebar-menu a i {
      width: 25px;
    }

    .mobile-sidebar-footer {
      position: absolute;
      bottom: 20px;
      left: 20px;
      right: 20px;
    }

    .scroll-top {
      position: fixed;
      bottom: 80px;
      right: 20px;
      width: 45px;
      height: 45px;
      border-radius: 50%;
      background: #28a745;
      color: white;
      border: none;
      font-size: 1.2rem;
      opacity: 0;
      transition: opacity 0.3s;
      z-index: 999;
    }

    .scroll-top.active {
      opacity: 1;
    }

    @media (max-width: 768px) {

      .mobile-top-nav,
      .mobile-bottom-nav,
      .mobile-sidebar {
        display: block;
      }
    }
  </style>
</head>

<body>

  <!-- Desktop Navigation -->
  <nav class="navbar navbar-expand-lg navbar-dark sticky-top desktop-nav">
    <div class="container">
      <a class="navbar-brand logo-text" href="../index.php">
        <i class="fa fa-coffee me-2"></i>Coffee<span class="text-warning">House</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav mx-auto">
          <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="../index.php#menu">Menu</a></li>
          <li class="nav-item"><a class="nav-link" href="../index.php#features">Features</a></li>
          <li class="nav-item"><a class="nav-link" href="../index.php#about">About</a></li>
          <li class="nav-item"><a class="nav-link" href="../index.php#contact">Contact</a></li>
        </ul>
        <ul class="navbar-nav ms-auto align-items-center">
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle text-warning fw-bold" href="#" data-bs-toggle="dropdown">
              <i class="fa fa-user-circle me-1"></i>
              <?= htmlspecialchars($_SESSION['username']); ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <?php if ($_SESSION['role'] == 'admin'): ?>
                <li><a class="dropdown-item" href="../admin/admin_dashboard.php">
                    <i class="fa fa-lock me-2 text-danger"></i>Admin Panel
                  </a></li>
                <li>
                  <hr class="dropdown-divider">
                </li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="profile.php">
                  <i class="fa fa-user me-2"></i>My Profile
                </a></li>
              <li><a class="dropdown-item" href="orders.php">
                  <i class="fa fa-shopping-bag me-2"></i>My Orders
                </a></li>
              <li>
                <hr class="dropdown-divider">
              </li>
              <li><a class="dropdown-item text-danger" href="../auth/logout.php">
                  <i class="fa fa-sign-out me-2"></i>Logout
                </a></li>
            </ul>
          </li>
          <li class="nav-item ms-3">
            <button id="theme-toggle" class="btn btn-outline-light btn-sm rounded-circle"
              style="width:38px;height:38px;">
              <i class="fa fa-moon"></i>
            </button>
          </li>
          <li class="nav-item ms-2">
            <a href="../index.php#cart" class="btn btn-warning position-relative">
              <i class="fa fa-shopping-cart"></i>
              <span
                class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill cart-count">0</span>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Mobile Top Navigation -->
  <div class="mobile-top-nav">
    <div class="mobile-top-nav-content">
      <a href="../index.php" class="mobile-brand">
        <i class="fa fa-coffee"></i>Coffee House
      </a>
      <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fa fa-bars"></i>
      </button>
    </div>
  </div>

  <!-- Sidebar Overlay -->
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- Mobile Sidebar -->
  <div class="mobile-sidebar" id="mobileSidebar">
    <div class="mobile-sidebar-header">
      <h4 class="mb-0"><i class="fa fa-coffee me-2"></i>Coffee House</h4>
      <p class="text-white-50 mb-0 mt-2 small">Premium Brews & Pastries</p>
      <button class="mobile-sidebar-close" id="mobileSidebarClose">
        <i class="fa fa-times"></i>
      </button>
    </div>
    <div class="mobile-sidebar-menu">
      <a href="../index.php"><i class="fa fa-home"></i>Home</a>
      <a href="../index.php#menu"><i class="fa fa-mug-saucer"></i>Menu</a>
      <a href="profile.php"><i class="fa fa-user"></i>My Profile</a>
      <a href="orders.php"><i class="fa fa-shopping-bag"></i>My Orders</a>
      <?php if ($_SESSION['role'] == 'admin'): ?>
        <a href="../admin/admin_dashboard.php"><i class="fa fa-lock text-danger"></i>Admin Panel</a>
      <?php endif; ?>
    </div>
    <div class="mobile-sidebar-footer">
      <div class="d-grid gap-2">
        <button id="theme-toggle-mobile" class="btn btn-outline-secondary">
          <i class="fa fa-moon me-2"></i>Toggle Theme
        </button>
        <a href="../auth/logout.php" class="btn btn-danger">
          <i class="fa fa-sign-out me-2"></i>Logout
        </a>
      </div>
    </div>
  </div>

  <!-- Mobile Bottom Navigation -->
  <div class="mobile-bottom-nav">
    <div class="mobile-bottom-nav-container">
      <a href="../index.php" class="mobile-nav-item">
        <i class="fa fa-home"></i>
        <span>Home</span>
      </a>
      <a href="../index.php#menu" class="mobile-nav-item">
        <i class="fa fa-mug-saucer"></i>
        <span>Menu</span>
      </a>
      <a href="../index.php" class="mobile-nav-item">
        <i class="fa fa-shopping-cart"></i>
        <span>Cart</span>
        <span class="mobile-nav-badge cart-count">0</span>
      </a>
      <a href="profile.php" class="mobile-nav-item">
        <i class="fa fa-user"></i>
        <span>Profile</span>
      </a>
      <a href="orders.php" class="mobile-nav-item active">
        <i class="fa fa-list"></i>
        <span>Orders</span>
      </a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="order-details-container">
    <a href="orders.php" class="btn btn-back-orders mb-3">
      <i class="fa fa-arrow-left me-2"></i>Back to Orders
    </a>

    <div class="order-header-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">Order #<?= htmlspecialchars($order['order_number']) ?></h3>
          <p class="mb-0 text-white-50">
            <i class="fa fa-calendar me-1"></i>
            <?= date('F j, Y g:i A', strtotime($order['created_at'])) ?>
          </p>
        </div>
        <span class="status-badge status-<?= $order['status'] ?>">
          <?= ucfirst($order['status']) ?>
        </span>
      </div>
    </div>

    <div class="order-details-card card">
      <div class="card-body p-4">
        <div class="row mb-4">
          <div class="col-md-6">
            <h6 class="fw-bold"><i class="fa fa-map-marker-alt me-2 text-warning"></i>Delivery Address</h6>
            <p class="text-muted mb-0">
              <?php
              // Check if delivery_address column exists, if not use customer_address or fallback
              if (isset($order['delivery_address']) && !empty($order['delivery_address'])) {
                echo nl2br(htmlspecialchars($order['delivery_address']));
              } elseif (isset($order['customer_address']) && !empty($order['customer_address'])) {
                echo nl2br(htmlspecialchars($order['customer_address']));
              } elseif (isset($user['address']) && !empty($user['address'])) {
                echo nl2br(htmlspecialchars($user['address']));
              } else {
                echo '<span class="text-muted">No address provided</span>';
              }
              ?>
            </p>
          </div>
          <div class="col-md-3">
            <h6 class="fw-bold"><i class="fa fa-credit-card me-2 text-warning"></i>Payment Method</h6>
            <p class="text-muted mb-0">
              <?php
              if (isset($order['payment_method']) && !empty($order['payment_method'])) {
                echo ucfirst(str_replace('_', ' ', $order['payment_method']));
              } else {
                echo '<span class="text-muted">N/A</span>';
              }
              ?>
            </p>
          </div>
          <div class="col-md-3">
            <h6 class="fw-bold"><i class="fa fa-calendar-check me-2 text-warning"></i>Order Date</h6>
            <p class="text-muted mb-0"><?= date('M d, Y', strtotime($order['created_at'])) ?></p>
          </div>
        </div>

        <h6 class="fw-bold mb-3"><i class="fa fa-shopping-bag me-2 text-warning"></i>Order Items</h6>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead class="table-light">
              <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Quantity</th>
                <th class="text-end">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $subtotal = 0;
              while ($item = $items->fetch_assoc()):
                $item_total = $item['price'] * $item['quantity'];
                $subtotal += $item_total;
                ?>
                <tr>
                  <td><?= htmlspecialchars($item['product_name']) ?></td>
                  <td>₦<?= number_format($item['price'], 2) ?></td>
                  <td><?= $item['quantity'] ?></td>
                  <td class="text-end">₦<?= number_format($item_total, 2) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" class="text-end fw-bold">Subtotal:</td>
                <td class="text-end">₦<?= number_format($subtotal, 2) ?></td>
              </tr>
              <?php
              $delivery_fee = $subtotal > 5000 ? 0 : 500;
              $total = $subtotal + $delivery_fee;
              ?>
              <tr>
                <td colspan="3" class="text-end fw-bold">Delivery Fee:</td>
                <td class="text-end">₦<?= number_format($delivery_fee, 2) ?></td>
              </tr>
              <tr class="table-success">
                <td colspan="3" class="text-end fw-bold">Total:</td>
                <td class="text-end fw-bold">₦<?= number_format($order['total_amount'], 2) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <div class="text-center mt-4">
          <a href="../index.php#menu" class="btn btn-warning me-2">
            <i class="fa fa-coffee me-2"></i>Order More
          </a>
          <a href="orders.php" class="btn btn-secondary">
            <i class="fa fa-list me-2"></i>View All Orders
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Scroll to Top Button -->
  <button class="scroll-top" id="scrollTop">
    <i class="fa fa-arrow-up"></i>
  </button>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Mobile Sidebar
    const mobileSidebar = document.getElementById('mobileSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileSidebarClose = document.getElementById('mobileSidebarClose');

    function openSidebar() {
      mobileSidebar.classList.add('active');
      sidebarOverlay.classList.add('active');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebarFunc() {
      mobileSidebar.classList.remove('active');
      sidebarOverlay.classList.remove('active');
      document.body.style.overflow = '';
    }

    mobileMenuBtn?.addEventListener('click', openSidebar);
    mobileSidebarClose?.addEventListener('click', closeSidebarFunc);
    sidebarOverlay?.addEventListener('click', closeSidebarFunc);

    document.querySelectorAll('.mobile-sidebar-menu a').forEach(link => {
      link.addEventListener('click', () => {
        setTimeout(closeSidebarFunc, 150);
      });
    });

    // Theme Toggle
    const themeToggle = document.getElementById("theme-toggle");
    const themeToggleMobile = document.getElementById("theme-toggle-mobile");
    const html = document.documentElement;

    const savedTheme = localStorage.getItem('theme') || 'light';
    html.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);

    function updateThemeIcon(theme) {
      const icon = theme === 'light' ? 'fa-moon' : 'fa-sun';
      if (themeToggle) themeToggle.innerHTML = `<i class="fa ${icon}"></i>`;
      if (themeToggleMobile) themeToggleMobile.innerHTML = `<i class="fa ${icon} me-2"></i>Toggle Theme`;
    }

    function toggleTheme() {
      const currentTheme = html.getAttribute('data-bs-theme');
      const newTheme = currentTheme === 'light' ? 'dark' : 'light';
      html.setAttribute('data-bs-theme', newTheme);
      localStorage.setItem('theme', newTheme);
      updateThemeIcon(newTheme);
    }

    themeToggle?.addEventListener('click', toggleTheme);
    themeToggleMobile?.addEventListener('click', toggleTheme);

    // Navbar Scroll Effect
    window.addEventListener('scroll', () => {
      const navbar = document.querySelector('.desktop-nav');
      if (navbar && window.scrollY > 50) {
        navbar.classList.add('scrolled');
      } else if (navbar) {
        navbar.classList.remove('scrolled');
      }
    });

    // Scroll to Top
    const scrollTop = document.getElementById('scrollTop');
    window.addEventListener('scroll', () => {
      if (window.scrollY > 300) {
        scrollTop.classList.add('active');
      } else {
        scrollTop.classList.remove('active');
      }
    });

    scrollTop.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Cart count
    function updateCartCount() {
      const cart = JSON.parse(localStorage.getItem('coffeeCart')) || [];
      const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
      document.querySelectorAll('.cart-count').forEach(el => {
        el.textContent = totalItems;
      });
    }
    updateCartCount();
    window.addEventListener('storage', (e) => {
      if (e.key === 'coffeeCart') updateCartCount();
    });
  </script>
</body>

</html>