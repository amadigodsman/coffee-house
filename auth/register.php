<?php
// User Registration - /cofee/auth/register.php
require_once '../config/db.php';
require_once '../config/functions.php';

// If user is already logged in, redirect to index
if (validateSession($conn)) {
    redirectBasedOnRole($_SESSION['role']);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = 'Username or email already exists. Please try again.';
            } else {
                $stmt->close();
                // Hash password and insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role, is_active, created_at) VALUES (?, ?, ?, ?, ?, 'user', 1, NOW())");
                if ($stmt) {
                    $stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $phone);
                    if ($stmt->execute()) {
                        $success = 'Registration successful! Please login.';
                        // Clear form
                        $_POST = array();
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                    $stmt->close();
                } else {
                    $error = 'Database error. Please try again.';
                }
            }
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
    <title>Register - Coffee House</title>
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

        /* ============================================
           BACKGROUND ANIMATION
           ============================================ */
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
           REGISTER CONTAINER
           ============================================ */
        .register-container {
            max-width: 520px;
            width: 100%;
            position: relative;
            z-index: 1;
        }

        .register-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 24px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .register-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.5);
        }

        /* ============================================
           HEADER
           ============================================ */
        .register-header {
            background: linear-gradient(135deg, #1a1a2e 0%, #2c3e50 100%);
            color: white;
            padding: 35px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .register-header::after {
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

        .register-header .logo-icon {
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

        .register-header h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            letter-spacing: 1px;
        }

        .register-header h2 span {
            color: #28a745;
        }

        .register-header p {
            opacity: 0.8;
            font-size: 0.95rem;
            margin-bottom: 0;
        }

        /* ============================================
           BODY
           ============================================ */
        .register-body {
            padding: 40px;
            max-height: 70vh;
            overflow-y: auto;
        }

        /* Scrollbar inside body */
        .register-body::-webkit-scrollbar {
            width: 5px;
        }

        .register-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .register-body::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #28a745, #20c997);
            border-radius: 10px;
        }

        .register-body::-webkit-scrollbar-thumb:hover {
            background: #1e7e34;
        }

        .register-body .form-label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.85rem;
            margin-bottom: 6px;
        }

        .register-body .form-label .required {
            color: #dc3545;
            margin-left: 2px;
        }

        .register-body .input-group {
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
            background: white;
        }

        .register-body .input-group:focus-within {
            border-color: #28a745;
            box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.1);
        }

        .register-body .input-group-text {
            background: #f8f9fa;
            border: none;
            border-right: 1px solid #e9ecef;
            padding: 12px 15px;
            color: #6c757d;
            font-size: 0.95rem;
        }

        .register-body .form-control {
            border: none;
            padding: 12px 15px;
            font-size: 0.95rem;
            background: white;
            transition: all 0.3s;
        }

        .register-body .form-control:focus {
            box-shadow: none;
            outline: none;
            background: white;
        }

        .register-body .form-control::placeholder {
            color: #adb5bd;
            font-size: 0.85rem;
        }

        .register-body .form-control:disabled {
            background: #e9ecef;
            cursor: not-allowed;
        }

        .register-body .text-muted {
            font-size: 0.75rem;
            margin-top: 4px;
            color: #6c757d !important;
        }

        .register-body .text-muted i {
            color: #28a745;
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
        .btn-register {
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
            margin-top: 5px;
        }

        .btn-register::after {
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

        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(40, 167, 69, 0.4);
            color: white;
        }

        .btn-register:hover::after {
            opacity: 1;
        }

        .btn-register:active {
            transform: translateY(0);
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
           LINKS
           ============================================ */
        .text-success {
            color: #28a745 !important;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .text-success:hover {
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

        .alert .btn-close {
            margin-left: auto;
        }

        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 576px) {
            .register-body {
                padding: 25px 20px;
                max-height: 75vh;
            }

            .register-header {
                padding: 25px 20px;
            }

            .register-header .logo-icon {
                font-size: 2.5rem;
            }

            .register-header h2 {
                font-size: 1.4rem;
            }

            .register-container {
                max-width: 100%;
            }

            .btn-register {
                font-size: 0.95rem;
                padding: 12px;
            }

            .register-body .input-group-text {
                padding: 10px 12px;
                font-size: 0.85rem;
            }

            .register-body .form-control {
                padding: 10px 12px;
                font-size: 0.9rem;
            }

            .register-body .form-label {
                font-size: 0.8rem;
            }

            ::-webkit-scrollbar {
                width: 4px;
            }
        }

        @media (max-width: 400px) {
            .register-body {
                padding: 15px;
                max-height: 80vh;
            }

            .register-header {
                padding: 20px 15px;
            }

            .register-header .logo-icon {
                font-size: 2rem;
            }

            .register-header h2 {
                font-size: 1.2rem;
            }

            .register-header p {
                font-size: 0.8rem;
            }

            .btn-register {
                font-size: 0.85rem;
                padding: 10px;
            }

            .register-body .input-group-text {
                padding: 8px 10px;
                font-size: 0.8rem;
            }

            .register-body .form-control {
                padding: 8px 10px;
                font-size: 0.85rem;
            }

            .alert {
                font-size: 0.8rem;
                padding: 10px 15px;
            }
        }

        /* ============================================
           SUCCESS STATE
           ============================================ */
        .success-state .btn-register {
            display: none;
        }
    </style>
</head>

<body>
    <div class="container register-container">
        <div class="register-card">
            <div class="register-header">
                <span class="logo-icon">☕</span>
                <h2>Coffee <span>House</span></h2>
                <p>Create Your Account</p>
            </div>
            <div class="register-body">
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
                    <div class="text-center mt-4">
                        <a href="login.php" class="btn btn-success">
                            <i class="fa fa-sign-in me-2"></i>Go to Login
                        </a>
                        <a href="../index.php" class="btn btn-outline-secondary w-100 mt-3">
                            <i class="fa fa-home me-2"></i>Back to Home
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <input type="text" name="full_name" class="form-control"
                                    value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                                    placeholder="Enter your full name">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-user-tag"></i></span>
                                <input type="text" name="username" class="form-control" required
                                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                    placeholder="Choose a username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control" required
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="Enter your email">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                <input type="tel" name="phone" class="form-control"
                                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="Enter phone number">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                <input type="password" name="password" id="password" class="form-control" required
                                    placeholder="Enter password (min 6 characters)">
                                <button class="btn btn-outline-secondary toggle-password" type="button">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                            <small class="text-muted"><i class="fa fa-info-circle me-1"></i>Password must be at least 6
                                characters long.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm Password <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control"
                                    required placeholder="Confirm your password">
                                <button class="btn btn-outline-secondary toggle-password-confirm" type="button">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-register">
                            <i class="fa fa-user-plus me-2"></i>Create Account
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <p class="mb-2">Already have an account?
                            <a href="login.php" class="text-success">Login here</a>
                        </p>
                        <a href="../index.php" class="btn btn-outline-secondary w-100">
                            <i class="fa fa-arrow-left me-2"></i>Back to Home
                        </a>
                    </div>
                <?php endif; ?>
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

        document.querySelector('.toggle-password-confirm').addEventListener('click', function () {
            const input = document.getElementById('confirm_password');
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
        document.querySelector('form').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.submit();
            }
        });

        // ============================================
        // REAL-TIME PASSWORD STRENGTH INDICATOR (OPTIONAL)
        // ============================================
        const passwordInput = document.getElementById('password');
        if (passwordInput) {
            passwordInput.addEventListener('input', function () {
                const val = this.value;
                const strengthText = document.querySelector('.password-strength');
                // You can implement password strength logic here if needed
            });
        }
    </script>
</body>

</html>