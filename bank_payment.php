<?php
// Bank Payment - /cofee/bank_payment.php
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

// Available banks in Nigeria
$banks = [
  ['code' => '001', 'name' => 'Access Bank', 'icon' => 'fa-university', 'color' => '#0056b3'],
  ['code' => '002', 'name' => 'First Bank of Nigeria', 'icon' => 'fa-university', 'color' => '#8b1a2b'],
  ['code' => '003', 'name' => 'GTBank', 'icon' => 'fa-university', 'color' => '#ff6600'],
  ['code' => '004', 'name' => 'Zenith Bank', 'icon' => 'fa-university', 'color' => '#0066cc'],
  ['code' => '005', 'name' => 'UBA', 'icon' => 'fa-university', 'color' => '#003399'],
  ['code' => '006', 'name' => 'Fidelity Bank', 'icon' => 'fa-university', 'color' => '#003366'],
  ['code' => '007', 'name' => 'Stanbic IBTC', 'icon' => 'fa-university', 'color' => '#0066b3'],
  ['code' => '008', 'name' => 'Union Bank', 'icon' => 'fa-university', 'color' => '#0066cc'],
  ['code' => '009', 'name' => 'Wema Bank', 'icon' => 'fa-university', 'color' => '#003366'],
  ['code' => '010', 'name' => 'Sterling Bank', 'icon' => 'fa-university', 'color' => '#660033'],
  ['code' => '011', 'name' => 'Ecobank', 'icon' => 'fa-university', 'color' => '#003366'],
  ['code' => '012', 'name' => 'FCMB', 'icon' => 'fa-university', 'color' => '#006633'],
  ['code' => '013', 'name' => 'Keystone Bank', 'icon' => 'fa-university', 'color' => '#003366'],
  ['code' => '014', 'name' => 'Polaris Bank', 'icon' => 'fa-university', 'color' => '#003399'],
  ['code' => '015', 'name' => 'Unity Bank', 'icon' => 'fa-university', 'color' => '#003366'],
  ['code' => '016', 'name' => 'Jaiz Bank', 'icon' => 'fa-university', 'color' => '#006633'],
  ['code' => '017', 'name' => 'SunTrust Bank', 'icon' => 'fa-university', 'color' => '#003366'],
  ['code' => '018', 'name' => 'Providus Bank', 'icon' => 'fa-university', 'color' => '#0066cc'],
  ['code' => '019', 'name' => 'Titan Trust Bank', 'icon' => 'fa-university', 'color' => '#003366'],
  ['code' => '020', 'name' => 'ALAT by Wema', 'icon' => 'fa-mobile-alt', 'color' => '#003366']
];

// Handle bank selection
if (isset($_POST['bank_code']) && isset($_POST['bank_name'])) {
  $bank_code = $_POST['bank_code'];
  $bank_name = $_POST['bank_name'];

  // Store selected bank in session
  $_SESSION['selected_bank'] = [
    'code' => $bank_code,
    'name' => $bank_name
  ];

  // Redirect to bank payment confirmation
  header('Location: bank_confirm.php');
  exit;
}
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
      padding: 20px;
      padding-top: 30px;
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

    .bank-container {
      max-width: 700px;
      margin: 80px auto 30px;
    }

    .bank-card {
      background: white;
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    }

    .bank-header {
      text-align: center;
      margin-bottom: 25px;
    }

    .bank-header .icon {
      font-size: 3rem;
      color: #0d6efd;
      margin-bottom: 10px;
    }

    .bank-header h3 {
      font-weight: 700;
    }

    .bank-header p {
      color: #6c757d;
      font-size: 0.95rem;
    }

    .bank-item {
      display: flex;
      align-items: center;
      padding: 15px 20px;
      border: 2px solid transparent;
      border-radius: 12px;
      cursor: pointer;
      transition: all 0.3s;
      background: #f8f9fa;
      margin-bottom: 10px;
    }

    .bank-item:hover {
      border-color: #0d6efd;
      background: #f0f8ff;
      transform: translateX(5px);
    }

    .bank-item .bank-icon {
      width: 45px;
      height: 45px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 1.2rem;
      margin-right: 15px;
      flex-shrink: 0;
    }

    .bank-item .bank-info {
      flex-grow: 1;
    }

    .bank-item .bank-info h6 {
      margin-bottom: 2px;
      font-weight: 600;
    }

    .bank-item .bank-info small {
      color: #6c757d;
    }

    .bank-item .bank-arrow {
      color: #6c757d;
      font-size: 1.2rem;
      transition: 0.3s;
    }

    .bank-item:hover .bank-arrow {
      color: #0d6efd;
      transform: translateX(3px);
    }

    .btn-back {
      background: #6c757d;
      color: white;
    }

    .btn-back:hover {
      background: #5a6268;
      color: white;
    }

    .search-box {
      margin-bottom: 20px;
    }

    .search-box .form-control {
      border-radius: 25px;
      padding: 12px 20px;
      border: 2px solid #e9ecef;
    }

    .search-box .form-control:focus {
      border-color: #0d6efd;
      box-shadow: none;
    }

    .amount-display {
      background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
      color: white;
      padding: 20px;
      border-radius: 12px;
      text-align: center;
      margin-bottom: 25px;
    }

    .amount-display .label {
      opacity: 0.8;
      font-size: 0.9rem;
    }

    .amount-display .amount {
      font-size: 2rem;
      font-weight: 700;
    }

    @media (max-width: 768px) {
      .desktop-nav {
        display: none !important;
      }

      body {
        padding-top: 0;
        padding-bottom: 80px;
      }

      .bank-container {
        margin-top: 10px;
      }

      .bank-card {
        padding: 20px;
      }

      .bank-item {
        padding: 12px 15px;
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
    <div class="bank-container">
      <a href="checkout.php" class="btn btn-back mb-3">
        <i class="fa fa-arrow-left me-2"></i>Back to Checkout
      </a>

      <div class="bank-card">
        <div class="bank-header">
          <div class="icon">
            <i class="fa fa-university"></i>
          </div>
          <h3>Select Your Bank</h3>
          <p>Choose your bank to complete the transfer</p>
        </div>

        <div class="amount-display">
          <div class="label">Amount to Pay</div>
          <div class="amount">₦<?= number_format($total, 2) ?></div>
        </div>

        <div class="search-box">
          <div class="input-group">
            <span class="input-group-text bg-white border-end-0">
              <i class="fa fa-search text-muted"></i>
            </span>
            <input type="text" class="form-control border-start-0" id="bankSearch" placeholder="Search for your bank..."
              onkeyup="filterBanks()">
          </div>
        </div>

        <form method="POST" action="" id="bankForm">
          <input type="hidden" name="bank_code" id="selectedBankCode">
          <input type="hidden" name="bank_name" id="selectedBankName">

          <div id="bankList">
            <?php foreach ($banks as $bank): ?>
              <div class="bank-item" data-bank="<?= strtolower($bank['name']) ?>"
                onclick="selectBank('<?= $bank['code'] ?>', '<?= htmlspecialchars($bank['name']) ?>')">
                <div class="bank-icon" style="background: <?= $bank['color'] ?>">
                  <i class="fa <?= $bank['icon'] ?>"></i>
                </div>
                <div class="bank-info">
                  <h6><?= htmlspecialchars($bank['name']) ?></h6>
                  <small>Click to pay with this bank</small>
                </div>
                <div class="bank-arrow">
                  <i class="fa fa-chevron-right"></i>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <button type="submit" class="btn btn-primary w-100 mt-3 py-3 fw-bold" id="confirmBtn" disabled>
            <i class="fa fa-arrow-right me-2"></i>Continue to Bank
          </button>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    let selectedBank = null;

    function selectBank(code, name) {
      selectedBank = { code, name };
      document.getElementById('selectedBankCode').value = code;
      document.getElementById('selectedBankName').value = name;
      document.getElementById('confirmBtn').disabled = false;

      // Highlight selected bank
      document.querySelectorAll('.bank-item').forEach(item => {
        item.style.borderColor = 'transparent';
        item.style.background = '#f8f9fa';
      });
      document.querySelectorAll('.bank-item').forEach(item => {
        if (item.querySelector('.bank-info h6').textContent === name) {
          item.style.borderColor = '#0d6efd';
          item.style.background = '#f0f8ff';
        }
      });
    }

    function filterBanks() {
      const search = document.getElementById('bankSearch').value.toLowerCase();
      const items = document.querySelectorAll('.bank-item');
      items.forEach(item => {
        const bankName = item.dataset.bank;
        if (bankName.includes(search)) {
          item.style.display = 'flex';
        } else {
          item.style.display = 'none';
        }
      });
    }

    // Enter key to submit
    document.getElementById('bankSearch').addEventListener('keypress', function (e) {
      if (e.key === 'Enter' && selectedBank) {
        document.getElementById('bankForm').submit();
      }
    });
  </script>
</body>

</html>