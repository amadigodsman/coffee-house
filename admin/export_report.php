<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

$report_type = isset($_GET['type']) ? $_GET['type'] : 'sales';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $report_type . '_report_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Add report header
fputcsv($output, ['COFFEE HOUSE - ' . strtoupper($report_type) . ' REPORT']);
fputcsv($output, ['Period: ' . date('M d, Y', strtotime($start_date)) . ' to ' . date('M d, Y', strtotime($end_date))]);
fputcsv($output, ['Generated: ' . date('F j, Y g:i A')]);
fputcsv($output, []);

if ($report_type == 'sales') {
    // Sales Report
    fputcsv($output, ['SALES SUMMARY']);
    $summary = $conn->query("
        SELECT 
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as avg_order,
            COUNT(DISTINCT user_id) as unique_customers
        FROM orders 
        WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
        AND status = 'completed'
    ")->fetch_assoc();

    fputcsv($output, ['Total Revenue', '₦' . number_format($summary['total_revenue'] ?? 0, 2)]);
    fputcsv($output, ['Total Orders', $summary['total_orders'] ?? 0]);
    fputcsv($output, ['Average Order Value', '₦' . number_format($summary['avg_order'] ?? 0, 2)]);
    fputcsv($output, ['Unique Customers', $summary['unique_customers'] ?? 0]);
    fputcsv($output, []);

    // Daily Breakdown
    fputcsv($output, ['DAILY BREAKDOWN']);
    fputcsv($output, ['Date', 'Orders', 'Revenue (₦)', 'Average Order (₦)']);

    $daily = $conn->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as total_orders,
            SUM(total_amount) as revenue,
            AVG(total_amount) as avg_order_value
        FROM orders 
        WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
        AND status = 'completed'
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");

    while ($row = $daily->fetch_assoc()) {
        fputcsv($output, [
            date('Y-m-d', strtotime($row['date'])),
            $row['total_orders'],
            number_format($row['revenue'], 2),
            number_format($row['avg_order_value'], 2)
        ]);
    }

    // Add totals row
    fputcsv($output, []);
    fputcsv($output, ['TOTALS', $summary['total_orders'] ?? 0, number_format($summary['total_revenue'] ?? 0, 2), '']);

} elseif ($report_type == 'products') {
    // Product Report
    fputcsv($output, ['PRODUCT PERFORMANCE REPORT']);
    fputcsv($output, ['Product Name', 'Category', 'Unit Price (₦)', 'Units Sold', 'Total Revenue (₦)']);

    $products = $conn->query("
        SELECT 
            p.name,
            p.category,
            p.price,
            COALESCE(SUM(oi.quantity), 0) as total_sold,
            COALESCE(SUM(oi.quantity * oi.price), 0) as total_revenue
        FROM products p
        LEFT JOIN order_items oi ON p.id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.id 
            AND o.status = 'completed'
            AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
        GROUP BY p.id
        ORDER BY total_sold DESC
    ");

    while ($row = $products->fetch_assoc()) {
        fputcsv($output, [
            $row['name'],
            $row['category'],
            number_format($row['price'], 2),
            $row['total_sold'],
            number_format($row['total_revenue'], 2)
        ]);
    }

} elseif ($report_type == 'customers') {
    // Customer Report
    fputcsv($output, ['CUSTOMER PURCHASE HISTORY']);
    fputcsv($output, ['Customer Name', 'Username', 'Email', 'Phone', 'Total Orders', 'Total Spent (₦)', 'Last Order Date']);

    $customers = $conn->query("
        SELECT 
            u.full_name,
            u.username,
            u.email,
            u.phone,
            COUNT(DISTINCT o.id) as order_count,
            COALESCE(SUM(o.total_amount), 0) as total_spent,
            MAX(o.created_at) as last_order
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id 
            AND o.status = 'completed'
            AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
        WHERE u.role = 'user'
        GROUP BY u.id
        HAVING order_count > 0
        ORDER BY total_spent DESC
    ");

    while ($row = $customers->fetch_assoc()) {
        fputcsv($output, [
            $row['full_name'] ?: $row['username'],
            $row['username'],
            $row['email'],
            $row['phone'] ?: 'N/A',
            $row['order_count'],
            number_format($row['total_spent'], 2),
            $row['last_order'] ? date('Y-m-d', strtotime($row['last_order'])) : 'N/A'
        ]);
    }

} elseif ($report_type == 'categories') {
    // Category Report
    fputcsv($output, ['CATEGORY ANALYSIS']);
    fputcsv($output, ['Category', 'Total Products', 'Items Sold', 'Total Revenue (₦)']);

    $categories = $conn->query("
        SELECT 
            p.category,
            COUNT(DISTINCT p.id) as product_count,
            COALESCE(SUM(oi.quantity), 0) as items_sold,
            COALESCE(SUM(oi.quantity * oi.price), 0) as revenue
        FROM products p
        LEFT JOIN order_items oi ON p.id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.id 
            AND o.status = 'completed'
            AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
        GROUP BY p.category
        ORDER BY revenue DESC
    ");

    while ($row = $categories->fetch_assoc()) {
        fputcsv($output, [
            $row['category'],
            $row['product_count'],
            $row['items_sold'],
            number_format($row['revenue'], 2)
        ]);
    }
} elseif ($report_type == 'orders') {
    // Detailed Orders Report
    fputcsv($output, ['DETAILED ORDERS REPORT']);
    fputcsv($output, ['Order #', 'Date', 'Customer', 'Email', 'Phone', 'Items', 'Total (₦)', 'Payment Method', 'Status']);

    $orders = $conn->query("
        SELECT 
            o.order_number,
            o.created_at,
            o.customer_name,
            o.customer_email,
            o.customer_phone,
            o.total_amount,
            o.payment_method,
            o.status,
            (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) as items_count
        FROM orders o
        WHERE DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
        ORDER BY o.created_at DESC
    ");

    while ($row = $orders->fetch_assoc()) {
        fputcsv($output, [
            $row['order_number'],
            date('Y-m-d H:i', strtotime($row['created_at'])),
            $row['customer_name'] ?: 'Guest',
            $row['customer_email'] ?: 'N/A',
            $row['customer_phone'] ?: 'N/A',
            $row['items_count'] ?: 0,
            number_format($row['total_amount'], 2),
            ucfirst(str_replace('_', ' ', $row['payment_method'])),
            ucfirst($row['status'])
        ]);
    }
}

fclose($output);
exit;
?>