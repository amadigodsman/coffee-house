<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$sql = "SELECT o.*, u.username, u.email as user_email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE 1=1";

if ($status) {
    $sql .= " AND o.status = '" . $conn->real_escape_string($status) . "'";
}

if ($date) {
    $sql .= " AND DATE(o.created_at) = '" . $conn->real_escape_string($date) . "'";
}

if ($search) {
    $sql .= " AND (o.order_number LIKE '%" . $conn->real_escape_string($search) . "%' 
              OR o.customer_name LIKE '%" . $conn->real_escape_string($search) . "%'
              OR o.customer_email LIKE '%" . $conn->real_escape_string($search) . "%')";
}

$sql .= " ORDER BY o.created_at DESC";

$orders = $conn->query($sql);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=orders_export_' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Add headers with styling
fputcsv($output, [
    'Order Number',
    'Date',
    'Customer Name',
    'Email',
    'Phone',
    'Address',
    'Payment Method',
    'Items Count',
    'Total Amount (₦)',
    'Status'
]);

// Add data
while ($order = $orders->fetch_assoc()) {
    // Get items count
    $items_count = $conn->query("SELECT SUM(quantity) as total FROM order_items WHERE order_id = " . $order['id'])->fetch_assoc()['total'];

    // Get items list (optional - uncomment if needed)
    // $items_list = $conn->query("SELECT product_name, quantity, price FROM order_items WHERE order_id = " . $order['id']);
    // $items_str = '';
    // while($item = $items_list->fetch_assoc()) {
    //     $items_str .= $item['product_name'] . ' (x' . $item['quantity'] . ') ';
    // }

    fputcsv($output, [
        $order['order_number'],
        date('Y-m-d H:i:s', strtotime($order['created_at'])),
        $order['customer_name'] ?: ($order['username'] ?: 'Guest'),
        $order['customer_email'] ?: $order['user_email'],
        $order['customer_phone'] ?: 'N/A',
        $order['customer_address'] ?: 'N/A',
        ucfirst(str_replace('_', ' ', $order['payment_method'])),
        $items_count ?: 0,
        number_format($order['total_amount'], 2),
        ucfirst($order['status'])
    ]);
}

fclose($output);
exit;
?>