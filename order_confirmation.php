<?php
// Order Confirmation - /cofee/order_confirmation.php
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

// Get user details for fallback address
$user = getUserById($conn, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Order Confirmation - Coffee House</title>

  <!-- Stylesheets -->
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

    .confirmation-card {
      background: white;
      border-radius: 20px;
      padding: 50px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
      max-width: 650px;
      width: 100%;
      text-align: center;
      margin-top: 70px;
    }

    .success-icon {
      font-size: 4rem;
      color: #28a745;
      margin-bottom: 20px;
    }

    .order-number {
      background: #f8f9fa;
      padding: 10px 25px;
      border-radius: 10px;
      display: inline-block;
      font-weight: 700;
      font-size: 1.2rem;
      font-family: monospace;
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

    .btn-outline-primary:hover {
      color: white;
    }

    .status-badge {
      padding: 4px 15px;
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
      font-size: 0.9rem;
    }

    .info-value {
      font-weight: 500;
      text-align: right;
    }

    @media (max-width: 768px) {
      body {
        padding: 10px;
        padding-bottom: 80px;
      }

      .confirmation-card {
        padding: 25px 20px;
        margin-top: 60px;
      }

      .success-icon {
        font-size: 3rem;
      }

      .info-row {
        flex-direction: column;
        align-items: flex-start;
        padding: 10px 0;
      }

      .info-value {
        text-align: left;
        margin-top: 2px;
      }

      .d-flex.gap-3 {
        flex-direction: column;
        gap: 10px !important;
      }

      .d-flex.gap-3 .btn {
        width: 100%;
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
    <div class="confirmation-card">
      <div class="success-icon">
        <i class="fa fa-check-circle"></i>
      </div>
      <h2 class="mb-2">Order Placed Successfully! 🎉</h2>
      <p class="text-muted">Thank you for your order. We'll start preparing it right away.</p>

      <div class="mt-4">
        <span class="order-number">
          <i class="fa fa-hashtag me-2"></i><?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
        </span>
        <br>
        <small class="text-muted">Order Reference: <?= htmlspecialchars($order['order_number'] ?? 'N/A') ?></small>
      </div>

      <hr>

      <div class="text-start">
        <div class="info-row">
          <span class="info-label"><i class="fa fa-calendar me-2"></i>Order Date</span>
          <span class="info-value"><?= date('F d, Y h:i A', strtotime($order['created_at'])) ?></span>
        </div>
        <div class="info-row">
          <span class="info-label"><i class="fa fa-money-bill me-2"></i>Total Amount</span>
          <span class="info-value fw-bold text-success">₦<?= number_format($order['total_amount'], 2) ?></span>
        </div>
        <div class="info-row">
          <span class="info-label"><i class="fa fa-info-circle me-2"></i>Status</span>
          <span class="info-value">
            <span class="status-badge status-<?= strtolower($order['status']) ?>">
              <?= ucfirst($order['status']) ?>
            </span>
          </span>
        </div>
        <div class="info-row">
          <span class="info-label"><i class="fa fa-map-marker-alt me-2"></i>Delivery Address</span>
          <span class="info-value">
            <?php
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
          </span>
        </div>
        <div class="info-row">
          <span class="info-label"><i class="fa fa-credit-card me-2"></i>Payment Method</span>
          <span class="info-value">
            <?php
            if (isset($order['payment_method']) && !empty($order['payment_method'])) {
              echo ucfirst(str_replace('_', ' ', $order['payment_method']));
            } else {
              echo '<span class="text-muted">N/A</span>';
            }
            ?>
          </span>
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

      <div class="mt-4">
        <small class="text-muted">
          <i class="fa fa-envelope me-1"></i>
          A confirmation email has been sent to your registered email address.
        </small>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Clear cart from localStorage after successful order
    localStorage.removeItem('coffeeCart');

    // Also clear cart from session storage if used
    sessionStorage.removeItem('coffeeCart');
  </script>
</body>

</html>