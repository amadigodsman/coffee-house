<?php
// User Logout - /cofee/auth/logout.php
session_start();

// Store user role before clearing session
$user_role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect based on role
if ($user_role === 'admin') {
    // If somehow an admin uses this logout, redirect to admin login
    header('Location: ../admin/supercofeeadmin10.php?logged_out=1');
} else {
    // Regular user - redirect to index as before
    header('Location: ../index.php?logged_out=1');
}
exit;
?>