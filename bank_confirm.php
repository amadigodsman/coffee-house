<?php
// Bank Confirmation - /cofee/bank_confirm.php
require_once 'config/db.php';
require_once 'config/functions.php';

// Check if user is logged in
requireLogin($conn);

// Check if checkout data and bank selection exist
if (!isset($_SESSION['checkout_data']) || !isset($_SESSION['selected_bank'])) {
  header('Location: index.php');
  exit;
}

$checkout_data = $_SESSION['checkout_data'];
$selected_bank = $_SESSION['selected_bank'];
$total = $checkout_data['total'];
$order_reference = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Bank Transfer - Coffee House</title>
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

    .confirm-card {
      background: white;
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
      max-width: 550px;
      width: 100%;
      margin-top: 70px;
    }

    .bank-logo {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      color: white;
      font-size: 2rem;
      background: #0d6efd;
    }

    .confirm-header {
      text-align: center;
      margin-bottom: 25px;
    }

    .confirm-header h3 {
      font-weight: 700;
    }

    .confirm-header p {
      color: #6c757d;
      font-size: 0.95rem;
    }

    .detail-row {
      display: flex;
      justify-content: space-between;
      padding: 12px 0;
      border-bottom: 1px solid #f0f0f0;
    }

    .detail-row:last-child {
      border-bottom: none;
    }

    .detail-label {
      color: #6c757d;
    }

    .detail-value {
      font-weight: 600;
    }

    .btn-pay {
      background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
      color: white;
      padding: 14px;
      border: none;
      border-radius: 10px;
      font-weight: 600;
      font-size: 1.1rem;
      transition: 0.3s;
      width: 100%;
    }

    .btn-pay:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 20px rgba(40, 167, 69, 0.4);
      color: white;
    }

    .btn-cancel {
      background: #6c757d;
      color: white;
    }

    .btn-cancel:hover {
      background: #5a6268;
      color: white;
    }

    .note-box {
      background: #fff3cd;
      border: 1px solid #ffc107;
      border-radius: 10px;
      padding: 15px 20px;
      margin-top: 20px;
    }

    .note-box i {
      color: #856404;
    }

    @media (max-width: 768px) {
      .desktop-nav {
        display: none !important;
      }

      .confirm-card {
        margin-top: 10px;
        padding: 25px 20px;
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
    <div class="confirm-card">
      <div class="bank-logo" style="background: #0d6efd;">
        <i class="fa fa-university"></i>
      </div>

      <div class="confirm-header">
        <h3>Confirm Bank Transfer</h3>
        <p>You're about to pay with <strong><?= htmlspecialchars($selected_bank['name']) ?></strong></p>
      </div>

      <div class="detail-row">
        <span class="detail-label">Bank</span>
        <span class="detail-value"><?= htmlspecialchars($selected_bank['name']) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Amount</span>
        <span class="detail-value text-success fw-bold">₦<?= number_format($total, 2) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Order Reference</span>
        <span class="detail-value"><?= $order_reference ?></span>
      </div>

      <div class="note-box">
        <i class="fa fa-info-circle me-2"></i>
        <strong>Note:</strong> You will be redirected to your bank's app/website to complete the payment.
        <p class="mb-0 mt-2 small">After successful payment, your order will be processed automatically.</p>
      </div>

      <form method="POST" action="bank_redirect.php" class="mt-3">
        <input type="hidden" name="bank_code" value="<?= $selected_bank['code'] ?>">
        <input type="hidden" name="bank_name" value="<?= htmlspecialchars($selected_bank['name']) ?>">
        <input type="hidden" name="order_reference" value="<?= $order_reference ?>">

        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-pay">
            <i class="fa fa-arrow-right me-2"></i>Proceed to <?= htmlspecialchars($selected_bank['name']) ?>
          </button>
          <a href="bank_payment.php" class="btn btn-cancel">
            <i class="fa fa-arrow-left me-2"></i>Change Bank
          </a>
          <a href="checkout.php" class="btn btn-outline-secondary">
            <i class="fa fa-times me-2"></i>Cancel
          </a>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>