<?php
// User Login - /cofee/auth/login.php
// Users must login here to checkout
require_once '../config/db.php';
require_once '../config/functions.php';

// If user is already logged in, redirect
if (validateSession($conn)) {
  // Check if redirect parameter exists
  if (isset($_GET['redirect']) && $_GET['redirect'] == 'checkout') {
    header('Location: ../checkout.php');
    exit;
  }
  redirectBasedOnRole($_SESSION['role']);
}

$error = '';
$success = '';

// Check for registration success
if (isset($_GET['registered'])) {
  $success = 'Registration successful! Please login.';
}

// Check for logout message
if (isset($_GET['logged_out'])) {
  $success = 'You have been logged out successfully.';
}

// Check if redirecting from checkout
$redirect_to_checkout = isset($_GET['redirect']) && $_GET['redirect'] == 'checkout';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $login = trim($_POST['login']);
  $password = $_POST['password'];
  $remember = isset($_POST['remember']);
  $ip = $_SERVER['REMOTE_ADDR'];
  $user_agent = $_SERVER['HTTP_USER_AGENT'];

  if (empty($login) || empty($password)) {
    $error = 'Please enter username/email and password';
  } else {
    // Check if user exists and their role
    $stmt = $conn->prepare("SELECT id, username, password, role, is_active FROM users WHERE username = ? OR email = ?");
    if ($stmt) {
      $stmt->bind_param("ss", $login, $login);
      $stmt->execute();
      $result = $stmt->get_result();

      if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Check if user is an admin - prevent admin login here
        if ($user['role'] === 'admin') {
          $error = 'Admins must login through the admin portal.';
          $stmt->close();
        } else {
          $stmt->close();
          // Use the secure login function for regular users
          $result = secureLogin($conn, $login, $password, $ip, $user_agent);

          if ($result['success']) {
            // Set remember me cookie if requested
            if ($remember) {
              $token = bin2hex(random_bytes(32));
              $stmt = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
              if ($stmt) {
                $stmt->bind_param("si", $token, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();
              }
              setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
            }

            // Check if redirecting to checkout
            if (isset($_POST['redirect_checkout']) && $_POST['redirect_checkout'] == '1') {
              header('Location: ../checkout.php');
              exit;
            }

            // Redirect to index page
            redirectBasedOnRole($result['role']);
            exit;
          } else {
            $error = $result['message'];
          }
        }
      } else {
        $stmt->close();
        $error = 'Invalid credentials.';
      }
    } else {
      $error = 'Database error. Please try again.';
    }
  }
}

// Check for remember me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
  $token = $_COOKIE['remember_token'];
  $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE remember_token = ? AND is_active = 1 AND role != 'admin'");
  if ($stmt) {
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
      $user = $result->fetch_assoc();
      $ip = $_SERVER['REMOTE_ADDR'];
      $user_agent = $_SERVER['HTTP_USER_AGENT'];

      // Create new session
      $session_token = createUserSession($conn, $user['id'], $ip, $user_agent);

      $_SESSION['user_id'] = $user['id'];
      $_SESSION['username'] = $user['username'];
      $_SESSION['role'] = $user['role'];
      $_SESSION['session_token'] = $session_token;
      $_SESSION['logged_in'] = true;

      if (isset($_GET['redirect']) && $_GET['redirect'] == 'checkout') {
        header('Location: ../checkout.php');
        exit;
      }

      redirectBasedOnRole($user['role']);
      exit;
    }
    $stmt->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Login - Coffee House</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <style>
    /* ============================================
       RESET & BASE
       ============================================ */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #0f0c29 0%, #1a1a2e 50%, #16213e 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      position: relative;
      overflow: hidden;
    }

    /* Background Animation */
    body::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(ellipse at center, rgba(40, 167, 69, 0.05) 0%, transparent 70%);
      animation: pulse 8s ease-in-out infinite;
    }

    @keyframes pulse {

      0%,
      100% {
        transform: scale(1);
        opacity: 0.5;
      }

      50% {
        transform: scale(1.1);
        opacity: 1;
      }
    }

    /* ============================================
       SCROLLBAR STYLING - GLOBAL
       ============================================ */
    ::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    ::-webkit-scrollbar-track {
      background: rgba(255, 255, 255, 0.05);
      border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg, #28a745, #20c997);
      border-radius: 10px;
      transition: all 0.3s;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(180deg, #1e7e34, #1aa37a);
    }

    /* Firefox Scrollbar */
    * {
      scrollbar-width: thin;
      scrollbar-color: #28a745 rgba(255, 255, 255, 0.05);
    }

    /* ============================================
       LOGIN CONTAINER
       ============================================ */
    .login-container {
      max-width: 450px;
      width: 100%;
      position: relative;
      z-index: 1;
    }

    .login-card {
      background: rgba(255, 255, 255, 0.98);
      border-radius: 24px;
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4);
      overflow: hidden;
      backdrop-filter: blur(10px);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .login-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 40px 100px rgba(0, 0, 0, 0.5);
    }

    /* ============================================
       HEADER
       ============================================ */
    .login-header {
      background: linear-gradient(135deg, #1a1a2e 0%, #2c3e50 100%);
      color: white;
      padding: 35px 40px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .login-header::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #28a745, #20c997, #28a745);
      background-size: 200% 100%;
      animation: shimmer 3s ease-in-out infinite;
    }

    @keyframes shimmer {

      0%,
      100% {
        background-position: -200% 0;
      }

      50% {
        background-position: 200% 0;
      }
    }

    .login-header .logo-icon {
      font-size: 3rem;
      margin-bottom: 10px;
      display: block;
      animation: float 3s ease-in-out infinite;
    }

    @keyframes float {

      0%,
      100% {
        transform: translateY(0px);
      }

      50% {
        transform: translateY(-8px);
      }
    }

    .login-header h2 {
      font-family: 'Playfair Display', serif;
      font-weight: 700;
      font-size: 1.8rem;
      letter-spacing: 1px;
    }

    .login-header h2 span {
      color: #28a745;
    }

    .login-header p {
      opacity: 0.8;
      font-size: 0.95rem;
    }

    .login-header .badge {
      font-size: 0.7rem;
      padding: 6px 18px;
      background: #28a745 !important;
      border-radius: 20px;
      font-weight: 600;
      letter-spacing: 1px;
      text-transform: uppercase;
    }

    /* ============================================
       BODY - SCROLLABLE
       ============================================ */
    .login-body {
      padding: 40px;
      max-height: 65vh;
      overflow-y: auto;
    }

    /* Scrollbar inside login body */
    .login-body::-webkit-scrollbar {
      width: 5px;
    }

    .login-body::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }

    .login-body::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg, #28a745, #20c997);
      border-radius: 10px;
    }

    .login-body::-webkit-scrollbar-thumb:hover {
      background: #1e7e34;
    }

    .login-body .form-label {
      font-weight: 600;
      color: #2c3e50;
      font-size: 0.85rem;
      margin-bottom: 6px;
    }

    .login-body .form-label .required {
      color: #dc3545;
    }

    .login-body .input-group {
      border-radius: 12px;
      overflow: hidden;
      border: 2px solid #e9ecef;
      transition: all 0.3s ease;
      background: white;
    }

    .login-body .input-group:focus-within {
      border-color: #28a745;
      box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.1);
    }

    .login-body .input-group-text {
      background: #f8f9fa;
      border: none;
      border-right: 1px solid #e9ecef;
      padding: 12px 15px;
      color: #6c757d;
    }

    .login-body .form-control {
      border: none;
      padding: 12px 15px;
      font-size: 0.95rem;
      background: white;
    }

    .login-body .form-control:focus {
      box-shadow: none;
      outline: none;
    }

    .login-body .form-control::placeholder {
      color: #adb5bd;
      font-size: 0.85rem;
    }

    .toggle-password {
      border: none;
      background: #f8f9fa;
      padding: 12px 15px;
      color: #6c757d;
      transition: all 0.3s;
      border-left: 1px solid #e9ecef;
    }

    .toggle-password:hover {
      background: #e9ecef;
      color: #2c3e50;
    }

    /* ============================================
       BUTTONS
       ============================================ */
    .btn-login {
      background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
      color: white;
      padding: 14px;
      border: none;
      border-radius: 12px;
      font-weight: 600;
      font-size: 1.05rem;
      transition: all 0.3s ease;
      width: 100%;
      position: relative;
      overflow: hidden;
    }

    .btn-login::after {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(ellipse at center, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
      opacity: 0;
      transition: opacity 0.3s;
    }

    .btn-login:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 30px rgba(40, 167, 69, 0.4);
      color: white;
    }

    .btn-login:hover::after {
      opacity: 1;
    }

    .btn-login:active {
      transform: translateY(0);
    }

    .btn-outline-secondary {
      border-radius: 12px;
      padding: 12px;
      font-weight: 500;
      transition: all 0.3s;
      border: 2px solid #e9ecef;
      background: transparent;
      color: #6c757d;
    }

    .btn-outline-secondary:hover {
      background: #6c757d;
      color: white;
      border-color: #6c757d;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
    }

    /* ============================================
       DIVIDER
       ============================================ */
    .divider {
      display: flex;
      align-items: center;
      text-align: center;
      margin: 25px 0 20px;
    }

    .divider::before,
    .divider::after {
      content: '';
      flex: 1;
      border-bottom: 1px solid #dee2e6;
    }

    .divider span {
      padding: 0 20px;
      color: #6c757d;
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 500;
    }

    /* ============================================
       LINKS
       ============================================ */
    .text-success-custom {
      color: #28a745 !important;
      font-weight: 500;
      transition: all 0.3s;
      text-decoration: none;
    }

    .text-success-custom:hover {
      color: #20c997 !important;
      text-decoration: underline;
    }

    /* ============================================
       CHECKBOX
       ============================================ */
    .form-check-input:checked {
      background-color: #28a745;
      border-color: #28a745;
    }

    /* ============================================
       ALERTS
       ============================================ */
    .alert {
      border-radius: 12px;
      border: none;
      padding: 15px 20px;
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .alert-danger {
      background: #fde8ea;
      color: #721c24;
    }

    .alert-success {
      background: #d4edda;
      color: #155724;
    }

    .alert .btn-close {
      margin-left: auto;
    }

    /* ============================================
       CHECKOUT NOTICE
       ============================================ */
    .checkout-notice {
      background: #fff3cd;
      border: 1px solid #ffc107;
      border-radius: 12px;
      padding: 15px 20px;
      margin-bottom: 20px;
      color: #856404;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .checkout-notice i {
      font-size: 1.5rem;
    }

    /* ============================================
       DEMO CREDENTIALS
       ============================================ */
    .demo-credentials {
      margin-top: 20px;
      padding: 15px 20px;
      background: #f8f9fa;
      border-radius: 12px;
      border-left: 4px solid #28a745;
    }

    .demo-credentials .label {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #6c757d;
      font-weight: 600;
    }

    .demo-credentials .value {
      font-family: 'Courier New', monospace;
      font-weight: 600;
      color: #2c3e50;
    }

    /* ============================================
       RESPONSIVE
       ============================================ */
    @media (max-width: 576px) {
      .login-body {
        padding: 25px 20px;
        max-height: 70vh;
      }

      .login-header {
        padding: 25px 20px;
      }

      .login-header .logo-icon {
        font-size: 2.5rem;
      }

      .login-header h2 {
        font-size: 1.4rem;
      }

      .login-container {
        max-width: 100%;
      }

      .btn-login {
        font-size: 0.95rem;
        padding: 12px;
      }

      .checkout-notice {
        flex-direction: column;
        text-align: center;
      }

      .demo-credentials .d-flex {
        flex-direction: column;
        gap: 4px;
      }

      ::-webkit-scrollbar {
        width: 4px;
      }

      .login-body::-webkit-scrollbar {
        width: 3px;
      }
    }

    @media (max-width: 400px) {
      .login-body {
        padding: 15px;
        max-height: 75vh;
      }

      .login-header {
        padding: 20px 15px;
      }

      .login-header .logo-icon {
        font-size: 2rem;
      }

      .login-header h2 {
        font-size: 1.2rem;
      }

      .login-header p {
        font-size: 0.8rem;
      }

      .btn-login {
        font-size: 0.85rem;
        padding: 10px;
      }

      .alert {
        font-size: 0.8rem;
        padding: 10px 15px;
      }

      .demo-credentials {
        padding: 10px 15px;
      }

      .demo-credentials .value {
        font-size: 0.85rem;
      }

      .checkout-notice {
        padding: 10px 15px;
        font-size: 0.85rem;
      }
    }
  </style>
</head>

<body>
  <div class="container login-container">
    <div class="login-card">
      <div class="login-header">
        <span class="logo-icon">☕</span>
        <h2>Coffee <span>House</span></h2>
        <p class="mb-0 mt-1">Customer Portal</p>
        <span class="badge mt-2">👤 User Login</span>
      </div>
      <div class="login-body">
        <?php if ($redirect_to_checkout): ?>
          <div class="checkout-notice">
            <i class="fa fa-shopping-cart"></i>
            <div>
              <strong>Please login to complete your order!</strong>
              <p class="mb-0 small">You'll be redirected to checkout after login.</p>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($error): ?>
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm">
          <?php if ($redirect_to_checkout): ?>
            <input type="hidden" name="redirect_checkout" value="1">
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label">Username or Email <span class="required">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa fa-user"></i></span>
              <input type="text" name="login" class="form-control" required
                value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" placeholder="Enter username or email" autofocus>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Password <span class="required">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa fa-lock"></i></span>
              <input type="password" name="password" id="password" class="form-control" required
                placeholder="Enter password">
              <button class="btn btn-outline-secondary toggle-password" type="button">
                <i class="fa fa-eye"></i>
              </button>
            </div>
          </div>

          <div class="mb-3 d-flex justify-content-between align-items-center">
            <div class="form-check">
              <input type="checkbox" class="form-check-input" id="remember" name="remember">
              <label class="form-check-label" for="remember">Remember me</label>
            </div>
            <a href="forgot_password.php" class="text-success-custom">Forgot Password?</a>
          </div>

          <button type="submit" class="btn btn-login">
            <?php if ($redirect_to_checkout): ?>
              <i class="fa fa-shopping-cart me-2"></i>Login & Checkout
            <?php else: ?>
              <i class="fa fa-sign-in me-2"></i>Login as Customer
            <?php endif; ?>
          </button>
        </form>

        <div class="divider">
          <span>or</span>
        </div>

        <div class="text-center">
          <p class="mb-2">Don't have an account?
            <a href="register.php" class="text-success-custom fw-bold">Register here</a>
          </p>
          <a href="../index.php" class="btn btn-outline-secondary w-100">
            <i class="fa fa-arrow-left me-2"></i>Back to Home
          </a>

          <!-- Demo Credentials -->
          <div class="demo-credentials">
            <div class="label"><i class="fa fa-info-circle me-1"></i>Demo User Credentials</div>
            <div class="d-flex justify-content-between mt-2">
              <span><span class="text-muted">Username:</span> <span class="value">user</span></span>
              <span><span class="text-muted">Password:</span> <span class="value">User@123</span></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // ============================================
    // TOGGLE PASSWORD VISIBILITY
    // ============================================
    document.querySelector('.toggle-password').addEventListener('click', function () {
      const input = document.getElementById('password');
      const icon = this.querySelector('i');

      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      }
    });

    // ============================================
    // AUTO-DISMISS ALERTS AFTER 5 SECONDS
    // ============================================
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

    // ============================================
    // ENTER KEY SUPPORT
    // ============================================
    document.getElementById('loginForm').addEventListener('keypress', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        this.submit();
      }
    });
  </script>
</body>

</html>