<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

// Get filter parameters
$role = isset($_GET['role']) ? $_GET['role'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$sql = "SELECT * FROM users WHERE 1=1";
if ($role) {
    $sql .= " AND role = '" . $conn->real_escape_string($role) . "'";
}
if ($search) {
    $sql .= " AND (username LIKE '%" . $conn->real_escape_string($search) . "%' 
              OR email LIKE '%" . $conn->real_escape_string($search) . "%'
              OR full_name LIKE '%" . $conn->real_escape_string($search) . "%'
              OR phone LIKE '%" . $conn->real_escape_string($search) . "%')";
}
$sql .= " ORDER BY created_at DESC";

$users = $conn->query($sql);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=users_export_' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Add report header
fputcsv($output, ['COFFEE HOUSE - USER EXPORT']);
fputcsv($output, ['Generated: ' . date('F j, Y g:i A')]);
fputcsv($output, []);

// Add headers
fputcsv($output, [
    'ID',
    'Username',
    'Email',
    'Full Name',
    'Phone',
    'Address',
    'Role',
    'Status',
    'Orders Count',
    'Total Spent (₦)',
    'Joined Date',
    'Last Login'
]);

// Add data
while ($user = $users->fetch_assoc()) {
    // Get order statistics
    $order_count = $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = " . $user['id'])->fetch_assoc()['count'] ?? 0;
    $total_spent = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE user_id = " . $user['id'] . " AND status = 'completed'")->fetch_assoc()['total'] ?? 0;

    fputcsv($output, [
        $user['id'],
        $user['username'],
        $user['email'],
        $user['full_name'] ?: 'N/A',
        $user['phone'] ?: 'N/A',
        $user['address'] ?: 'N/A',
        ucfirst($user['role']),
        $user['is_active'] == 1 ? 'Active' : 'Inactive',
        $order_count,
        number_format($total_spent, 2),
        date('Y-m-d H:i', strtotime($user['created_at'])),
        $user['last_login'] ? date('Y-m-d H:i', strtotime($user['last_login'])) : 'Never'
    ]);
}

fclose($output);
exit;
?>