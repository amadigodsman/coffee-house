<?php
include './config/db.php';
include './config/functions.php';

// Start session to check if user is logged in
startSessionIfNeeded();
$currentUser = getCurrentUser();
$isLoggedIn = isLoggedIn();

// Check for messages
$logout_message = '';
if (isset($_GET['logged_out'])) {
  $logout_message = 'You have been logged out successfully.';
}

$login_message = '';
if (isset($_GET['logged_in'])) {
  $login_message = 'Welcome back! You are now logged in.';
}

// Get products from database
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$sql = "SELECT * FROM products WHERE is_available = 1";
if ($category_filter) {
  $sql .= " AND category = '" . $conn->real_escape_string($category_filter) . "'";
}
$sql .= " ORDER BY category, name";
$result = $conn->query($sql);

// Get categories for filter
$categories = $conn->query("SELECT DISTINCT category FROM products WHERE is_available = 1 ORDER BY category");

// Get cart count for mobile badge
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
  $pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = " . $_SESSION['user_id'] . " AND status = 'pending'")->fetch_assoc()['count'];
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Coffee House | Premium Brews & Fresh Pastries</title>

  <!-- SEO Meta Tags -->
  <meta name="description"
    content="Premium coffee blends sourced globally, roasted locally. Fresh pastries and exceptional service.">
  <meta name="keywords" content="coffee, espresso, latte, cappuccino, pastries, cafe, coffee shop">

  <!-- Stylesheets -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
  <link rel="stylesheet" href="./css/index.css">
  <link rel="stylesheet" href="loader/loader.css">

  <style>
    /* Additional inline styles for better control */
    .hero {
      background: linear-gradient(135deg, #1a1a2e 0%, #2c3e50 100%);
      padding: 100px 0;
      position: relative;
      overflow: hidden;
      min-height: 600px;
    }

    /* Hero Slideshow Background */
    .hero-slideshow {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      overflow: hidden;
    }

    .hero-slideshow .slide {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-size: cover;
      background-position: center;
      opacity: 0;
      transition: opacity 1.5s ease-in-out;
    }

    .hero-slideshow .slide.active {
      opacity: 1;
    }

    .hero-slideshow .slide::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(26, 26, 46, 0.7);
      background: linear-gradient(135deg, rgba(26, 26, 46, 0.85) 0%, rgba(44, 62, 80, 0.7) 100%);
    }

    .hero-content {
      position: relative;
      z-index: 2;
    }

    .hero h1 {
      font-family: 'Playfair Display', serif;
      font-size: 3.5rem;
      text-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
    }

    .hero h1 .text-warning {
      background: linear-gradient(135deg, #f3961c, #e67e22);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .hero .lead {
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    }

    /* Slideshow Indicators */
    .slide-indicators {
      position: absolute;
      bottom: 30px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 2;
      display: flex;
      gap: 10px;
    }

    .slide-indicators .dot {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.3);
      cursor: pointer;
      transition: all 0.3s ease;
      border: 2px solid transparent;
    }

    .slide-indicators .dot.active {
      background: #f3961c;
      border-color: #fff;
      transform: scale(1.2);
    }

    .slide-indicators .dot:hover {
      background: rgba(255, 255, 255, 0.6);
    }

    .feature-card {
      background: white;
      padding: 30px;
      border-radius: 15px;
      text-align: center;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
      transition: all 0.3s ease;
      height: 100%;
    }

    .feature-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
    }

    .feature-icon {
      width: 70px;
      height: 70px;
      background: linear-gradient(135deg, #f3961c, #e67e22);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      font-size: 1.8rem;
      color: white;
    }

    .menu-card {
      transition: all 0.3s ease;
      overflow: hidden;
    }

    .menu-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
    }

    .product-image {
      object-fit: cover;
      transition: transform 0.5s ease;
    }

    .menu-card:hover .product-image {
      transform: scale(1.05);
    }

    .quantity-control {
      display: flex;
      align-items: center;
      gap: 10px;
      justify-content: center;
    }

    .quantity-btn {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      border: 2px solid #dee2e6;
      background: white;
      font-weight: 700;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .quantity-btn:hover {
      background: #f3961c;
      color: white;
      border-color: #f3961c;
    }

    .quantity-display {
      font-weight: 700;
      font-size: 1.1rem;
      min-width: 30px;
      text-align: center;
    }

    .cart-sidebar {
      position: fixed;
      top: 0;
      right: -450px;
      width: 420px;
      height: 100%;
      background: white;
      z-index: 1060;
      transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      padding: 25px;
      display: flex;
      flex-direction: column;
      box-shadow: -5px 0 30px rgba(0, 0, 0, 0.1);
    }

    .cart-sidebar.active {
      right: 0;
    }

    .cart-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      z-index: 1059;
      display: none;
    }

    .cart-overlay.active {
      display: block;
    }

    .toast-notification {
      position: fixed;
      bottom: 90px;
      right: 20px;
      z-index: 1070;
      max-width: 350px;
    }

    .scroll-top {
      position: fixed;
      bottom: 30px;
      right: 30px;
      width: 45px;
      height: 45px;
      border-radius: 50%;
      background: #f3961c;
      color: white;
      border: none;
      font-size: 1.2rem;
      opacity: 0;
      transition: all 0.3s;
      z-index: 999;
      box-shadow: 0 4px 15px rgba(243, 150, 28, 0.3);
    }

    .scroll-top.active {
      opacity: 1;
    }

    .scroll-top:hover {
      transform: translateY(-3px);
      background: #e67e22;
    }

    .footer {
      background: #1a1a2e;
      color: white;
    }

    .footer .social-links a {
      display: inline-block;
      width: 40px;
      height: 40px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      text-align: center;
      line-height: 40px;
      color: white;
      transition: all 0.3s;
      margin-right: 8px;
    }

    .footer .social-links a:hover {
      background: #f3961c;
      transform: translateY(-3px);
    }

    .footer ul li a {
      color: rgba(255, 255, 255, 0.7);
      text-decoration: none;
      transition: all 0.3s;
    }

    .footer ul li a:hover {
      color: #f3961c;
      padding-left: 5px;
    }

    @media (max-width: 768px) {
      .hero h1 {
        font-size: 2.2rem;
      }

      .hero {
        padding: 60px 0;
        min-height: 450px;
      }

      .cart-sidebar {
        width: 100%;
        right: -100%;
      }

      .feature-card {
        padding: 20px;
      }

      .toast-notification {
        bottom: 80px;
        right: 10px;
        left: 10px;
        max-width: 100%;
      }

      .slide-indicators .dot {
        width: 10px;
        height: 10px;
      }
    }

    @media (max-width: 576px) {
      .hero h1 {
        font-size: 1.8rem;
      }

      .hero .btn {
        font-size: 0.9rem;
        padding: 10px 20px;
      }

      .quantity-control {
        gap: 5px;
      }

      .quantity-btn {
        width: 25px;
        height: 25px;
        font-size: 0.8rem;
      }

      .hero {
        min-height: 350px;
        padding: 40px 0;
      }

      .slide-indicators {
        bottom: 15px;
      }

      .slide-indicators .dot {
        width: 8px;
        height: 8px;
      }
    }
  </style>

</head>

<body>
  <?php include './loader/loader-template.php'; ?>

  <!-- Desktop Navigation -->
  <nav class="navbar navbar-expand-lg navbar-dark sticky-top desktop-nav" id="navbar">
    <div class="container">
      <a class="navbar-brand logo-text" href="index.php">
        <i class="fa fa-coffee me-2"></i>Coffee<span class="text-warning">House</span>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav mx-auto">
          <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="#menu">Menu</a></li>
          <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
          <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
          <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
        </ul>

        <ul class="navbar-nav ms-auto align-items-center">
          <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle text-warning fw-bold" href="#" data-bs-toggle="dropdown">
                <i class="fa fa-user-circle me-1"></i>
                <?= htmlspecialchars($_SESSION['username']); ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <?php if ($_SESSION['role'] == 'admin'): ?>
                  <li><a class="dropdown-item" href="./admin/admin_dashboard.php">
                      <i class="fa fa-lock me-2 text-danger"></i>Admin Panel
                    </a></li>
                  <li>
                    <hr class="dropdown-divider">
                  </li>
                <?php endif; ?>
                <li><a class="dropdown-item" href="./user/profile.php">
                    <i class="fa fa-user me-2"></i>My Profile
                  </a></li>
                <li><a class="dropdown-item" href="./user/orders.php">
                    <i class="fa fa-shopping-bag me-2"></i>My Orders
                  </a></li>
                <li>
                  <hr class="dropdown-divider">
                </li>
                <li><a class="dropdown-item text-danger" href="./auth/logout.php">
                    <i class="fa fa-sign-out me-2"></i>Logout
                  </a></li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link" href="auth/login.php">
                <i class="fa fa-sign-in me-1"></i>Login
              </a>
            </li>
            <li class="nav-item">
              <a class="btn btn-warning btn-sm ms-2 px-4" href="auth/register.php">
                Sign Up
              </a>
            </li>
          <?php endif; ?>

          <li class="nav-item ms-3">
            <button id="theme-toggle" class="btn btn-outline-light btn-sm rounded-circle"
              style="width: 38px; height: 38px;">
              <i class="fa fa-moon"></i>
            </button>
          </li>

          <li class="nav-item ms-2">
            <button id="cart-btn-desktop" class="btn btn-warning position-relative">
              <i class="fa fa-shopping-cart"></i>
              <span id="cart-count-desktop"
                class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill">0</span>
            </button>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Mobile Top Navigation -->
  <div class="mobile-top-nav">
    <div class="mobile-top-nav-content">
      <a href="index.php" class="mobile-brand">
        <i class="fa fa-coffee"></i>Coffee House
      </a>
      <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fa fa-bars"></i>
      </button>
    </div>
  </div>

  <!-- Sidebar Overlay -->
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- Mobile Sidebar Menu -->
  <div class="mobile-sidebar" id="mobileSidebar">
    <div class="mobile-sidebar-header">
      <h4 class="mb-0"><i class="fa fa-coffee me-2"></i>Coffee House</h4>
      <p class="text-white-50 mb-0 mt-2 small">Premium Brews & Pastries</p>
      <button class="mobile-sidebar-close" id="mobileSidebarClose">
        <i class="fa fa-times"></i>
      </button>
    </div>

    <div class="mobile-sidebar-menu">
      <a href="#home"><i class="fa fa-home"></i>Home</a>
      <a href="#menu"><i class="fa fa-mug-saucer"></i>Menu</a>
      <a href="#features"><i class="fa fa-star"></i>Features</a>
      <a href="#about"><i class="fa fa-info-circle"></i>About</a>
      <a href="#contact"><i class="fa fa-phone"></i>Contact</a>

      <?php if (isset($_SESSION['user_id'])): ?>
        <div class="border-top my-2"></div>
        <a href="user/profile.php"><i class="fa fa-user"></i>My Profile</a>
        <a href="user/orders.php"><i class="fa fa-shopping-bag"></i>My Orders</a>
        <?php if ($_SESSION['role'] == 'admin'): ?>
          <a href="admin/admin_dashboard.php"><i class="fa fa-lock text-danger"></i>Admin Panel</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <div class="mobile-sidebar-footer">
      <?php if (isset($_SESSION['user_id'])): ?>
        <div class="d-grid gap-2">
          <button id="theme-toggle-mobile" class="btn btn-outline-secondary">
            <i class="fa fa-moon me-2"></i>Toggle Theme
          </button>
          <a href="auth/logout.php" class="btn btn-danger">
            <i class="fa fa-sign-out me-2"></i>Logout
          </a>
        </div>
      <?php else: ?>
        <div class="d-grid gap-2">
          <a href="auth/login.php" class="btn btn-outline-primary">
            <i class="fa fa-sign-in me-2"></i>Login
          </a>
          <a href="auth/register.php" class="btn btn-warning">
            <i class="fa fa-user-plus me-2"></i>Sign Up
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Mobile Bottom Navigation -->
  <div class="mobile-bottom-nav">
    <div class="mobile-bottom-nav-container">
      <a href="#home" class="mobile-nav-item active">
        <i class="fa fa-home"></i>
        <span>Home</span>
      </a>
      <a href="#menu" class="mobile-nav-item">
        <i class="fa fa-mug-saucer"></i>
        <span>Menu</span>
      </a>
      <button class="mobile-nav-item" id="cart-btn-mobile" style="background: none; border: none;">
        <i class="fa fa-shopping-cart"></i>
        <span>Cart</span>
        <span class="mobile-nav-badge" id="cart-count-mobile">0</span>
      </button>
      <a href="#contact" class="mobile-nav-item">
        <i class="fa fa-phone"></i>
        <span>Contact</span>
      </a>
      <button class="mobile-nav-item" id="mobileMoreBtn" style="background: none; border: none;">
        <i class="fa fa-ellipsis-h"></i>
        <span>More</span>
      </button>
    </div>
  </div>

  <!-- Hero Section with Slideshow -->
  <section class="hero" id="home">
    <!-- Slideshow Images -->
    <div class="hero-slideshow">
      <div class="slide active"
        style="background-image: url('https://images.unsplash.com/photo-1447933601403-0c6688de566e?w=1920&h=1080&fit=crop&crop=center');">
      </div>
      <div class="slide"
        style="background-image: url('https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=1920&h=1080&fit=crop&crop=center');">
      </div>
      <div class="slide"
        style="background-image: url('https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=1920&h=1080&fit=crop&crop=center');">
      </div>
      <div class="slide"
        style="background-image: url('https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=1920&h=1080&fit=crop&crop=center');">
      </div>
      <div class="slide"
        style="background-image: url('https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?w=1920&h=1080&fit=crop&crop=center');">
      </div>
    </div>

    <!-- Slideshow Indicators -->
    <div class="slide-indicators">
      <span class="dot active" data-slide="0"></span>
      <span class="dot" data-slide="1"></span>
      <span class="dot" data-slide="2"></span>
      <span class="dot" data-slide="3"></span>
      <span class="dot" data-slide="4"></span>
    </div>

    <div class="container">
      <div class="hero-content text-center">
        <h1 class="display-2 fw-bold mb-4 animate__animated animate__fadeInUp">
          Wake Up to <span class="text-warning">Better Coffee</span>
        </h1>
        <p class="lead mb-5 animate__animated animate__fadeInUp animate__delay-1s">
          Premium blends sourced globally, roasted locally.
          Experience the perfect cup every morning.
        </p>
        <div
          class="d-flex gap-3 justify-content-center flex-wrap animate__animated animate__fadeInUp animate__delay-2s">
          <a href="#menu" class="btn btn-warning btn-lg px-5 fw-bold">
            <i class="fa fa-coffee me-2"></i>Order Now
          </a>
          <a href="#features" class="btn btn-outline-light btn-lg px-5">
            <i class="fa fa-info-circle me-2"></i>Learn More
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- ============================================ -->
  <!-- ALERT MESSAGES - Login/Logout Notifications -->
  <!-- ============================================ -->
  <?php if ($logout_message || $login_message): ?>
    <div class="container mt-4">
      <?php if ($logout_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fa fa-check-circle me-2"></i><?= $logout_message ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <?php if ($login_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fa fa-check-circle me-2"></i><?= $login_message ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <!-- ============================================ -->
  <!-- END ALERT MESSAGES -->
  <!-- ============================================ -->

  <!-- Features Section -->
  <section class="py-5 bg-body-tertiary" id="features">
    <div class="container py-5">
      <div class="text-center mb-5" data-aos="fade-up">
        <h2 class="display-5 fw-bold mb-3">Why Choose Us</h2>
        <p class="lead text-muted">We're passionate about delivering the best coffee experience</p>
      </div>

      <div class="row g-4">
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fa fa-coffee"></i>
            </div>
            <h4>Premium Quality</h4>
            <p class="text-muted">
              100% Arabica beans sourced from the best farms in Ethiopia, Colombia, and Brazil.
            </p>
          </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fa fa-truck"></i>
            </div>
            <h4>Fast Delivery</h4>
            <p class="text-muted">
              Free delivery on orders above ₦5,000. Hot and fresh at your doorstep within 45 minutes.
            </p>
          </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fa fa-fire"></i>
            </div>
            <h4>Freshly Roasted</h4>
            <p class="text-muted">
              We roast our beans daily in small batches to ensure maximum flavor and freshness.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Menu Section -->
  <section class="py-5" id="menu">
    <div class="container py-5">
      <div class="text-center mb-5" data-aos="fade-up">
        <h2 class="display-5 fw-bold mb-3">Our Menu</h2>
        <p class="lead text-muted">Freshly brewed just for you</p>
      </div>

      <!-- Category Filter -->
      <div class="category-filter text-center mb-5" data-aos="fade-up">
        <a href="index.php" class="btn <?= !$category_filter ? 'btn-warning' : 'btn-outline-warning' ?>">
          All Items
        </a>
        <?php while ($cat = $categories->fetch_assoc()): ?>
          <a href="?category=<?= urlencode($cat['category']) ?>"
            class="btn <?= $category_filter == $cat['category'] ? 'btn-warning' : 'btn-outline-warning' ?>">
            <?= htmlspecialchars($cat['category']) ?>
          </a>
        <?php endwhile; ?>
      </div>

      <div class="row g-4">
        <?php if ($result && $result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?= ($row['id'] % 3) * 100 ?>">
              <div class="card menu-card h-100 border-0 shadow-sm">
                <div class="position-relative overflow-hidden" style="height: 250px;">
                  <img src="<?= htmlspecialchars($row['image']); ?>" class="product-image w-100 h-100"
                    alt="<?= htmlspecialchars($row['name']); ?>"
                    onerror="this.src='https://images.unsplash.com/photo-1509042239860-f550ce710b93'">
                  <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-3">
                    <?= htmlspecialchars($row['category']); ?>
                  </span>
                </div>
                <div class="card-body">
                  <h5 class="card-title fw-bold mb-2"><?= htmlspecialchars($row['name']); ?></h5>
                  <p class="card-text text-muted small mb-3"><?= htmlspecialchars($row['description']); ?></p>
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-success fw-bold mb-0">₦<?= number_format($row['price'], 2); ?></h5>
                    <span class="text-muted small">
                      <i class="fa fa-box me-1"></i><?= $row['stock'] ?> in stock
                    </span>
                  </div>

                  <div class="quantity-control">
                    <button class="quantity-btn" onclick="updateItemQuantity('<?= $row['id']; ?>', -1)">-</button>
                    <span id="quantity-<?= $row['id']; ?>" class="quantity-display">1</span>
                    <button class="quantity-btn" onclick="updateItemQuantity('<?= $row['id']; ?>', 1)">+</button>
                  </div>

                  <button class="btn btn-dark w-100 mt-3 add-to-cart" data-id="<?= $row['id']; ?>"
                    data-name="<?= htmlspecialchars($row['name']); ?>" data-price="<?= $row['price']; ?>"
                    data-image="<?= htmlspecialchars($row['image']); ?>">
                    <i class="fa fa-cart-plus me-2"></i>Add to Cart
                  </button>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="col-12 text-center py-5">
            <i class="fa fa-coffee fa-4x text-muted mb-3 opacity-50"></i>
            <h4>No products available</h4>
            <p class="text-muted">We're brewing something special. Check back soon!</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- About Section -->
  <section class="py-5 bg-body-tertiary" id="about">
    <div class="container py-5">
      <div class="row align-items-center">
        <div class="col-lg-6 mb-4 mb-lg-0" data-aos="fade-right">
          <img src="https://images.unsplash.com/photo-1442512595331-e89e73853f31" alt="About Coffee House"
            class="img-fluid rounded-4 shadow-lg">
        </div>
        <div class="col-lg-6" data-aos="fade-left">
          <h2 class="display-5 fw-bold mb-4">Our Story</h2>
          <p class="lead mb-4">
            Founded in 2020, Coffee House has been serving the finest coffee in town.
          </p>
          <p class="text-muted mb-4">
            We believe that great coffee brings people together. Our beans are ethically sourced
            from sustainable farms, and our baristas are trained to perfection. Every cup we serve
            is crafted with passion and precision.
          </p>
          <div class="row g-4">
            <div class="col-sm-6">
              <div class="d-flex align-items-center">
                <i class="fa fa-check-circle text-warning fa-2x me-3"></i>
                <div>
                  <h5 class="mb-1">10,000+</h5>
                  <p class="text-muted mb-0">Happy Customers</p>
                </div>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="d-flex align-items-center">
                <i class="fa fa-check-circle text-warning fa-2x me-3"></i>
                <div>
                  <h5 class="mb-1">50+</h5>
                  <p class="text-muted mb-0">Coffee Varieties</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Section -->
  <section class="py-5" id="contact">
    <div class="container py-5">
      <div class="text-center mb-5" data-aos="fade-up">
        <h2 class="display-5 fw-bold mb-3">Get In Touch</h2>
        <p class="lead text-muted">We'd love to hear from you</p>
      </div>

      <div class="row">
        <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="100">
          <div class="text-center p-4 bg-body-tertiary rounded-4 shadow-sm">
            <i class="fa fa-map-marker-alt fa-3x text-warning mb-3"></i>
            <h5>Visit Us</h5>
            <p class="text-muted">123 Coffee Street<br>Imo, Nigeria</p>
          </div>
        </div>
        <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="200">
          <div class="text-center p-4 bg-body-tertiary rounded-4 shadow-sm">
            <i class="fa fa-phone fa-3x text-warning mb-3"></i>
            <h5>Call Us</h5>
            <p class="text-muted">+234 915 702 9082<br>Mon-Fri, 8am-10pm</p>
          </div>
        </div>
        <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="300">
          <div class="text-center p-4 bg-body-tertiary rounded-4 shadow-sm">
            <i class="fa fa-envelope fa-3x text-warning mb-3"></i>
            <h5>Email Us</h5>
            <p class="text-muted">info@coffeehouse.com<br>support@coffeehouse.com</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Cart Overlay -->
  <div class="cart-overlay" id="cart-overlay"></div>

  <!-- Cart Sidebar -->
  <div id="cart-sidebar" class="cart-sidebar">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
      <h4 class="mb-0">
        <i class="fa fa-shopping-cart me-2 text-warning"></i>
        Your Cart
      </h4>
      <button id="close-cart" class="btn-close"></button>
    </div>

    <div id="cart-items-container" class="flex-grow-1" style="overflow-y: auto;">
      <ul id="cart-items" class="list-unstyled mb-0"></ul>
    </div>

    <div class="border-top pt-3 mt-3">
      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Subtotal:</span>
        <span>₦<span id="cart-subtotal">0.00</span></span>
      </div>
      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Delivery Fee:</span>
        <span>₦<span id="delivery-fee">500.00</span></span>
      </div>
      <div class="d-flex justify-content-between fw-bold fs-5 mt-2 pt-2 border-top">
        <span>Total:</span>
        <span class="text-success">₦<span id="cart-total">0.00</span></span>
      </div>
      <small class="text-muted d-block mb-3">
        <i class="fa fa-truck me-1"></i>Free delivery on orders above ₦5,000
      </small>

      <?php if (isset($_SESSION['user_id'])): ?>
        <button id="checkout-btn" class="btn btn-warning w-100 fw-bold py-2 mb-2">
          <i class="fa fa-credit-card me-2"></i>Proceed to Checkout
        </button>
      <?php else: ?>
        <a href="auth/login.php?redirect=checkout" class="btn btn-warning w-100 fw-bold py-2 mb-2">
          <i class="fa fa-sign-in me-2"></i>Login to Checkout
        </a>
      <?php endif; ?>

      <button id="clear-cart" class="btn btn-outline-secondary w-100">
        <i class="fa fa-trash me-2"></i>Clear Cart
      </button>
    </div>
  </div>

  <!-- Toast Notification -->
  <div class="toast-notification">
    <div id="cart-toast" class="toast align-items-center text-bg-success border-0" role="alert">
      <div class="d-flex">
        <div class="toast-body" id="toast-message">
          <i class="fa fa-check-circle me-2"></i>Item added to cart!
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>
  </div>

  <!-- Scroll to Top Button -->
  <button class="scroll-top" id="scrollTop">
    <i class="fa fa-arrow-up"></i>
  </button>

  <!-- Footer -->
  <footer class="footer py-5">
    <div class="container">
      <div class="row g-4">
        <div class="col-lg-4">
          <h4 class="text-white mb-4">☕ Coffee House</h4>
          <p class="text-white-50">Premium coffee blends for the discerning palate. Experience the perfect cup
            every time.</p>
          <div class="social-links mt-4">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-whatsapp"></i></a>
          </div>
        </div>
        <div class="col-lg-2 col-md-3">
          <h5 class="text-white mb-4">Quick Links</h5>
          <ul class="list-unstyled">
            <li class="mb-2"><a href="#home">Home</a></li>
            <li class="mb-2"><a href="#menu">Menu</a></li>
            <li class="mb-2"><a href="#features">Features</a></li>
            <li class="mb-2"><a href="#about">About Us</a></li>
            <li class="mb-2"><a href="#contact">Contact</a></li>
          </ul>
        </div>
        <div class="col-lg-3 col-md-4">
          <h5 class="text-white mb-4">Opening Hours</h5>
          <ul class="list-unstyled text-white-50">
            <li class="mb-2">Monday - Friday: 7am - 10pm</li>
            <li class="mb-2">Saturday: 8am - 11pm</li>
            <li class="mb-2">Sunday: 8am - 9pm</li>
          </ul>
        </div>
        <div class="col-lg-3 col-md-5">
          <h5 class="text-white mb-4">Newsletter</h5>
          <p class="text-white-50">Subscribe for exclusive offers and updates.</p>
          <form class="mt-3">
            <div class="input-group">
              <input type="email" class="form-control" placeholder="Your email">
              <button class="btn btn-warning" type="submit">
                <i class="fa fa-paper-plane"></i>
              </button>
            </div>
          </form>
        </div>
      </div>
      <hr class="my-4 bg-secondary opacity-25">
      <div class="row align-items-center">
        <div class="col-md-6 text-center text-md-start">
          <p class="text-white-50 mb-0">
            © 2026 Coffee House. All rights reserved.
          </p>
        </div>
        <div class="col-md-6 text-center text-md-end">
          <p class="text-white-50 mb-0">
            Made with <i class="fa fa-heart text-danger"></i> by Coffee House Team
          </p>
        </div>
      </div>
    </div>
  </footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>

  <script>
    // Initialize AOS
    AOS.init({
      duration: 800,
      once: true
    });

    // ============================================
    // HERO SLIDESHOW
    // ============================================
    (function () {
      const slides = document.querySelectorAll('.hero-slideshow .slide');
      const dots = document.querySelectorAll('.slide-indicators .dot');
      let currentSlide = 0;
      let slideInterval;

      function goToSlide(index) {
        // Remove active from all slides and dots
        slides.forEach(s => s.classList.remove('active'));
        dots.forEach(d => d.classList.remove('active'));

        // Add active to current
        slides[index].classList.add('active');
        dots[index].classList.add('active');
        currentSlide = index;
      }

      function nextSlide() {
        const next = (currentSlide + 1) % slides.length;
        goToSlide(next);
      }

      function startSlideshow() {
        stopSlideshow();
        slideInterval = setInterval(nextSlide, 5000);
      }

      function stopSlideshow() {
        if (slideInterval) {
          clearInterval(slideInterval);
          slideInterval = null;
        }
      }

      // Dot click handlers
      dots.forEach((dot, index) => {
        dot.addEventListener('click', function () {
          stopSlideshow();
          goToSlide(index);
          startSlideshow();
        });
      });

      // Pause on hover
      const heroSection = document.querySelector('.hero');
      heroSection.addEventListener('mouseenter', stopSlideshow);
      heroSection.addEventListener('mouseleave', startSlideshow);

      // Start slideshow
      startSlideshow();
    })();

    // Mobile Sidebar Functionality
    const mobileSidebar = document.getElementById('mobileSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMoreBtn = document.getElementById('mobileMoreBtn');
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
    mobileMoreBtn?.addEventListener('click', openSidebar);
    mobileSidebarClose?.addEventListener('click', closeSidebarFunc);
    sidebarOverlay?.addEventListener('click', closeSidebarFunc);

    // Close sidebar when clicking menu links
    document.querySelectorAll('.mobile-sidebar-menu a').forEach(link => {
      link.addEventListener('click', () => {
        setTimeout(closeSidebarFunc, 150);
      });
    });

    // Close on escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && mobileSidebar.classList.contains('active')) {
        closeSidebarFunc();
      }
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

    // Scroll to Top Button
    const scrollTop = document.getElementById('scrollTop');
    window.addEventListener('scroll', () => {
      if (window.scrollY > 300) {
        scrollTop.classList.add('active');
      } else {
        scrollTop.classList.remove('active');
      }
    });

    scrollTop.addEventListener('click', () => {
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });

    // Cart Management
    let cart = JSON.parse(localStorage.getItem('coffeeCart')) || [];
    const cartSidebar = document.getElementById("cart-sidebar");
    const cartOverlay = document.getElementById("cart-overlay");
    const cartItems = document.getElementById("cart-items");
    const cartSubtotal = document.getElementById("cart-subtotal");
    const cartTotal = document.getElementById("cart-total");
    const cartCountDesktop = document.getElementById("cart-count-desktop");
    const cartCountMobile = document.getElementById("cart-count-mobile");
    const deliveryFeeSpan = document.getElementById("delivery-fee");
    const toast = new bootstrap.Toast(document.getElementById('cart-toast'));
    const toastMessage = document.getElementById('toast-message');

    let itemQuantities = {};

    function updateItemQuantity(productId, change) {
      const quantitySpan = document.getElementById(`quantity-${productId}`);
      let currentQty = parseInt(quantitySpan.textContent);
      currentQty = Math.max(1, currentQty + change);
      quantitySpan.textContent = currentQty;
      itemQuantities[productId] = currentQty;
    }

    document.querySelectorAll(".add-to-cart").forEach(btn => {
      btn.addEventListener('click', function (e) {
        const productId = this.dataset.id;
        const name = this.dataset.name;
        const price = parseFloat(this.dataset.price);
        const image = this.dataset.image;
        const quantity = itemQuantities[productId] || 1;

        const existingItem = cart.find(item => item.id === productId);
        if (existingItem) {
          existingItem.quantity += quantity;
          toastMessage.innerHTML = `<i class="fa fa-check-circle me-2"></i>Updated ${name} quantity!`;
        } else {
          cart.push({
            id: productId,
            name: name,
            price: price,
            image: image,
            quantity: quantity
          });
          toastMessage.innerHTML = `<i class="fa fa-check-circle me-2"></i>${name} added to cart!`;
        }

        saveCart();
        updateCartDisplay();
        toast.show();

        itemQuantities[productId] = 1;
        document.getElementById(`quantity-${productId}`).textContent = 1;

        // Add animation to cart buttons
        ['cart-btn-desktop', 'cart-btn-mobile'].forEach(id => {
          const btn = document.getElementById(id);
          if (btn) {
            btn.classList.add('animate__animated', 'animate__rubberBand');
            setTimeout(() => btn.classList.remove('animate__animated', 'animate__rubberBand'), 1000);
          }
        });
      });
    });

    function saveCart() {
      localStorage.setItem('coffeeCart', JSON.stringify(cart));
    }

    function updateCartDisplay() {
      cartItems.innerHTML = "";
      let subtotal = 0;
      let totalItems = 0;

      if (cart.length === 0) {
        cartItems.innerHTML = `
                    <li class="text-center text-muted py-5">
                        <i class="fa fa-shopping-cart fa-4x mb-3 opacity-50"></i>
                        <p class="mb-0">Your cart is empty</p>
                        <small>Add some delicious items!</small>
                    </li>
                `;
      } else {
        cart.forEach((item, i) => {
          const itemTotal = item.price * item.quantity;
          subtotal += itemTotal;
          totalItems += item.quantity;

          const li = document.createElement("li");
          li.className = "mb-3 pb-3 border-bottom";
          li.innerHTML = `
                        <div class="d-flex gap-3">
                            <img src="${item.image}" alt="${item.name}" 
                                 style="width: 70px; height: 70px; object-fit: cover; border-radius: 10px;"
                                 onerror="this.src='https://images.unsplash.com/photo-1509042239860-f550ce710b93'">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1 fw-bold">${item.name}</h6>
                                        <small class="text-muted">₦${item.price.toLocaleString()}</small>
                                    </div>
                                    <button onclick="removeFromCart(${i})" class="btn btn-sm text-danger">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <button class="btn btn-sm btn-outline-secondary" onclick="updateCartQuantity(${i}, -1)">-</button>
                                        <span class="fw-bold">${item.quantity}</span>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="updateCartQuantity(${i}, 1)">+</button>
                                    </div>
                                    <span class="fw-bold text-success">₦${itemTotal.toLocaleString()}</span>
                                </div>
                            </div>
                        </div>
                    `;
          cartItems.appendChild(li);
        });
      }

      const deliveryFee = subtotal > 5000 || subtotal === 0 ? 0 : 500;
      const total = subtotal + deliveryFee;

      cartSubtotal.textContent = subtotal.toLocaleString(undefined, {
        minimumFractionDigits: 2
      });
      deliveryFeeSpan.textContent = deliveryFee.toLocaleString(undefined, {
        minimumFractionDigits: 2
      });
      cartTotal.textContent = total.toLocaleString(undefined, {
        minimumFractionDigits: 2
      });

      if (cartCountDesktop) cartCountDesktop.textContent = totalItems;
      if (cartCountMobile) cartCountMobile.textContent = totalItems;
    }

    window.updateCartQuantity = function (index, change) {
      const newQuantity = cart[index].quantity + change;
      if (newQuantity > 0) {
        cart[index].quantity = newQuantity;
      } else {
        cart.splice(index, 1);
      }
      saveCart();
      updateCartDisplay();
    };

    window.removeFromCart = function (index) {
      cart.splice(index, 1);
      saveCart();
      updateCartDisplay();

      toastMessage.innerHTML = `<i class="fa fa-trash me-2"></i>Item removed from cart`;
      toast.show();
    };

    // Cart UI Controls
    function openCart() {
      cartSidebar.classList.add("active");
      cartOverlay.classList.add("active");
      document.body.style.overflow = 'hidden';
    }

    function closeCart() {
      cartSidebar.classList.remove("active");
      cartOverlay.classList.remove("active");
      document.body.style.overflow = '';
    }

    document.getElementById("cart-btn-desktop")?.addEventListener('click', openCart);
    document.getElementById("cart-btn-mobile")?.addEventListener('click', openCart);
    document.getElementById("close-cart")?.addEventListener('click', closeCart);
    cartOverlay?.addEventListener('click', closeCart);

    document.getElementById("clear-cart")?.addEventListener('click', () => {
      if (cart.length === 0) return;

      if (confirm('Are you sure you want to clear your cart?')) {
        cart = [];
        saveCart();
        updateCartDisplay();
        closeCart();
        toastMessage.innerHTML = `<i class="fa fa-check-circle me-2"></i>Cart cleared`;
        toast.show();
      }
    });

    // Checkout - Updated to use the new checkout system
    document.getElementById("checkout-btn")?.addEventListener("click", () => {
      if (cart.length === 0) {
        toastMessage.innerHTML = `<i class="fa fa-exclamation-circle me-2"></i>Your cart is empty!`;
        toast.show();
        return;
      }

      // Save cart to session before redirecting
      const cartData = JSON.stringify(cart);

      // Use POST form to send cart data to checkout
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = 'checkout.php';

      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'cart_data';
      input.value = cartData;

      form.appendChild(input);
      document.body.appendChild(form);
      form.submit();
    });

    // Smooth scrolling
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          const offset = 80;
          const targetPosition = target.offsetTop - offset;
          window.scrollTo({
            top: targetPosition,
            behavior: 'smooth'
          });
        }
      });
    });

    // Update active state on mobile bottom nav
    const sections = ['home', 'menu', 'features', 'about', 'contact'];
    window.addEventListener('scroll', () => {
      const scrollPos = window.scrollY + 100;

      sections.forEach(section => {
        const element = document.getElementById(section);
        if (element) {
          const offset = element.offsetTop;
          const height = element.offsetHeight;

          if (scrollPos >= offset && scrollPos < offset + height) {
            document.querySelectorAll('.mobile-nav-item').forEach(item => {
              item.classList.remove('active');
            });
            const activeLink = document.querySelector(`.mobile-nav-item[href="#${section}"]`);
            if (activeLink) activeLink.classList.add('active');
          }
        }
      });
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function () {
      const alerts = document.querySelectorAll('.alert-dismissible');
      alerts.forEach(function (alert) {
        const closeBtn = alert.querySelector('.btn-close');
        if (closeBtn) {
          closeBtn.click();
        }
      });
    }, 5000);

    // Initialize cart display
    updateCartDisplay();
  </script>

  <!-- Loader JS -->
  <script src="loader/loader.js"></script>

</body>

</html>