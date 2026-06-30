<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...

$response = ['success' => false, 'message' => 'Invalid request'];

if (isset($_GET['id']) && isset($_GET['status'])) {
  $id = intval($_GET['id']);
  $status = mysqli_real_escape_string($conn, $_GET['status']);

  $allowed_statuses = ['pending', 'processing', 'completed', 'cancelled'];

  if (in_array($status, $allowed_statuses)) {
    // Get current status before update
    $current = $conn->query("SELECT status FROM orders WHERE id = $id")->fetch_assoc();
    $old_status = $current['status'] ?? '';

    // Update order status
    $conn->query("UPDATE orders SET status = '$status' WHERE id = $id");

    // If cancelled, restore stock
    if ($status == 'cancelled' && $old_status != 'cancelled') {
      $items = $conn->query("SELECT product_id, quantity FROM order_items WHERE order_id = $id");
      while ($item = $items->fetch_assoc()) {
        if ($item['product_id'] > 0) {
          $conn->query("UPDATE products SET stock = stock + {$item['quantity']} WHERE id = {$item['product_id']}");
        }
      }
    }

    // If order is completed, reduce stock if not already reduced
    if ($status == 'completed' && $old_status != 'completed' && $old_status != 'processing') {
      $items = $conn->query("SELECT product_id, quantity FROM order_items WHERE order_id = $id");
      while ($item = $items->fetch_assoc()) {
        if ($item['product_id'] > 0) {
          $conn->query("UPDATE products SET stock = stock - {$item['quantity']} WHERE id = {$item['product_id']} AND stock >= {$item['quantity']}");
        }
      }
    }

    // Log the status change (optional - if you have a logs table)
    // $conn->query("INSERT INTO order_logs (order_id, old_status, new_status, changed_by, changed_at) VALUES ($id, '$old_status', '$status', {$_SESSION['user_id']}, NOW())");

    $response = ['success' => true, 'message' => 'Order status updated successfully!'];
  } else {
    $response = ['success' => false, 'message' => 'Invalid status value.'];
  }
} else {
  $response = ['success' => false, 'message' => 'Missing order ID or status.'];
}

// If AJAX request, return JSON
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
  header('Content-Type: application/json');
  echo json_encode($response);
  exit;
}

// Regular redirect
if ($response['success']) {
  header('Location: manage_orders.php?msg=updated');
} else {
  header('Location: manage_orders.php?msg=error');
}
exit;
?>