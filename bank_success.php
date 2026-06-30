<?php
// Bank Success - /cofee/bank_success.php
require_once 'config/db.php';
require_once 'config/functions.php';

// Check if user is logged in
requireLogin($conn);

$order_id = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

if ($order_id == 0) {
  header('Location: index.php');
  exit;
}

// Get order details
$order = getOrderDetails($conn, $order_id, $_SESSION['user_id']);

if (!$order) {
  header('Location: index.php');
  exit;
}

// Clear cart via JavaScript
echo '<script>localStorage.removeItem("coffeeCart");</script>';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Payment Redirect - Coffee House</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <style>
    body {
      background: #f4f6f9;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      padding-bottom: 80px;
    }

    .desktop-nav {
      background: #2c3e50 !important;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      padding: 10px 0;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
    }

    .desktop-nav .navbar-brand {
      font-weight: 700;
      font-size: 1.5rem;
    }

    .success-card {
      background: white;
      border-radius: 20px;
      padding: 50px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
      max-width: 600px;
      width: 100%;
      text-align: center;
      margin-top: 70px;
    }

    .success-icon {
      font-size: 4rem;
      color: #28a745;
      margin-bottom: 20px;
    }

    .spinner-icon {
      font-size: 3rem;
      color: #0d6efd;
      margin-bottom: 20px;
      animation: spin 1.5s linear infinite;
    }

    @keyframes spin {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    .btn-continue {
      background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
      color: white;
      padding: 12px 30px;
      border: none;
      border-radius: 10px;
      font-weight: 600;
      transition: 0.3s;
      text-decoration: none;
      display: inline-block;
    }

    .btn-continue:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 20px rgba(40, 167, 69, 0.3);
      color: white;
    }

    .bank-info {
      background: #f8f9fa;
      padding: 15px 20px;
      border-radius: 10px;
      margin: 20px 0;
    }

    @media (max-width: 768px) {
      .desktop-nav {
        display: none !important;
      }

      .success-card {
        margin-top: 10px;
        padding: 30px 20px;
      }
    }
  </style>
</head>

<body>

  <!-- Desktop Navigation -->
  <nav class="navbar navbar-expand-lg navbar-dark desktop-nav">
    <div class="container">
      <a class="navbar-brand logo-text" href="index.php">
        <i class="fa fa-coffee me-2"></i>Coffee<span class="text-warning">House</span>
      </a>
      <div class="ms-auto">
        <span class="text-white me-3">
          <i class="fa fa-user me-1"></i><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
        </span>
        <a href="auth/logout.php" class="btn btn-danger btn-sm">
          <i class="fa fa-sign-out me-1"></i>Logout
        </a>
      </div>
    </div>
  </nav>

  <div class="container">
    <div class="success-card">
      <div class="spinner-icon">
        <i class="fa fa-spinner"></i>
      </div>
      <h3 class="mb-2">Redirecting to Bank...</h3>
      <p class="text-muted">You are being redirected to your bank to complete the payment.</p>

      <div class="bank-info">
        <p class="mb-0">
          <i class="fa fa-university me-2 text-primary"></i>
          <strong>Bank:</strong> <?= htmlspecialchars($_SESSION['bank_name'] ?? 'Your Bank') ?>
        </p>
        <p class="mb-0 mt-2">
          <i class="fa fa-money-bill me-2 text-success"></i>
          <strong>Amount:</strong> ₦<?= number_format($_SESSION['bank_amount'] ?? $order['total_amount'], 2) ?>
        </p>
      </div>

      <div class="mt-4">
        <p class="text-muted small">
          <i class="fa fa-clock me-1"></i>
          Please wait while we redirect you...
        </p>
        <div class="progress" style="height: 4px;">
          <div class="progress-bar progress-bar-striped progress-bar-animated"
            style="width: 100%; background: #0d6efd;"></div>
        </div>
      </div>

      <hr>

      <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="user/orders.php" class="btn btn-outline-primary">
          <i class="fa fa-list me-2"></i>View My Orders
        </a>
        <a href="index.php" class="btn btn-continue">
          <i class="fa fa-home me-2"></i>Continue Shopping
        </a>
      </div>

      <div class="mt-3">
        <small class="text-muted">
          <i class="fa fa-lock me-1"></i>
          Your payment is secure and encrypted
        </small>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Auto redirect after 3 seconds
    setTimeout(function () {
      // In a real implementation, this would redirect to the bank's payment URL
      // For now, we'll show a success message and redirect to order confirmation
      window.location.href = 'order_confirmation.php?order_id=<?= $order_id ?>';
    }, 3000);
  </script>
</body>

</html>