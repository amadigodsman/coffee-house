<?php
include './config/db.php';
include './config/functions.php';

if (!isset($_SESSION['last_order_id'])) {
    header('Location: index.php');
    exit;
}

$order_id = $_SESSION['last_order_id'];
$order_number = $_SESSION['last_order_number'];

// Get order details
$order = $conn->query("SELECT * FROM orders WHERE id = $order_id")->fetch_assoc();
$items = $conn->query("SELECT * FROM order_items WHERE order_id = $order_id");

// Clear session variables
unset($_SESSION['last_order_id']);
unset($_SESSION['last_order_number']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Successful - Coffee House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="./css/order_success.css">

</head>
<body>
    <div class="container">
        <div class="success-card text-center">
            <div class="success-icon">
                <i class="fa fa-check"></i>
            </div>
            
            <h2 class="mb-3">Order Successful!</h2>
            <p class="text-muted mb-4">Thank you for your order. We'll prepare your coffee right away!</p>
            
            <div class="order-details text-start">
                <h6 class="mb-3">Order Details</h6>
                <p class="mb-2"><strong>Order Number:</strong> <?= htmlspecialchars($order_number) ?></p>
                <p class="mb-2"><strong>Date:</strong> <?= date('F j, Y g:i A', strtotime($order['created_at'])) ?></p>
                <p class="mb-2"><strong>Total Amount:</strong> ₦<?= number_format($order['total_amount'], 2) ?></p>
                <p class="mb-2"><strong>Payment Method:</strong> <?= ucfirst($order['payment_method']) ?></p>
                <p class="mb-0"><strong>Delivery Address:</strong> <?= htmlspecialchars($order['customer_address']) ?></p>
            </div>
            
            <p class="mb-4">
                <i class="fa fa-envelope me-2 text-warning"></i>
                A confirmation email has been sent to <strong><?= htmlspecialchars($order['customer_email']) ?></strong>
            </p>
            
            <div class="d-flex gap-3 justify-content-center">
                <a href="user/orders.php" class="btn btn-outline-warning">
                    <i class="fa fa-list me-2"></i>View Orders
                </a>
                <a href="index.php" class="btn btn-home">
                    <i class="fa fa-home me-2"></i>Back to Home
                </a>
            </div>
        </div>
    </div>
</body>
</html>