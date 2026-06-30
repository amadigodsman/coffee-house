<?php
// Forgot Password - /cofee/auth/forgot_password.php
require_once '../config/db.php';
require_once '../config/functions.php';

// If user is already logged in, redirect to index
if (validateSession($conn)) {
    redirectBasedOnRole($_SESSION['role']);
}

$error = '';
$success = '';
$email_sent = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Save token to database
                $stmt2 = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
                if ($stmt2) {
                    $stmt2->bind_param("ssi", $token, $expires_at, $user['id']);
                    $stmt2->execute();
                    $stmt2->close();
                    
                    // In a real application, send email here
                    // For demo purposes, we'll just show a success message
                    $success = 'A password reset link has been sent to your email address.';
                    $email_sent = true;
                    
                    // Clear form
                    $_POST = array();
                } else {
                    $error = 'Database error. Please try again.';
                }
            } else {
                // Don't reveal if email exists or not for security
                $success = 'If an account exists with this email, a password reset link has been sent.';
                $email_sent = true;
            }
            $stmt->close();
        } else {
            $error = 'Database error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Coffee House</title>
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
           SCROLLBAR STYLING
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
           FORGOT PASSWORD CONTAINER
           ============================================ */
        .forgot-container {
            max-width: 450px;
            width: 100%;
            position: relative;
            z-index: 1;
        }

        .forgot-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 24px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .forgot-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.5);
        }

        /* ============================================
           HEADER
           ============================================ */
        .forgot-header {
            background: linear-gradient(135deg, #1a1a2e 0%, #2c3e50 100%);
            color: white;
            padding: 35px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .forgot-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #f3961c, #e67e22, #f3961c);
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

        .forgot-header .logo-icon {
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

        .forgot-header h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            letter-spacing: 1px;
        }

        .forgot-header h2 span {
            color: #f3961c;
        }

        .forgot-header p {
            opacity: 0.8;
            font-size: 0.95rem;
        }

        .forgot-header .badge {
            font-size: 0.7rem;
            padding: 6px 18px;
            background: #f3961c !important;
            border-radius: 20px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* ============================================
           BODY
           ============================================ */
        .forgot-body {
            padding: 40px;
            max-height: 65vh;
            overflow-y: auto;
        }

        /* Scrollbar inside body */
        .forgot-body::-webkit-scrollbar {
            width: 5px;
        }

        .forgot-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .forgot-body::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #f3961c, #e67e22);
            border-radius: 10px;
        }

        .forgot-body::-webkit-scrollbar-thumb:hover {
            background: #d35400;
        }

        .forgot-body .form-label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.85rem;
            margin-bottom: 6px;
        }

        .forgot-body .form-label .required {
            color: #dc3545;
        }

        .forgot-body .input-group {
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
            background: white;
        }

        .forgot-body .input-group:focus-within {
            border-color: #f3961c;
            box-shadow: 0 0 0 4px rgba(243, 150, 28, 0.15);
        }

        .forgot-body .input-group-text {
            background: #f8f9fa;
            border: none;
            border-right: 1px solid #e9ecef;
            padding: 12px 15px;
            color: #6c757d;
        }

        .forgot-body .form-control {
            border: none;
            padding: 12px 15px;
            font-size: 0.95rem;
            background: white;
        }

        .forgot-body .form-control:focus {
            box-shadow: none;
            outline: none;
        }

        .forgot-body .form-control::placeholder {
            color: #adb5bd;
            font-size: 0.85rem;
        }

        /* ============================================
           BUTTONS
       ============================================ */
        .btn-reset {
            background: linear-gradient(135deg, #f3961c 0%, #e67e22 100%);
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

        .btn-reset::after {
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

        .btn-reset:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(243, 150, 28, 0.4);
            color: white;
        }

        .btn-reset:hover::after {
            opacity: 1;
        }

        .btn-reset:active {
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

        .btn-success {
            border-radius: 12px;
            padding: 10px 30px;
            font-weight: 600;
            transition: all 0.3s;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
            color: white;
        }

        /* ============================================
           LINKS
       ============================================ */
        .text-warning-custom {
            color: #f3961c !important;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
        }

        .text-warning-custom:hover {
            color: #e67e22 !important;
            text-decoration: underline;
        }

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

        .alert-info {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }

        .alert .btn-close {
            margin-left: auto;
        }

        /* ============================================
           ICON ANIMATION
       ============================================ */
        .envelope-icon {
            font-size: 3.5rem;
            color: #f3961c;
            margin-bottom: 15px;
            display: block;
            animation: bounce 2s ease-in-out infinite;
        }

        @keyframes bounce {
            0%,
            100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        /* ============================================
           RESPONSIVE
       ============================================ */
        @media (max-width: 576px) {
            .forgot-body {
                padding: 25px 20px;
                max-height: 70vh;
            }

            .forgot-header {
                padding: 25px 20px;
            }

            .forgot-header .logo-icon {
                font-size: 2.5rem;
            }

            .forgot-header h2 {
                font-size: 1.4rem;
            }

            .forgot-container {
                max-width: 100%;
            }

            .btn-reset {
                font-size: 0.95rem;
                padding: 12px;
            }

            ::-webkit-scrollbar {
                width: 4px;
            }

            .forgot-body::-webkit-scrollbar {
                width: 3px;
            }

            .envelope-icon {
                font-size: 2.8rem;
            }
        }

        @media (max-width: 400px) {
            .forgot-body {
                padding: 15px;
                max-height: 75vh;
            }

            .forgot-header {
                padding: 20px 15px;
            }

            .forgot-header .logo-icon {
                font-size: 2rem;
            }

            .forgot-header h2 {
                font-size: 1.2rem;
            }

            .forgot-header p {
                font-size: 0.8rem;
            }

            .btn-reset {
                font-size: 0.85rem;
                padding: 10px;
            }

            .alert {
                font-size: 0.8rem;
                padding: 10px 15px;
            }

            .envelope-icon {
                font-size: 2.2rem;
            }
        }
    </style>
</head>

<body>
    <div class="container forgot-container">
        <div class="forgot-card">
            <div class="forgot-header">
                <span class="logo-icon">☕</span>
                <h2>Coffee <span>House</span></h2>
                <p class="mb-0 mt-1">Reset Your Password</p>
                <span class="badge mt-2">🔐 Forgot Password</span>
            </div>
            <div class="forgot-body">
                <div class="text-center mb-4">
                    <i class="fa fa-envelope envelope-icon"></i>
                    <p class="text-muted small">Enter your email address and we'll send you a link to reset your password.</p>
                </div>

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
                    <?php if ($email_sent): ?>
                        <div class="text-center mt-3">
                            <a href="login.php" class="btn btn-success">
                                <i class="fa fa-sign-in me-2"></i>Back to Login
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!$email_sent): ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Email Address <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control" required
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                    placeholder="Enter your registered email">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-reset">
                            <i class="fa fa-paper-plane me-2"></i>Send Reset Link
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <p class="mb-2">
                            <a href="login.php" class="text-warning-custom">
                                <i class="fa fa-arrow-left me-1"></i>Back to Login
                            </a>
                        </p>
                        <p class="mb-0">Don't have an account?
                            <a href="register.php" class="text-success-custom fw-bold">Register here</a>
                        </p>
                        <a href="../index.php" class="btn btn-outline-secondary w-100 mt-3">
                            <i class="fa fa-home me-2"></i>Back to Home
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ============================================
        // AUTO-DISMISS ALERTS AFTER 5 SECONDS
        // ============================================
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

        // ============================================
        // ENTER KEY SUPPORT
        // ============================================
        document.querySelector('form')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.submit();
            }
        });
    </script>
</body>

</html>