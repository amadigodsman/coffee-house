<?php
// Admin Logout - /cofee/admin/admin_logout.php
require_once '../config/db.php';
require_once '../config/functions.php';

// Start session if needed
startSessionIfNeeded();

// Check if user is logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['session_token'])) {
  // Deactivate the session in database
  $stmt = $conn->prepare("UPDATE user_sessions SET is_active = 0 WHERE user_id = ? AND session_token = ?");
  if ($stmt) {
    $stmt->bind_param("is", $_SESSION['user_id'], $_SESSION['session_token']);
    $stmt->execute();
    $stmt->close();
  }

  // Clear all session variables
  $_SESSION = array();

  // Destroy the session cookie
  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
      session_name(),
      '',
      time() - 42000,
      $params["path"],
      $params["domain"],
      $params["secure"],
      $params["httponly"]
    );
  }

  // Clear remember me cookie
  if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
  }

  // Destroy the session
  session_destroy();
}

// Redirect to admin login page with loader
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logging Out - Coffee House</title>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <style>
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
      background: radial-gradient(ellipse at center, rgba(243, 150, 28, 0.05) 0%, transparent 70%);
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

    .logout-container {
      max-width: 450px;
      width: 100%;
      position: relative;
      z-index: 1;
      text-align: center;
    }

    .logout-card {
      background: rgba(255, 255, 255, 0.98);
      border-radius: 24px;
      padding: 50px 40px;
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(10px);
      transition: transform 0.3s ease;
    }

    .logout-card:hover {
      transform: translateY(-5px);
    }

    .logout-icon {
      font-size: 4rem;
      display: block;
      margin-bottom: 20px;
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

    .logout-title {
      font-family: 'Playfair Display', serif;
      font-weight: 700;
      color: #1a1a2e;
      font-size: 1.8rem;
      margin-bottom: 10px;
    }

    .logout-title span {
      color: #dc3545;
    }

    .logout-subtitle {
      color: #6c757d;
      font-size: 1rem;
      margin-bottom: 30px;
    }

    /* Loader Spinner */
    .loader-spinner-container {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 15px;
      margin: 30px 0;
    }

    .loader-spinner {
      width: 50px;
      height: 50px;
      border: 4px solid rgba(220, 53, 69, 0.1);
      border-top-color: #dc3545;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* Progress Bar */
    .progress-container {
      width: 100%;
      max-width: 300px;
      margin: 20px auto;
    }

    .progress-bar-track {
      width: 100%;
      height: 6px;
      background: #e9ecef;
      border-radius: 3px;
      overflow: hidden;
      position: relative;
    }

    .progress-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #dc3545, #f3961c, #dc3545);
      background-size: 200% 100%;
      border-radius: 3px;
      animation: progressShimmer 1.5s ease-in-out infinite;
      width: 0%;
      transition: width 0.5s ease;
    }

    @keyframes progressShimmer {

      0%,
      100% {
        background-position: -200% 0;
      }

      50% {
        background-position: 200% 0;
      }
    }

    .progress-text {
      color: #6c757d;
      font-size: 0.85rem;
      margin-top: 8px;
      font-weight: 500;
    }

    /* Status Messages */
    .status-message {
      color: #6c757d;
      font-size: 0.9rem;
      margin-top: 15px;
      opacity: 0.8;
    }

    .status-message .fa-check-circle {
      color: #28a745;
    }

    .status-message .fa-spinner {
      color: #dc3545;
    }

    /* Dots Animation */
    .loader-dots {
      display: flex;
      justify-content: center;
      gap: 8px;
      margin-top: 20px;
    }

    .loader-dots span {
      width: 10px;
      height: 10px;
      background: #dc3545;
      border-radius: 50%;
      animation: dotBounce 1.4s ease-in-out infinite both;
    }

    .loader-dots span:nth-child(1) {
      animation-delay: -0.32s;
    }

    .loader-dots span:nth-child(2) {
      animation-delay: -0.16s;
    }

    .loader-dots span:nth-child(3) {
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

    .back-link {
      display: inline-block;
      margin-top: 25px;
      color: #6c757d;
      text-decoration: none;
      font-size: 0.9rem;
      transition: all 0.3s;
    }

    .back-link:hover {
      color: #dc3545;
      text-decoration: none;
    }

    .back-link i {
      margin-right: 5px;
    }

    @media (max-width: 576px) {
      .logout-card {
        padding: 35px 25px;
      }

      .logout-icon {
        font-size: 3rem;
      }

      .logout-title {
        font-size: 1.4rem;
      }

      .logout-subtitle {
        font-size: 0.9rem;
      }

      .loader-spinner {
        width: 40px;
        height: 40px;
      }

      .loader-dots span {
        width: 8px;
        height: 8px;
      }
    }
  </style>
</head>

<body>
  <div class="logout-container">
    <div class="logout-card">
      <span class="logout-icon">☕</span>
      <h2 class="logout-title">Goodbye, <span>Admin</span></h2>
      <p class="logout-subtitle">You are being securely logged out...</p>

      <!-- Spinner -->
      <div class="loader-spinner-container">
        <div class="loader-spinner"></div>
      </div>

      <!-- Progress Bar -->
      <div class="progress-container">
        <div class="progress-bar-track">
          <div class="progress-bar-fill" id="progressFill"></div>
        </div>
        <p class="progress-text" id="progressText">Logging out...</p>
      </div>

      <!-- Status Messages -->
      <div id="statusMessages">
        <div class="status-message" id="status1">
          <i class="fa fa-spinner fa-spin me-2"></i>Deactivating session...
        </div>
        <div class="status-message" id="status2">
          <i class="fa fa-spinner fa-spin me-2"></i>Clearing session data...
        </div>
        <div class="status-message" id="status3">
          <i class="fa fa-spinner fa-spin me-2"></i>Redirecting to login...
        </div>
      </div>

      <!-- Dots -->
      <div class="loader-dots">
        <span></span>
        <span></span>
        <span></span>
      </div>

      <a href="supercofeeadmin10.php" class="back-link">
        <i class="fa fa-arrow-left"></i>Return to Login
      </a>
    </div>
  </div>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const progressFill = document.getElementById('progressFill');
      const progressText = document.getElementById('progressText');
      const status1 = document.getElementById('status1');
      const status2 = document.getElementById('status2');
      const status3 = document.getElementById('status3');
      let progress = 0;

      // Update status with success icons
      function updateStatus(element, text, success = true) {
        if (success) {
          element.innerHTML = `<i class="fa fa-check-circle me-2" style="color: #28a745;"></i>${text}`;
        } else {
          element.innerHTML = `<i class="fa fa-spinner fa-spin me-2"></i>${text}`;
        }
      }

      // Step 1: Deactivating session (0-33%)
      setTimeout(() => {
        progress = 33;
        progressFill.style.width = progress + '%';
        progressText.textContent = 'Deactivating session...';
        updateStatus(status1, 'Session deactivated successfully ✓', true);
        updateStatus(status2, 'Clearing session data...', false);
      }, 500);

      // Step 2: Clearing session data (33-66%)
      setTimeout(() => {
        progress = 66;
        progressFill.style.width = progress + '%';
        progressText.textContent = 'Clearing session data...';
        updateStatus(status2, 'Session data cleared ✓', true);
        updateStatus(status3, 'Redirecting to login...', false);
      }, 1500);

      // Step 3: Redirecting (66-100%)
      setTimeout(() => {
        progress = 90;
        progressFill.style.width = progress + '%';
        progressText.textContent = 'Redirecting...';
        updateStatus(status3, 'Redirecting to login...', false);
      }, 2500);

      // Step 4: Complete redirect
      setTimeout(() => {
        progress = 100;
        progressFill.style.width = progress + '%';
        progressText.textContent = 'Redirecting...';
        updateStatus(status3, 'Redirecting to login... ✓', true);

        // Add a small delay before redirect for visual completion
        setTimeout(() => {
          window.location.href = 'supercofeeadmin10.php?logged_out=1';
        }, 300);
      }, 3500);

      // Fallback redirect if JavaScript fails
      setTimeout(() => {
        window.location.href = 'supercofeeadmin10.php?logged_out=1';
      }, 5000);
    });
  </script>
</body>

</html>