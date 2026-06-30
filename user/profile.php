<?php
// User Profile - /cofee/user/profile.php
require_once '../config/db.php';
require_once '../config/functions.php';

// Check if user is logged in using the new function
requireLogin($conn);

$user_id = $_SESSION['user_id'];
$user = getUserById($conn, $user_id);

$message = '';
$error = '';

// Handle profile update
if (isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if (empty($full_name)) {
        $error = 'Full name is required.';
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $full_name, $phone, $address, $user_id);

        if ($stmt->execute()) {
            $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fa fa-check-circle me-2"></i>Profile updated successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            $user = getUserById($conn, $user_id);
        } else {
            $error = 'Error updating profile.';
        }
        $stmt->close();
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill in all password fields.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error = 'Current password is incorrect.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fa fa-check-circle me-2"></i>Password changed successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        } else {
            $error = 'Failed to change password.';
        }
        $stmt->close();
    }
}

if ($error) {
    $message = '<div class="alert alert-danger alert-dismissible fade show"><i class="fa fa-exclamation-circle me-2"></i>' . $error . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>My Profile - Coffee House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
            padding-bottom: 80px;
        }

        .desktop-nav {
            background: #2c3e50 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 10px 0;
        }

        .desktop-nav .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }

        .profile-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .profile-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 15px;
        }

        .profile-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }

        .btn-save {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 10px 30px;
            border: none;
            border-radius: 25px;
            transition: 0.3s;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(40, 167, 69, 0.4);
            color: white;
        }

        .nav-tabs .nav-link {
            color: #2c3e50;
            font-weight: 500;
        }

        .nav-tabs .nav-link.active {
            color: #28a745;
            border-color: #28a745;
        }

        .status-badge {
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .mobile-top-nav,
        .mobile-bottom-nav,
        .mobile-sidebar {
            display: none;
        }

        .scroll-top {
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #28a745;
            color: white;
            border: none;
            font-size: 1.2rem;
            opacity: 0;
            transition: opacity 0.3s;
            z-index: 999;
        }

        .scroll-top.active {
            opacity: 1;
        }

        @media (max-width: 768px) {
            .desktop-nav {
                display: none !important;
            }

            .mobile-top-nav,
            .mobile-bottom-nav,
            .mobile-sidebar {
                display: block;
            }

            .profile-container {
                margin-top: 70px;
            }
        }

        .mobile-top-nav {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #2c3e50;
            padding: 12px 20px;
            z-index: 1000;
        }

        .mobile-top-nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .mobile-brand {
            color: white;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .mobile-brand i {
            margin-right: 10px;
        }

        .mobile-menu-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
        }

        .mobile-bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            padding: 8px 0;
        }

        .mobile-bottom-nav-container {
            display: flex;
            justify-content: space-around;
            align-items: center;
        }

        .mobile-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.7rem;
            padding: 5px 10px;
            position: relative;
            background: none;
            border: none;
        }

        .mobile-nav-item i {
            font-size: 1.2rem;
            margin-bottom: 2px;
        }

        .mobile-nav-item.active {
            color: #28a745;
        }

        .mobile-nav-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.6rem;
            min-width: 18px;
            text-align: center;
        }

        .mobile-sidebar {
            display: none;
            position: fixed;
            top: 0;
            left: -300px;
            width: 280px;
            height: 100%;
            background: #2c3e50;
            z-index: 1001;
            transition: left 0.3s ease;
            padding: 20px;
            overflow-y: auto;
        }

        .mobile-sidebar.active {
            left: 0;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .sidebar-overlay.active {
            display: block;
        }

        .mobile-sidebar-header {
            color: white;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
        }

        .mobile-sidebar-close {
            position: absolute;
            top: 0;
            right: 0;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
        }

        .mobile-sidebar-menu {
            margin-top: 20px;
        }

        .mobile-sidebar-menu a {
            display: block;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: 0.3s;
        }

        .mobile-sidebar-menu a:hover,
        .mobile-sidebar-menu a.active {
            color: #ffc107;
        }

        .mobile-sidebar-menu a i {
            width: 25px;
        }

        .mobile-sidebar-footer {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
        }

        @media (max-width: 768px) {

            .mobile-top-nav,
            .mobile-bottom-nav,
            .mobile-sidebar {
                display: block;
            }
        }
    </style>
</head>

<body>

    <!-- Desktop Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top desktop-nav">
        <div class="container">
            <a class="navbar-brand logo-text" href="../index.php">
                <i class="fa fa-coffee me-2"></i>Coffee<span class="text-warning">House</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="../index.php#menu">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="../index.php#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="../index.php#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="../index.php#contact">Contact</a></li>
                </ul>
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-warning fw-bold" href="#" data-bs-toggle="dropdown">
                            <i class="fa fa-user-circle me-1"></i>
                            <?= htmlspecialchars($_SESSION['username']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                                <li><a class="dropdown-item" href="../admin/admin_dashboard.php">
                                        <i class="fa fa-lock me-2 text-danger"></i>Admin Panel
                                    </a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                            <?php endif; ?>
                            <li><a class="dropdown-item active" href="profile.php">
                                    <i class="fa fa-user me-2"></i>My Profile
                                </a></li>
                            <li><a class="dropdown-item" href="orders.php">
                                    <i class="fa fa-shopping-bag me-2"></i>My Orders
                                </a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="../auth/logout.php">
                                    <i class="fa fa-sign-out me-2"></i>Logout
                                </a></li>
                        </ul>
                    </li>
                    <li class="nav-item ms-3">
                        <button id="theme-toggle" class="btn btn-outline-light btn-sm rounded-circle"
                            style="width:38px;height:38px;">
                            <i class="fa fa-moon"></i>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Mobile Top Navigation -->
    <div class="mobile-top-nav">
        <div class="mobile-top-nav-content">
            <a href="../index.php" class="mobile-brand"><i class="fa fa-coffee"></i>Coffee House</a>
            <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fa fa-bars"></i></button>
        </div>
    </div>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Mobile Sidebar -->
    <div class="mobile-sidebar" id="mobileSidebar">
        <div class="mobile-sidebar-header">
            <h4 class="mb-0"><i class="fa fa-coffee me-2"></i>Coffee House</h4>
            <p class="text-white-50 mb-0 mt-2 small">Premium Brews & Pastries</p>
            <button class="mobile-sidebar-close" id="mobileSidebarClose"><i class="fa fa-times"></i></button>
        </div>
        <div class="mobile-sidebar-menu">
            <a href="../index.php"><i class="fa fa-home"></i>Home</a>
            <a href="../index.php#menu"><i class="fa fa-mug-saucer"></i>Menu</a>
            <a href="profile.php" class="active"><i class="fa fa-user"></i>My Profile</a>
            <a href="orders.php"><i class="fa fa-shopping-bag"></i>My Orders</a>
            <?php if ($_SESSION['role'] == 'admin'): ?>
                <a href="../admin/admin_dashboard.php"><i class="fa fa-lock text-danger"></i>Admin Panel</a>
            <?php endif; ?>
        </div>
        <div class="mobile-sidebar-footer">
            <div class="d-grid gap-2">
                <button id="theme-toggle-mobile" class="btn btn-outline-secondary"><i class="fa fa-moon me-2"></i>Toggle
                    Theme</button>
                <a href="../auth/logout.php" class="btn btn-danger"><i class="fa fa-sign-out me-2"></i>Logout</a>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav">
        <div class="mobile-bottom-nav-container">
            <a href="../index.php" class="mobile-nav-item"><i class="fa fa-home"></i><span>Home</span></a>
            <a href="../index.php#menu" class="mobile-nav-item"><i class="fa fa-mug-saucer"></i><span>Menu</span></a>
            <a href="../index.php" class="mobile-nav-item"><i class="fa fa-shopping-cart"></i><span>Cart</span><span
                    class="mobile-nav-badge cart-count">0</span></a>
            <a href="profile.php" class="mobile-nav-item active"><i class="fa fa-user"></i><span>Profile</span></a>
            <a href="orders.php" class="mobile-nav-item"><i class="fa fa-list"></i><span>Orders</span></a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="profile-container">
        <div class="profile-header">
            <div class="profile-avatar"><i class="fa fa-user"></i></div>
            <h3><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h3>
            <p class="mb-0"><i class="fa fa-envelope me-2"></i><?= htmlspecialchars($user['email']) ?></p>
        </div>

        <div class="profile-content">
            <?= $message ?>

            <ul class="nav nav-tabs mb-4" id="profileTabs">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#profile">Profile</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#security">Security</a></li>
            </ul>

            <div class="tab-content">
                <!-- Profile Tab -->
                <div class="tab-pane fade show active" id="profile">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control"
                                    value="<?= htmlspecialchars($user['username']) ?>" readonly disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>"
                                    readonly disabled>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control"
                                value="<?= htmlspecialchars($user['full_name']) ?>" placeholder="Enter your full name">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control"
                                    value="<?= htmlspecialchars($user['phone']) ?>" placeholder="Enter phone number">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Delivery Address</label>
                                <textarea name="address" class="form-control" rows="2"
                                    placeholder="Enter delivery address"><?= htmlspecialchars($user['address']) ?></textarea>
                            </div>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-save"><i
                                class="fa fa-save me-2"></i>Save Changes</button>
                    </form>
                </div>

                <!-- Security Tab -->
                <div class="tab-pane fade" id="security">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                <input type="password" name="current_password" class="form-control" required
                                    placeholder="Enter current password">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-key"></i></span>
                                <input type="password" name="new_password" class="form-control" required minlength="6"
                                    placeholder="Enter new password">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-check"></i></span>
                                <input type="password" name="confirm_password" class="form-control" required
                                    placeholder="Confirm new password">
                            </div>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-save"><i
                                class="fa fa-key me-2"></i>Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll to Top Button -->
    <button class="scroll-top" id="scrollTop"><i class="fa fa-arrow-up"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile Sidebar
        const mobileSidebar = document.getElementById('mobileSidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileSidebarClose = document.getElementById('mobileSidebarClose');

        function openSidebar() { mobileSidebar.classList.add('active'); sidebarOverlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
        function closeSidebarFunc() { mobileSidebar.classList.remove('active'); sidebarOverlay.classList.remove('active'); document.body.style.overflow = ''; }

        mobileMenuBtn?.addEventListener('click', openSidebar);
        mobileSidebarClose?.addEventListener('click', closeSidebarFunc);
        sidebarOverlay?.addEventListener('click', closeSidebarFunc);

        document.querySelectorAll('.mobile-sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => { setTimeout(closeSidebarFunc, 150); });
        });

        // Theme Toggle
        const themeToggle = document.getElementById("theme-toggle");
        const themeToggleMobile = document.getElementById("theme-toggle-mobile");
        const html = document.documentElement;
        const savedTheme = localStorage.getItem('theme') || 'light';
        html.setAttribute('data-bs-theme', savedTheme);
        updateThemeIcon(savedTheme);

        function updateThemeIcon(theme) {
            const icon = theme === 'light' ? 'fa-moon' : 'fa-sun';
            if (themeToggle) themeToggle.innerHTML = `<i class="fa ${icon}"></i>`;
            if (themeToggleMobile) themeToggleMobile.innerHTML = `<i class="fa ${icon} me-2"></i>Toggle Theme`;
        }

        function toggleTheme() {
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        }
        themeToggle?.addEventListener('click', toggleTheme);
        themeToggleMobile?.addEventListener('click', toggleTheme);

        // Scroll to Top
        const scrollTop = document.getElementById('scrollTop');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) scrollTop.classList.add('active');
            else scrollTop.classList.remove('active');
        });
        scrollTop.addEventListener('click', () => { window.scrollTo({ top: 0, behavior: 'smooth' }); });

        // Cart count
        function updateCartCount() {
            const cart = JSON.parse(localStorage.getItem('coffeeCart')) || [];
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            document.querySelectorAll('.cart-count').forEach(el => { el.textContent = totalItems; });
        }
        updateCartCount();
        window.addEventListener('storage', (e) => { if (e.key === 'coffeeCart') updateCartCount(); });
    </script>
</body>

</html>