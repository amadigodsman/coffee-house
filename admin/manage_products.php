<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...

$message = '';

// Display validation errors from session
if (isset($_SESSION['update_errors']) && !empty($_SESSION['update_errors'])) {
  $error_html = '<div class="alert alert-danger alert-dismissible fade show">';
  $error_html .= '<i class="fa fa-exclamation-circle me-2"></i> Please fix the following errors:<br>';
  foreach ($_SESSION['update_errors'] as $err) {
    $error_html .= '• ' . htmlspecialchars($err) . '<br>';
  }
  $error_html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
  $error_html .= '</div>';
  $message = $error_html;
  unset($_SESSION['update_errors']);
}

// Display success message from session
if (isset($_SESSION['update_success'])) {
  $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fa fa-check-circle me-2"></i>' . htmlspecialchars($_SESSION['update_success']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
  unset($_SESSION['update_success']);
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';

// Add Product
if (isset($_POST['add_product'])) {
  $name = mysqli_real_escape_string($conn, $_POST['name']);
  $description = mysqli_real_escape_string($conn, $_POST['description']);
  $price = floatval($_POST['price']);
  $category = mysqli_real_escape_string($conn, $_POST['category']);
  $stock = intval($_POST['stock']);

  $image = '';
  if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
    $target_dir = "../uploads/products/";
    if (!file_exists($target_dir))
      mkdir($target_dir, 0777, true);

    $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $file_name = time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $file_name;

    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($file_extension, $allowed_types)) {
      if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
        $image = 'uploads/products/' . $file_name;
      }
    }
  }

  if (empty($image))
    $image = $_POST['image_url'] ?: 'https://images.unsplash.com/photo-1509042239860-f550ce710b93';

  $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, category, stock) VALUES (?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("ssdssi", $name, $description, $price, $image, $category, $stock);

  if ($stmt->execute()) {
    $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fa fa-check-circle me-2"></i>Product added successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
  } else {
    $message = '<div class="alert alert-danger alert-dismissible fade show"><i class="fa fa-exclamation-circle me-2"></i>Error adding product.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
  }
}

// Delete product
if (isset($_GET['delete'])) {
  $id = intval($_GET['delete']);
  $conn->query("DELETE FROM products WHERE id = $id");
  header('Location: manage_products.php?msg=deleted');
  exit;
}

// Toggle availability
if (isset($_GET['toggle'])) {
  $id = intval($_GET['toggle']);
  $conn->query("UPDATE products SET is_available = NOT is_available WHERE id = $id");
  header('Location: manage_products.php');
  exit;
}

$sql = "SELECT * FROM products WHERE 1=1";
if ($search)
  $sql .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
if ($category_filter)
  $sql .= " AND category = '$category_filter'";
$sql .= " ORDER BY category, name";

$products = $conn->query($sql);
$categories = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Manage Products - Coffee House Admin</title>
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

  .top-header .btn-warning {
    border-radius: 25px;
    padding: 10px 25px;
    font-weight: 600;
    transition: all 0.3s;
  }

  .top-header .btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(243, 150, 28, 0.4);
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

  .filter-bar .input-group-text {
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-right: none;
    border-radius: 10px 0 0 10px;
  }

  .filter-bar .btn-primary {
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s;
  }

  .filter-bar .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
  }

  /* Product Grid */
  .product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
  }

  .product-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
    transition: all 0.3s;
    position: relative;
    display: flex;
    flex-direction: column;
  }

  .product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
  }

  .product-card .stock-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    z-index: 2;
  }

  .product-card .stock-badge .badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
  }

  .product-card .product-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    border-radius: 10px;
    margin-bottom: 15px;
    background: #f8f9fa;
  }

  .product-card .category-badge {
    background: #e9ecef;
    padding: 2px 12px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
    color: #6c757d;
  }

  .product-card .btn-action {
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 0.8rem;
    transition: all 0.3s;
  }

  .product-card .btn-action:hover {
    transform: translateY(-2px);
  }

  .product-card .btn-outline-primary:hover {
    background: #0d6efd;
    color: white;
  }

  .product-card .btn-outline-warning:hover {
    background: #ffc107;
    color: white;
  }

  .product-card .btn-outline-danger:hover {
    background: #dc3545;
    color: white;
  }

  /* Modal Styles */
  .modal-content {
    border-radius: 15px;
    border: none;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
  }

  .modal-header {
    border-bottom: 1px solid #e9ecef;
    padding: 20px 25px;
  }

  .modal-header.bg-warning {
    border-radius: 15px 15px 0 0;
  }

  .modal-header.bg-primary {
    border-radius: 15px 15px 0 0;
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

  .modal-footer .btn-warning {
    border-radius: 10px;
    font-weight: 600;
  }

  .modal-footer .btn-primary {
    border-radius: 10px;
    font-weight: 600;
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

    .top-header .btn-warning {
      width: 100%;
      justify-content: center;
    }

    .filter-bar .row {
      gap: 10px;
    }

    .filter-bar .btn {
      width: 100%;
    }

    .product-grid {
      grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
      gap: 15px;
    }
  }

  @media (max-width: 576px) {
    .top-header h3 {
      font-size: 1.2rem;
    }

    .top-header p {
      font-size: 0.8rem;
    }

    .product-grid {
      grid-template-columns: 1fr;
      gap: 15px;
    }

    .product-card {
      padding: 15px;
    }

    .product-card .product-image {
      height: 160px;
    }

    .modal-dialog {
      margin: 10px;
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
      <a class="nav-link active" href="manage_products.php"><i class="fa fa-coffee"></i>Products</a>
      <a class="nav-link" href="manage_orders.php"><i
          class="fa fa-shopping-cart"></i>Orders<?php if ($pending_orders > 0): ?><span
          class="badge bg-danger ms-2"><?= $pending_orders ?></span><?php endif; ?></a>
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
      <a href="manage_products.php" class="mobile-nav-item active"><i class="fa fa-coffee"></i><span>Products</span></a>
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
        <h3><i class="fa fa-coffee me-2"></i>Manage Products</h3>
        <p class="text-muted mb-0">Add, edit, or remove products from your menu</p>
      </div>
      <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addProductModal">
        <i class="fa fa-plus me-2"></i>Add New Product
      </button>
    </div>

    <?= $message ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
    <div class="alert alert-info alert-dismissible fade show"><i class="fa fa-info-circle me-2"></i>Product deleted
      successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fa fa-check-circle me-2"></i>Product updated
      successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="filter-bar">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-5 col-sm-6">
          <label class="form-label fw-bold small text-muted"><i class="fa fa-search me-1"></i>Search</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fa fa-search"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Search products..."
              value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>
        <div class="col-md-4 col-sm-6">
          <label class="form-label fw-bold small text-muted"><i class="fa fa-tag me-1"></i>Category</label>
          <select name="category" class="form-select">
            <option value="">All Categories</option>
            <?php $categories->data_seek(0);
            while ($cat = $categories->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($cat['category']) ?>"
              <?= $category_filter == $cat['category'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['category']) ?>
            </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-primary w-100"><i class="fa fa-filter me-2"></i>Apply Filters</button>
        </div>
      </form>
    </div>

    <!-- Product Grid -->
    <div class="product-grid">
      <?php if ($products && $products->num_rows > 0): ?>
      <?php while ($product = $products->fetch_assoc()): ?>
      <div class="product-card">
        <div class="stock-badge">
          <?php if ($product['is_available']): ?>
          <span class="badge bg-success"><i class="fa fa-check-circle me-1"></i>Available</span>
          <?php else: ?>
          <span class="badge bg-secondary"><i class="fa fa-times-circle me-1"></i>Unavailable</span>
          <?php endif; ?>
        </div>
        <img src="../<?= htmlspecialchars($product['image']) ?>" class="product-image"
          alt="<?= htmlspecialchars($product['name']) ?>"
          onerror="this.src='https://images.unsplash.com/photo-1509042239860-f550ce710b93'">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <h5 class="mb-0"><?= htmlspecialchars($product['name']) ?></h5>
          <span class="category-badge"><?= htmlspecialchars($product['category']) ?></span>
        </div>
        <p class="text-muted small mb-3 flex-grow-1">
          <?= htmlspecialchars(substr($product['description'] ?? '', 0, 80)) ?>...
        </p>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="text-success mb-0">₦<?= number_format($product['price'], 2) ?></h4>
          <span class="text-muted small"><i class="fa fa-box me-1"></i><?= $product['stock'] ?> in stock</span>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-outline-primary btn-action flex-grow-1"
            onclick="editProduct(<?= htmlspecialchars(json_encode($product)) ?>)">
            <i class="fa fa-edit me-1"></i>Edit
          </button>
          <a href="?toggle=<?= $product['id'] ?>" class="btn btn-outline-warning btn-action"
            title="<?= $product['is_available'] ? 'Hide' : 'Show' ?>">
            <i class="fa fa-eye<?= $product['is_available'] ? '' : '-slash' ?>"></i>
          </a>
          <button class="btn btn-outline-danger btn-action"
            onclick="deleteProduct(<?= $product['id'] ?>, '<?= htmlspecialchars($product['name']) ?>')">
            <i class="fa fa-trash"></i>
          </button>
        </div>
      </div>
      <?php endwhile; ?>
      <?php else: ?>
      <div style="grid-column:1/-1;">
        <div class="alert alert-info text-center py-5">
          <i class="fa fa-coffee fa-4x mb-3 opacity-50 d-block"></i>
          <h4>No products found</h4>
          <p class="mb-0">Try adjusting your filters or add a new product</p>
          <button class="btn btn-warning mt-3" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fa fa-plus me-2"></i>Add Product
          </button>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Add Product Modal -->
  <div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-warning text-white">
          <h5 class="modal-title"><i class="fa fa-plus-circle me-2"></i>Add New Product</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" enctype="multipart/form-data">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-8 mb-3">
                <label class="form-label fw-bold">Product Name *</label>
                <input type="text" name="name" class="form-control" required placeholder="Enter product name">
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Price (₦) *</label>
                <input type="number" name="price" class="form-control" step="0.01" min="0" required placeholder="0.00">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Description</label>
              <textarea name="description" class="form-control" rows="3"
                placeholder="Enter product description"></textarea>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Category</label>
                <select name="category" class="form-select">
                  <option value="Hot Coffee">Hot Coffee</option>
                  <option value="Cold Coffee">Cold Coffee</option>
                  <option value="Specialty">Specialty</option>
                  <option value="Tea">Tea</option>
                  <option value="Pastries">Pastries</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Stock</label>
                <input type="number" name="stock" class="form-control" value="999" min="0">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Upload Image</label>
              <input type="file" name="image" class="form-control" accept="image/*" id="addImageUpload">
              <div id="addImagePreview" class="mt-2"></div>
              <small class="text-muted">Supported: JPG, PNG, GIF, WEBP</small>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Or Image URL</label>
              <input type="text" name="image_url" class="form-control" placeholder="https://example.com/image.jpg">
              <small class="text-muted">Paste an image URL if not uploading a file</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="add_product" class="btn btn-warning">
              <i class="fa fa-plus me-2"></i>Add Product
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Product Modal -->
  <div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="fa fa-edit me-2"></i>Edit Product</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="update_product.php" enctype="multipart/form-data" id="editProductForm">
          <input type="hidden" name="product_id" id="edit_id">
          <input type="hidden" name="current_image" id="edit_current_image">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-8 mb-3">
                <label class="form-label fw-bold">Product Name *</label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Price (₦) *</label>
                <input type="number" name="price" id="edit_price" class="form-control" step="0.01" min="0" required>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-bold">Description</label>
              <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Category</label>
                <select name="category" id="edit_category" class="form-select">
                  <option value="Hot Coffee">Hot Coffee</option>
                  <option value="Cold Coffee">Cold Coffee</option>
                  <option value="Specialty">Specialty</option>
                  <option value="Tea">Tea</option>
                  <option value="Pastries">Pastries</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Stock</label>
                <input type="number" name="stock" id="edit_stock" class="form-control" min="0">
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-bold">Current Image</label>
              <div id="current_image_preview" class="mb-2"></div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-bold">Upload New Image (Optional)</label>
              <input type="file" name="image" class="form-control" accept="image/*" id="editImageUpload">
              <div id="editImagePreview" class="mt-2"></div>
              <small class="text-muted">Leave empty to keep current image</small>
            </div>

            <div class="mb-3">
              <label class="form-label fw-bold">Or Image URL (Optional)</label>
              <input type="text" name="image_url" id="edit_image_url" class="form-control"
                placeholder="https://example.com/image.jpg">
              <small class="text-muted">Paste an image URL if not uploading a file</small>
            </div>

            <div class="mb-3">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_available" id="edit_available" value="1"
                  checked>
                <label class="form-check-label" for="edit_available">Product Available</label>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="update_product" class="btn btn-primary">
              <i class="fa fa-save me-2"></i>Update Product
            </button>
          </div>
        </form>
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

  // Image preview for add modal
  document.getElementById('addImageUpload')?.addEventListener('change', function(e) {
    const preview = document.getElementById('addImagePreview');
    preview.innerHTML = '';
    if (this.files && this.files[0]) {
      const reader = new FileReader();
      reader.onload = function(e) {
        preview.innerHTML =
          `<img src="${e.target.result}" class="img-thumbnail" style="max-height:120px;"><br><small class="text-success"><i class="fa fa-check-circle"></i> Image ready</small>`;
      };
      reader.readAsDataURL(this.files[0]);
    }
  });

  // Image preview for edit modal
  document.getElementById('editImageUpload')?.addEventListener('change', function(e) {
    const preview = document.getElementById('editImagePreview');
    preview.innerHTML = '';
    if (this.files && this.files[0]) {
      const reader = new FileReader();
      reader.onload = function(e) {
        preview.innerHTML =
          `<img src="${e.target.result}" class="img-thumbnail" style="max-height:120px;"><br><small class="text-success"><i class="fa fa-check-circle"></i> New image selected</small>`;
      };
      reader.readAsDataURL(this.files[0]);
    }
  });

  function editProduct(product) {
    // Set form values
    document.getElementById('edit_id').value = product.id;
    document.getElementById('edit_name').value = product.name;
    document.getElementById('edit_price').value = product.price;
    document.getElementById('edit_description').value = product.description || '';
    document.getElementById('edit_category').value = product.category;
    document.getElementById('edit_stock').value = product.stock;
    document.getElementById('edit_available').checked = product.is_available == 1;
    document.getElementById('edit_current_image').value = product.image;

    // Clear URL field
    document.getElementById('edit_image_url').value = '';

    // Show current image preview
    const preview = document.getElementById('current_image_preview');
    preview.innerHTML =
      `<img src="../${product.image}" class="img-thumbnail" style="max-height:120px;" onerror="this.src='https://via.placeholder.com/300x200?text=No+Image'">`;

    // Clear file input and preview
    document.getElementById('editImageUpload').value = '';
    document.getElementById('editImagePreview').innerHTML = '';

    // Show modal
    new bootstrap.Modal(document.getElementById('editProductModal')).show();
  }

  function deleteProduct(id, name) {
    Swal.fire({
      title: 'Delete Product?',
      text: `Are you sure you want to delete "${name}"?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc3545',
      confirmButtonText: 'Yes, delete it!',
      cancelButtonText: 'Cancel'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = `?delete=${id}`;
      }
    });
  }

  // Auto-dismiss alerts after 5 seconds
  setTimeout(function() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
      const closeBtn = alert.querySelector('.btn-close');
      if (closeBtn) {
        setTimeout(function() {
          closeBtn.click();
        }, 5000);
      }
    });
  }, 1000);
  </script>
</body>

</html>