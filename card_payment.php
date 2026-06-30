<?php
// Card Payment - /cofee/card_payment.php
require_once 'config/db.php';
require_once 'config/functions.php';

// Check if user is logged in
requireLogin($conn);

// Check if checkout data exists
if (!isset($_SESSION['checkout_data'])) {
  header('Location: index.php');
  exit;
}

$checkout_data = $_SESSION['checkout_data'];
$total = $checkout_data['total'];
$user = getUserById($conn, $_SESSION['user_id']);

// Bank list for card redirection
$banks = [
  ['code' => '001', 'name' => 'Access Bank', 'logo' => 'access'],
  ['code' => '002', 'name' => 'First Bank', 'logo' => 'first'],
  ['code' => '003', 'name' => 'GTBank', 'logo' => 'gt'],
  ['code' => '004', 'name' => 'Zenith Bank', 'logo' => 'zenith'],
  ['code' => '005', 'name' => 'UBA', 'logo' => 'uba'],
  ['code' => '006', 'name' => 'Fidelity Bank', 'logo' => 'fidelity'],
  ['code' => '007', 'name' => 'Stanbic IBTC', 'logo' => 'stanbic'],
  ['code' => '008', 'name' => 'Union Bank', 'logo' => 'union'],
  ['code' => '009', 'name' => 'Wema Bank', 'logo' => 'wema'],
  ['code' => '010', 'name' => 'Sterling Bank', 'logo' => 'sterling'],
  ['code' => '011', 'name' => 'Ecobank', 'logo' => 'eco'],
  ['code' => '012', 'name' => 'FCMB', 'logo' => 'fcmb'],
  ['code' => '013', 'name' => 'Keystone Bank', 'logo' => 'keystone'],
  ['code' => '014', 'name' => 'Polaris Bank', 'logo' => 'polaris']
];

$error = '';
$success = '';

// Process card payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_payment'])) {
  $card_number = trim(str_replace(' ', '', $_POST['card_number']));
  $card_name = trim($_POST['card_name']);
  $card_expiry = trim($_POST['card_expiry']);
  $card_cvv = trim($_POST['card_cvv']);
  $bank_code = $_POST['bank_code'] ?? '';

  // Basic validation
  if (empty($card_number) || empty($card_name) || empty($card_expiry) || empty($card_cvv)) {
    $error = 'Please fill in all card details.';
  } elseif (strlen($card_number) < 16) {
    $error = 'Please enter a valid 16-digit card number.';
  } elseif (strlen($card_cvv) < 3) {
    $error = 'Please enter a valid CVV.';
  } elseif (empty($bank_code)) {
    $error = 'Please select your card issuing bank.';
  } else {
    // Store card info for redirect
    $_SESSION['card_payment'] = [
      'card_number' => substr($card_number, -4),
      'card_name' => $card_name,
      'bank_code' => $bank_code,
      'amount' => $total
    ];

    // Process the order (mark as processing since card payment is being made)
    $user_id = $_SESSION['user_id'];
    $cart_items = $checkout_data['cart_items'];
    $customer_address = $checkout_data['customer_address'];
    $customer_name = $checkout_data['customer_name'];
    $customer_phone = $checkout_data['customer_phone'];
    $payment_method = 'card_payment';
    $order_number = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);

    $conn->begin_transaction();

    try {
      $stmt = $conn->prepare("INSERT INTO orders (user_id, order_number, total_amount, status, customer_name, customer_email, customer_phone, customer_address, payment_method, created_at) VALUES (?, ?, ?, 'processing', ?, ?, ?, ?, ?, NOW())");
      if ($stmt) {
        $customer_email = $user['email'] ?? '';
        $stmt->bind_param("isdsssss", $user_id, $order_number, $total, $customer_name, $customer_email, $customer_phone, $customer_address, $payment_method);
        $stmt->execute();
        $order_id = $stmt->insert_id;
        $stmt->close();

        foreach ($cart_items as $item) {
          $product_name = $item['name'] ?? 'Product';
          $product_id = $item['id'] ?? 0;

          $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
          if ($stmt) {
            $stmt->bind_param("iisid", $order_id, $product_id, $product_name, $item['quantity'], $item['price']);
            $stmt->execute();
            $stmt->close();

            if ($product_id > 0) {
              $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
              if ($stmt) {
                $stmt->bind_param("iii", $item['quantity'], $product_id, $item['quantity']);
                $stmt->execute();
                $stmt->close();
              }
            }
          }
        }

        $conn->commit();

        // Clear session data
        unset($_SESSION['checkout_data']);

        // Redirect to card redirect page
        header("Location: card_redirect.php?order_id=" . $order_id);
        exit;
      }
    } catch (Exception $e) {
      $conn->rollback();
      $error = 'Failed to process payment. Please try again.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title>Card Payment - Coffee House</title>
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

    .payment-card {
      background: white;
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
      max-width: 550px;
      width: 100%;
      margin-top: 70px;
    }

    .payment-header {
      text-align: center;
      margin-bottom: 30px;
    }

    .payment-header .icon {
      font-size: 3rem;
      color: #ffc107;
      margin-bottom: 10px;
    }

    .payment-header h3 {
      font-weight: 700;
    }

    .payment-header p {
      color: #6c757d;
      font-size: 0.95rem;
    }

    .amount-display {
      background: #f8f9fa;
      padding: 15px 20px;
      border-radius: 10px;
      text-align: center;
      margin-bottom: 25px;
    }

    .amount-display .label {
      color: #6c757d;
      font-size: 0.9rem;
    }

    .amount-display .amount {
      font-size: 1.8rem;
      font-weight: 700;
      color: #28a745;
    }

    .btn-confirm {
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

    .btn-confirm:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 20px rgba(40, 167, 69, 0.4);
      color: white;
    }

    .btn-back {
      background: #6c757d;
      color: white;
    }

    .btn-back:hover {
      background: #5a6268;
      color: white;
    }

    .form-control:focus {
      border-color: #28a745;
      box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }

    .bank-select {
      cursor: pointer;
      transition: all 0.3s;
    }

    .bank-select:hover {
      background: #f8f9fa;
    }

    .bank-select.active {
      border-color: #28a745;
      background: #f0fff4;
    }

    .card-icons {
      display: flex;
      gap: 10px;
      justify-content: center;
      margin-top: 10px;
    }

    .card-icons i {
      font-size: 2rem;
      color: #6c757d;
    }

    @media (max-width: 768px) {
      .desktop-nav {
        display: none !important;
      }

      .payment-card {
        margin-top: 10px;
        padding: 25px 20px;
      }

      .amount-display .amount {
        font-size: 1.4rem;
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
    <div class="payment-card">
      <div class="payment-header">
        <div class="icon">
          <i class="fa fa-credit-card"></i>
        </div>
        <h3>Card Payment</h3>
        <p>Enter your card details to complete payment</p>
        <div class="card-icons">
          <i class="fab fa-cc-visa text-primary"></i>
          <i class="fab fa-cc-mastercard text-danger"></i>
          <i class="fab fa-cc-amex text-info"></i>
          <i class="fab fa-cc-discover text-warning"></i>
        </div>
      </div>

      <div class="amount-display">
        <div class="label">Amount to Pay</div>
        <div class="amount">₦<?= number_format($total, 2) ?></div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="fa fa-exclamation-circle me-2"></i><?= $error ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="mb-3">
          <label class="form-label">Card Number *</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fa fa-credit-card"></i></span>
            <input type="text" name="card_number" class="form-control" required placeholder="1234 5678 9012 3456"
              maxlength="19" oninput="this.value = this.value.replace(/\s/g, '').replace(/(.{4})/g, '$1 ').trim()">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Cardholder Name *</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fa fa-user"></i></span>
            <input type="text" name="card_name" class="form-control" required placeholder="John Doe"
              value="<?= htmlspecialchars($checkout_data['customer_name'] ?? '') ?>">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Expiry Date *</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa fa-calendar"></i></span>
              <input type="text" name="card_expiry" class="form-control" required placeholder="MM/YY" maxlength="5"
                oninput="this.value = this.value.replace(/[^0-9]/g, '').replace(/(.{2})/g, '$1/').trim()">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">CVV *</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa fa-lock"></i></span>
              <input type="password" name="card_cvv" class="form-control" required placeholder="123" maxlength="4"
                pattern="[0-9]{3,4}">
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Select Card Issuing Bank *</label>
          <select name="bank_code" class="form-select" required>
            <option value="">-- Select your bank --</option>
            <?php foreach ($banks as $bank): ?>
              <option value="<?= $bank['code'] ?>"><?= $bank['name'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="d-grid gap-2 mt-3">
          <button type="submit" name="confirm_payment" class="btn btn-confirm">
            <i class="fa fa-check-circle me-2"></i>Pay Now
          </button>
          <a href="checkout.php" class="btn btn-back">
            <i class="fa fa-arrow-left me-2"></i>Back to Checkout
          </a>
        </div>
      </form>

      <div class="text-center mt-3">
        <small class="text-muted">
          <i class="fa fa-lock me-1"></i>
          Your payment is secure and encrypted with SSL
        </small>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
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
  </script>
</body>

</html>