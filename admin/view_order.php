<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...

if (!isset($_GET['id'])) {
  header('Location: manage_orders.php');
  exit;
}

$order_id = intval($_GET['id']);

// Get order details
$order = $conn->query("SELECT o.*, u.username, u.email as user_email, u.phone as user_phone 
                       FROM orders o LEFT JOIN users u ON o.user_id = u.id 
                       WHERE o.id = $order_id")->fetch_assoc();

if (!$order) {
  header('Location: manage_orders.php');
  exit;
}

// Get order items
$items = $conn->query("SELECT * FROM order_items WHERE order_id = $order_id");

// Update order status
if (isset($_POST['update_status'])) {
  $status = mysqli_real_escape_string($conn, $_POST['status']);

  // Get current status before update
  $current = $conn->query("SELECT status FROM orders WHERE id = $order_id")->fetch_assoc();
  $old_status = $current['status'] ?? '';

  $conn->query("UPDATE orders SET status = '$status' WHERE id = $order_id");

  // If cancelled, restore stock
  if ($status == 'cancelled' && $old_status != 'cancelled') {
    $items_stock = $conn->query("SELECT product_id, quantity FROM order_items WHERE order_id = $order_id");
    while ($item = $items_stock->fetch_assoc()) {
      if ($item['product_id'] > 0) {
        $conn->query("UPDATE products SET stock = stock + {$item['quantity']} WHERE id = {$item['product_id']}");
      }
    }
  }

  // If completed, reduce stock if not already reduced
  if ($status == 'completed' && $old_status != 'completed' && $old_status != 'processing') {
    $items_stock = $conn->query("SELECT product_id, quantity FROM order_items WHERE order_id = $order_id");
    while ($item = $items_stock->fetch_assoc()) {
      if ($item['product_id'] > 0) {
        $conn->query("UPDATE products SET stock = stock - {$item['quantity']} WHERE id = {$item['product_id']} AND stock >= {$item['quantity']}");
      }
    }
  }

  header("Location: view_order.php?id=$order_id&updated=1");
  exit;
}

$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];

// Calculate totals
$subtotal = 0;
$items_array = [];
while ($item = $items->fetch_assoc()) {
  $subtotal += $item['price'] * $item['quantity'];
  $items_array[] = $item;
}
$items->data_seek(0);
$delivery_fee = $subtotal > 5000 ? 0 : 500;
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Order #<?= htmlspecialchars($order['order_number']) ?> - Coffee House Admin</title>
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

    /* Order Cards */
    .order-card {
      background: white;
      border-radius: 15px;
      padding: 20px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
      margin-bottom: 20px;
      transition: all 0.3s;
    }

    .order-card:hover {
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    }

    .order-card h5 {
      font-weight: 600;
      color: #1a1a2e;
    }

    .order-card h5 i {
      color: #f3961c;
    }

    .table thead th {
      font-weight: 600;
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #6c757d;
      border-top: none;
      padding: 12px 15px;
      background: #f8f9fa;
    }

    .table tbody td {
      vertical-align: middle;
      padding: 10px 15px;
    }

    .table tfoot td {
      padding: 10px 15px;
    }

    /* Status Badge */
    .status-badge {
      padding: 8px 20px;
      border-radius: 25px;
      font-size: 0.9rem;
      font-weight: 600;
      display: inline-block;
    }

    .status-pending {
      background: #fff3cd;
      color: #856404;
      border: 1px solid #ffc107;
    }

    .status-processing {
      background: #cce5ff;
      color: #004085;
      border: 1px solid #0dcaf0;
    }

    .status-completed {
      background: #d4edda;
      color: #155724;
      border: 1px solid #28a745;
    }

    .status-cancelled {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #dc3545;
    }

    /* Timeline */
    .timeline {
      position: relative;
      padding-left: 25px;
    }

    .timeline::before {
      content: '';
      position: absolute;
      left: 0;
      top: 5px;
      bottom: 5px;
      width: 2px;
      background: #e9ecef;
    }

    .timeline-item {
      position: relative;
      padding: 10px 0 10px 20px;
      border-left: 3px solid #28a745;
      margin-bottom: 10px;
    }

    .timeline-item:last-child {
      margin-bottom: 0;
    }

    .timeline-item::before {
      content: '';
      position: absolute;
      left: -7px;
      top: 14px;
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: #28a745;
      border: 2px solid white;
      box-shadow: 0 0 0 2px #28a745;
    }

    .timeline-item.pending {
      border-left-color: #ffc107;
    }

    .timeline-item.pending::before {
      background: #ffc107;
      box-shadow: 0 0 0 2px #ffc107;
    }

    .timeline-item.completed {
      border-left-color: #28a745;
    }

    .timeline-item.completed::before {
      background: #28a745;
      box-shadow: 0 0 0 2px #28a745;
    }

    .timeline-item.cancelled {
      border-left-color: #dc3545;
    }

    .timeline-item.cancelled::before {
      background: #dc3545;
      box-shadow: 0 0 0 2px #dc3545;
    }

    .timeline-item strong {
      display: block;
      font-weight: 600;
    }

    .timeline-item p {
      font-size: 0.85rem;
      margin: 2px 0 0;
    }

    /* Info Row */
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

    .badge-payment {
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 600;
      background: #6c757d;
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

      .top-header .header-actions {
        width: 100%;
      }

      .top-header .header-actions .btn {
        flex: 1;
        justify-content: center;
      }

      .order-card {
        padding: 15px;
      }
    }

    @media (max-width: 576px) {
      .top-header h3 {
        font-size: 1.2rem;
      }

      .top-header p {
        font-size: 0.8rem;
      }

      .table thead th,
      .table tbody td,
      .table tfoot td {
        padding: 6px 8px;
        font-size: 0.75rem;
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

      .status-badge {
        font-size: 0.75rem;
        padding: 6px 15px;
      }

      .order-card {
        padding: 12px;
      }

      .main-content {
        padding: 10px;
      }

      .timeline-item {
        padding: 6px 0 6px 15px;
      }

      .header-actions .btn span {
        display: none !important;
      }
    }

    @media print {

      .sidebar,
      .mobile-top-nav,
      .mobile-bottom-nav,
      .sidebar-overlay,
      .top-header .btn,
      .order-card:last-child .btn,
      .order-card:last-child form {
        display: none !important;
      }

      .main-content {
        margin: 0 !important;
        padding: 20px !important;
      }

      .order-card {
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
      <a class="nav-link active" href="manage_orders.php"><i
          class="fa fa-shopping-cart"></i>Orders<?php if ($pending_orders > 0): ?><span
            class="badge bg-danger ms-2"><?= $pending_orders ?></span><?php endif; ?></a>
      <a class="nav-link" href="manage_users.php"><i class="fa fa-users"></i>Users</a>
      <a class="nav-link" href="reports.php"><i class="fa fa-chart-bar"></i>Reports</a>
      <div class="border-top border-secondary my-3 mx-3" style="border-color: rgba(255,255,255,0.08) !important;"></div>
      <a class="nav-link" href="../index.php" target="_blank"><i class="fa fa-eye"></i>View Site</a>
      <a class="nav-link text-danger" href="../auth/logout.php"><i class="fa fa-sign-out"></i>Logout</a>
    </nav>
  </div>

  <!-- Mobile Bottom Navigation -->
  <div class="mobile-bottom-nav">
    <div class="mobile-bottom-nav-container">
      <a href="admin_dashboard.php" class="mobile-nav-item"><i class="fa fa-dashboard"></i><span>Dashboard</span></a>
      <a href="manage_products.php" class="mobile-nav-item"><i class="fa fa-coffee"></i><span>Products</span></a>
      <a href="manage_orders.php" class="mobile-nav-item active"><i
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
        <h3><i class="fa fa-shopping-cart me-2"></i>Order Details</h3>
        <p class="text-muted mb-0">Order #<?= htmlspecialchars($order['order_number']) ?></p>
      </div>
      <div class="header-actions">
        <button class="btn btn-secondary" onclick="window.print()">
          <i class="fa fa-print"></i><span class="d-none d-sm-inline ms-1">Print</span>
        </button>
        <a href="manage_orders.php" class="btn btn-warning">
          <i class="fa fa-arrow-left"></i><span class="d-none d-sm-inline ms-1">Back to Orders</span>
        </a>
      </div>
    </div>

    <?php if (isset($_GET['updated'])): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <i class="fa fa-check-circle me-2"></i>Order status updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="row">
      <div class="col-lg-8">
        <!-- Order Items -->
        <div class="order-card">
          <h5 class="mb-4"><i class="fa fa-list me-2"></i>Order Items</h5>
          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th>Product</th>
                  <th class="text-center">Qty</th>
                  <th class="text-end">Unit Price</th>
                  <th class="text-end">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items_array as $item): ?>
                  <tr>
                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                    <td class="text-center"><?= $item['quantity'] ?></td>
                    <td class="text-end">₦<?= number_format($item['price'], 2) ?></td>
                    <td class="text-end">₦<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot class="table-light">
                <tr>
                  <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                  <td class="text-end">₦<?= number_format($subtotal, 2) ?></td>
                </tr>
                <tr>
                  <td colspan="3" class="text-end"><strong>Delivery Fee:</strong></td>
                  <td class="text-end">
                    <?php if ($delivery_fee == 0): ?>
                      <span class="text-success fw-bold">FREE</span>
                    <?php else: ?>
                      ₦<?= number_format($delivery_fee, 2) ?>
                    <?php endif; ?>
                  </td>
                </tr>
                <tr>
                  <td colspan="3" class="text-end"><strong>Total:</strong></td>
                  <td class="text-end"><strong
                      class="text-success fs-5">₦<?= number_format($order['total_amount'], 2) ?></strong></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

        <!-- Order Timeline -->
        <div class="order-card">
          <h5 class="mb-4"><i class="fa fa-clock me-2"></i>Order Timeline</h5>
          <div class="timeline">
            <div class="timeline-item <?= $order['status'] ?>">
              <strong>Order Placed</strong>
              <p class="text-muted mb-0"><?= date('F j, Y g:i A', strtotime($order['created_at'])) ?></p>
            </div>
            <?php if ($order['status'] != 'pending' && $order['status'] != 'cancelled'): ?>
              <div class="timeline-item <?= $order['status'] ?>">
                <strong>Processing</strong>
                <p class="text-muted mb-0">Order is being prepared</p>
              </div>
            <?php endif; ?>
            <?php if ($order['status'] == 'completed'): ?>
              <div class="timeline-item completed">
                <strong>Completed</strong>
                <p class="text-muted mb-0">Order has been delivered</p>
              </div>
            <?php endif; ?>
            <?php if ($order['status'] == 'cancelled'): ?>
              <div class="timeline-item cancelled">
                <strong>Cancelled</strong>
                <p class="text-muted mb-0">Order was cancelled</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <!-- Customer Information -->
        <div class="order-card">
          <h5 class="mb-3"><i class="fa fa-user me-2"></i>Customer Information</h5>
          <div class="info-row">
            <span class="info-label">Name:</span>
            <span
              class="info-value"><?= htmlspecialchars($order['customer_name'] ?: $order['username'] ?: 'Guest') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Email:</span>
            <span
              class="info-value"><?= htmlspecialchars($order['customer_email'] ?: $order['user_email'] ?: 'N/A') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Phone:</span>
            <span
              class="info-value"><?= htmlspecialchars($order['customer_phone'] ?: $order['user_phone'] ?: 'N/A') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Address:</span>
            <span class="info-value"><?= nl2br(htmlspecialchars($order['customer_address'] ?: 'N/A')) ?></span>
          </div>
        </div>

        <!-- Order Information -->
        <div class="order-card">
          <h5 class="mb-3"><i class="fa fa-info-circle me-2"></i>Order Information</h5>
          <div class="info-row">
            <span class="info-label">Order Number:</span>
            <span class="info-value"><strong><?= htmlspecialchars($order['order_number']) ?></strong></span>
          </div>
          <div class="info-row">
            <span class="info-label">Order Date:</span>
            <span class="info-value"><?= date('F j, Y', strtotime($order['created_at'])) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Payment Method:</span>
            <span class="info-value">
              <span class="badge-payment"><?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?></span>
            </span>
          </div>

          <hr class="my-3">

          <!-- Update Status -->
          <form method="POST" id="statusForm">
            <label class="form-label fw-bold mb-2">Update Status</label>
            <select name="status" class="form-select mb-3" id="statusSelect">
              <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
              <option value="processing" <?= $order['status'] == 'processing' ? 'selected' : '' ?>>Processing</option>
              <option value="completed" <?= $order['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
              <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
            <button type="submit" name="update_status" class="btn btn-warning w-100">
              <i class="fa fa-save me-2"></i>Update Status
            </button>
          </form>
        </div>

        <!-- Current Status -->
        <div class="order-card text-center">
          <h5 class="mb-3">Current Status</h5>
          <span class="status-badge status-<?= $order['status'] ?>">
            <i class="fa fa-<?=
              $order['status'] == 'pending' ? 'clock' :
              ($order['status'] == 'processing' ? 'spinner fa-spin' :
                ($order['status'] == 'completed' ? 'check-circle' : 'times-circle'))
              ?> me-2"></i>
            <?= strtoupper($order['status']) ?>
          </span>
        </div>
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

    // Confirm status change with SweetAlert
    document.getElementById('statusForm')?.addEventListener('submit', function (e) {
      e.preventDefault();
      const status = document.getElementById('statusSelect').value;
      const statusLabels = {
        'pending': 'Pending',
        'processing': 'Processing',
        'completed': 'Completed',
        'cancelled': 'Cancelled'
      };

      Swal.fire({
        title: 'Update Order Status?',
        text: `Change order status to "${statusLabels[status]}"?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#f3961c',
        confirmButtonText: 'Yes, update it!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          this.submit();
        }
      });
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