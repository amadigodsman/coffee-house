<?php
// Admin Login - /cofee/admin/supercofeeadmin10.php
require_once '../config/db.php';
require_once '../config/functions.php';

// If user is already logged in as admin, redirect to admin dashboard
if (validateSession($conn) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
  header('Location: admin_dashboard.php');
  exit;
}

// If user is logged in as regular user, redirect to index
if (validateSession($conn) && isset($_SESSION['role']) && $_SESSION['role'] === 'user') {
  header('Location: ../index.php');
  exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $login = trim($_POST['login']);
  $password = $_POST['password'];
  $ip = $_SERVER['REMOTE_ADDR'];
  $user_agent = $_SERVER['HTTP_USER_AGENT'];

  if (empty($login) || empty($password)) {
    $error = 'Please enter username/email and password';
  } else {
    // Check if user exists and is an admin
    $stmt = $conn->prepare("SELECT id, username, password, role, is_active FROM users WHERE username = ? OR email = ?");
    if ($stmt) {
      $stmt->bind_param("ss", $login, $login);
      $stmt->execute();
      $result = $stmt->get_result();

      if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Check if user is an admin
        if ($user['role'] !== 'admin') {
          $error = 'Access denied. This portal is for administrators only.';
          $stmt->close();
        } else {
          $stmt->close();
          // Use the secure login function for admin
          $result = secureLogin($conn, $login, $password, $ip, $user_agent);

          if ($result['success']) {
            // Redirect to admin dashboard
            header("Location: admin_dashboard.php");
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

// Check for logout success message
if (isset($_GET['logged_out']) && $_GET['logged_out'] == 1) {
  $success = 'You have been successfully logged out.';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login - Coffee House</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <style>
    /* ===== SCROLLBAR STYLES ===== */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    /* Custom Scrollbar for Webkit browsers (Chrome, Safari, Edge) */
    ::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    ::-webkit-scrollbar-track {
      background: rgba(255, 255, 255, 0.05);
      border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg, #dc3545, #f3961c);
      border-radius: 10px;
      transition: all 0.3s ease;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(180deg, #c82333, #e67e22);
      transform: scale(1.1);
    }

    /* Custom Scrollbar for Firefox */
    * {
      scrollbar-width: thin;
      scrollbar-color: #dc3545 rgba(255, 255, 255, 0.05);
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
      overflow: auto;
    }

    /* Background Animation */
    body::before {
      content: '';
      position: fixed;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(ellipse at center, rgba(243, 150, 28, 0.05) 0%, transparent 70%);
      animation: pulse 8s ease-in-out infinite;
      z-index: 0;
      pointer-events: none;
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

    /* Floating Coffee Beans Background */
    .floating-beans {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      z-index: 0;
      overflow: hidden;
    }

    .floating-beans span {
      position: absolute;
      display: block;
      width: 20px;
      height: 20px;
      background: rgba(243, 150, 28, 0.03);
      border-radius: 50%;
      animation: float 15s infinite linear;
      font-size: 16px;
      text-align: center;
      line-height: 20px;
    }

    .floating-beans span:nth-child(1) {
      top: 10%;
      left: 5%;
      animation-delay: 0s;
      animation-duration: 18s;
    }

    .floating-beans span:nth-child(2) {
      top: 20%;
      right: 8%;
      animation-delay: 2s;
      animation-duration: 15s;
    }

    .floating-beans span:nth-child(3) {
      bottom: 30%;
      left: 10%;
      animation-delay: 4s;
      animation-duration: 20s;
    }

    .floating-beans span:nth-child(4) {
      bottom: 20%;
      right: 5%;
      animation-delay: 1s;
      animation-duration: 16s;
    }

    .floating-beans span:nth-child(5) {
      top: 50%;
      left: 50%;
      animation-delay: 3s;
      animation-duration: 22s;
    }

    @keyframes float {
      0% {
        transform: translateY(0) rotate(0deg) scale(1);
        opacity: 0.3;
      }

      25% {
        transform: translateY(-30px) rotate(90deg) scale(1.2);
        opacity: 0.5;
      }

      50% {
        transform: translateY(0) rotate(180deg) scale(1);
        opacity: 0.3;
      }

      75% {
        transform: translateY(30px) rotate(270deg) scale(0.8);
        opacity: 0.5;
      }

      100% {
        transform: translateY(0) rotate(360deg) scale(1);
        opacity: 0.3;
      }
    }

    .login-container {
      max-width: 450px;
      width: 100%;
      position: relative;
      z-index: 1;
      padding: 10px 0;
    }

    .login-card {
      background: rgba(255, 255, 255, 0.98);
      border-radius: 24px;
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.6), 0 0 40px rgba(220, 53, 69, 0.05);
      overflow: hidden;
      backdrop-filter: blur(10px);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
    }

    .login-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 40px 100px rgba(0, 0, 0, 0.7), 0 0 60px rgba(220, 53, 69, 0.08);
    }

    /* Glowing Border Effect */
    .login-card::before {
      content: '';
      position: absolute;
      top: -2px;
      left: -2px;
      right: -2px;
      bottom: -2px;
      background: linear-gradient(45deg, #dc3545, #f3961c, #dc3545, #f3961c);
      background-size: 400% 400%;
      border-radius: 26px;
      z-index: -1;
      animation: gradientBorder 6s ease infinite;
      opacity: 0.3;
    }

    @keyframes gradientBorder {
      0% {
        background-position: 0% 50%;
      }

      50% {
        background-position: 100% 50%;
      }

      100% {
        background-position: 0% 50%;
      }
    }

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
      background: linear-gradient(90deg, #dc3545, #f3961c, #dc3545);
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
      animation: floatIcon 3s ease-in-out infinite;
    }

    @keyframes floatIcon {

      0%,
      100% {
        transform: translateY(0);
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
      color: #dc3545;
    }

    .login-header .badge {
      font-size: 0.7rem;
      padding: 6px 18px;
      background: #dc3545 !important;
      border-radius: 20px;
      font-weight: 600;
      letter-spacing: 1px;
      text-transform: uppercase;
      box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
    }

    .security-badge {
      display: inline-block;
      padding: 4px 14px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 20px;
      font-size: 0.65rem;
      color: rgba(255, 255, 255, 0.6);
      margin-top: 10px;
      border: 1px solid rgba(255, 255, 255, 0.05);
      transition: all 0.3s;
    }

    .security-badge:hover {
      background: rgba(255, 255, 255, 0.15);
      color: white;
    }

    .login-body {
      padding: 40px;
    }

    .login-body .form-label {
      font-weight: 600;
      color: #2c3e50;
      font-size: 0.85rem;
      margin-bottom: 6px;
      transition: color 0.3s;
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
      border-color: #dc3545;
      box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.1);
    }

    .login-body .input-group-text {
      background: #f8f9fa;
      border: none;
      border-right: 1px solid #e9ecef;
      padding: 12px 15px;
      color: #6c757d;
      transition: all 0.3s;
    }

    .login-body .input-group:focus-within .input-group-text {
      background: #fff5f5;
      color: #dc3545;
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
    }

    .toggle-password:hover {
      background: #e9ecef;
      color: #2c3e50;
    }

    .btn-login {
      background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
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
      box-shadow: 0 8px 30px rgba(220, 53, 69, 0.4);
      color: white;
    }

    .btn-login:hover::after {
      opacity: 1;
    }

    .btn-login:active {
      transform: translateY(0);
    }

    .btn-login:disabled {
      opacity: 0.7;
      cursor: not-allowed;
      transform: none !important;
    }

    /* Loader inside button */
    .btn-login .spinner-border {
      width: 20px;
      height: 20px;
      border-width: 2px;
      margin-right: 8px;
    }

    .btn-login .btn-text {
      display: inline-block;
    }

    .btn-login .btn-loader {
      display: none;
    }

    .btn-login.loading .btn-text {
      display: none;
    }

    .btn-login.loading .btn-loader {
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    /* Page Loader Overlay */
    #pageLoader {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(15, 12, 41, 0.95);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      flex-direction: column;
      gap: 30px;
      backdrop-filter: blur(10px);
    }

    #pageLoader.active {
      display: flex;
    }

    #pageLoader .loader-coffee {
      font-size: 4rem;
      animation: coffeePulse 1.5s ease-in-out infinite;
    }

    @keyframes coffeePulse {

      0%,
      100% {
        transform: scale(1) rotate(0deg);
      }

      25% {
        transform: scale(1.1) rotate(-5deg);
      }

      75% {
        transform: scale(1.1) rotate(5deg);
      }
    }

    #pageLoader .loader-spinner {
      width: 60px;
      height: 60px;
      border: 4px solid rgba(255, 255, 255, 0.1);
      border-top-color: #dc3545;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    #pageLoader .loader-text {
      color: white;
      font-size: 1.1rem;
      font-weight: 500;
      letter-spacing: 2px;
      opacity: 0.8;
    }

    #pageLoader .loader-dots {
      display: flex;
      gap: 8px;
    }

    #pageLoader .loader-dots span {
      width: 10px;
      height: 10px;
      background: #dc3545;
      border-radius: 50%;
      animation: dotBounce 1.4s ease-in-out infinite both;
    }

    #pageLoader .loader-dots span:nth-child(1) {
      animation-delay: -0.32s;
    }

    #pageLoader .loader-dots span:nth-child(2) {
      animation-delay: -0.16s;
    }

    #pageLoader .loader-dots span:nth-child(3) {
      animation-delay: 0s;
    }

    @keyframes dotBounce {

      0%,
      80%,
      100% {
        transform: scale(0);
        opacity: 0.3;
      }

      40% {
        transform: scale(1);
        opacity: 1;
      }
    }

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

    .user-link {
      color: #667eea;
      text-decoration: none;
      font-weight: 500;
      transition: all 0.3s;
    }

    .user-link:hover {
      color: #764ba2;
      text-decoration: underline;
    }

    .btn-outline-secondary {
      border-radius: 12px;
      padding: 12px;
      font-weight: 500;
      transition: all 0.3s;
      border: 2px solid #e9ecef;
      background: transparent;
    }

    .btn-outline-secondary:hover {
      background: #6c757d;
      color: white;
      border-color: #6c757d;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
    }

    .alert {
      border-radius: 12px;
      border: none;
      padding: 15px 20px;
      font-size: 0.9rem;
      animation: slideDown 0.5s ease;
    }

    @keyframes slideDown {
      from {
        transform: translateY(-20px);
        opacity: 0;
      }

      to {
        transform: translateY(0);
        opacity: 1;
      }
    }

    .alert-danger {
      background: #fde8ea;
      color: #721c24;
      border-left: 4px solid #dc3545;
    }

    .alert-success {
      background: #d4edda;
      color: #155724;
      border-left: 4px solid #28a745;
    }

    .alert-info {
      background: #f8f9fa;
      border: 1px solid #dee2e6;
      color: #2c3e50;
      border-radius: 12px;
    }

    .alert-info strong {
      color: #dc3545;
    }

    .demo-credentials {
      margin-top: 20px;
      padding: 15px 20px;
      background: #f8f9fa;
      border-radius: 12px;
      border-left: 4px solid #dc3545;
      transition: all 0.3s;
    }

    .demo-credentials:hover {
      background: #f1f3f5;
      border-left-color: #f3961c;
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

    /* Responsive */
    @media (max-width: 576px) {
      .login-body {
        padding: 25px 20px;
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
        padding: 5px 0;
      }

      .btn-login {
        font-size: 0.95rem;
        padding: 12px;
      }

      #pageLoader .loader-coffee {
        font-size: 3rem;
      }

      #pageLoader .loader-spinner {
        width: 40px;
        height: 40px;
      }

      #pageLoader .loader-text {
        font-size: 0.9rem;
      }

      ::-webkit-scrollbar {
        width: 4px;
        height: 4px;
      }
    }

    @media (max-width: 400px) {
      .login-body {
        padding: 20px 15px;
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

      .login-body .form-control,
      .login-body .input-group-text,
      .toggle-password {
        padding: 10px 12px;
        font-size: 0.85rem;
      }

      .btn-login {
        font-size: 0.85rem;
        padding: 10px;
      }
    }

    /* Height-based responsive for very short screens */
    @media (max-height: 700px) {
      .login-header {
        padding: 20px 30px;
      }

      .login-header .logo-icon {
        font-size: 2rem;
        margin-bottom: 5px;
      }

      .login-header h2 {
        font-size: 1.4rem;
      }

      .login-body {
        padding: 25px 30px;
      }

      .login-body .form-label {
        font-size: 0.75rem;
        margin-bottom: 4px;
      }

      .login-body .input-group-text,
      .login-body .form-control,
      .toggle-password {
        padding: 8px 12px;
        font-size: 0.85rem;
      }

      .btn-login {
        padding: 10px;
        font-size: 0.9rem;
      }

      .divider {
        margin: 15px 0;
      }

      .demo-credentials {
        margin-top: 12px;
        padding: 10px 15px;
      }
    }
  </style>
</head>

<body>
  <!-- Floating Coffee Beans Background -->
  <div class="floating-beans">
    <span>☕</span>
    <span>☕</span>
    <span>☕</span>
    <span>☕</span>
    <span>☕</span>
  </div>

  <!-- Page Loader Overlay -->
  <div id="pageLoader">
    <div class="loader-coffee">☕</div>
    <div class="loader-spinner"></div>
    <div class="loader-text">Loading Admin Panel</div>
    <div class="loader-dots">
      <span></span>
      <span></span>
      <span></span>
    </div>
  </div>

  <div class="container login-container">
    <div class="login-card">
      <div class="login-header">
        <span class="logo-icon">☕</span>
        <h2>Coffee <span>House</span></h2>
        <p class="mb-0 mt-1" style="font-size:0.9rem; opacity:0.8;">Administrator Portal</p>
        <span class="badge mt-2">🔒 Admin Login</span>
        <div class="security-badge">
          <i class="fa fa-shield-alt me-1"></i>Secure Area
        </div>
      </div>
      <div class="login-body">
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

          <button type="submit" class="btn btn-login" id="loginBtn">
            <span class="btn-text"><i class="fa fa-user-shield me-2"></i>Login as Admin</span>
            <span class="btn-loader">
              <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
              Logging in...
            </span>
          </button>
        </form>

        <div class="divider">
          <span>or</span>
        </div>

        <a href="../index.php" class="btn btn-outline-secondary w-100">
          <i class="fa fa-arrow-left me-2"></i>Back to Home
        </a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // Toggle password visibility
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

      // Enter key support
      document.getElementById('loginForm').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          this.submit();
        }
      });

      // Form submission - Show loader
      const loginForm = document.getElementById('loginForm');
      const loginBtn = document.getElementById('loginBtn');
      const pageLoader = document.getElementById('pageLoader');

      loginForm.addEventListener('submit', function (e) {
        // Validate form
        const login = this.querySelector('input[name="login"]').value.trim();
        const password = this.querySelector('input[name="password"]').value.trim();

        if (!login || !password) {
          e.preventDefault();
          return;
        }

        // Show button loader
        loginBtn.classList.add('loading');
        loginBtn.disabled = true;

        // Show page overlay loader after 300ms (if login takes longer)
        let loaderTimeout = setTimeout(function () {
          pageLoader.classList.add('active');
        }, 300);

        // Remove loader timeout if form submission completes
        // The page will redirect, so we don't need to remove it manually
      });

      // If there are any errors, remove loading state
      <?php if ($error): ?>
        loginBtn.classList.remove('loading');
        loginBtn.disabled = false;
        pageLoader.classList.remove('active');
      <?php endif; ?>

      // If logout success, show message and hide any loader
      <?php if ($success): ?>
        pageLoader.classList.remove('active');
      <?php endif; ?>
    });

    // Show page loader on page load if coming from logout or redirect
    document.addEventListener('DOMContentLoaded', function () {
      const pageLoader = document.getElementById('pageLoader');
      // Hide loader after page is fully loaded
      window.addEventListener('load', function () {
        setTimeout(function () {
          pageLoader.classList.remove('active');
        }, 500);
      });
    });
  </script>
</body>

</html>