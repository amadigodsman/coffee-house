<?php
include './config/db.php';
include './config/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

// Check if cart exists in session
if (!isset($_SESSION['checkout_cart']) || empty($_SESSION['checkout_cart'])) {
    header('Location: index.php');
    exit;
}

// Get form data
$user_id = $_SESSION['user_id'];
$customer_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
$customer_email = mysqli_real_escape_string($conn, $_POST['customer_email']);
$customer_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
$customer_address = mysqli_real_escape_string($conn, $_POST['customer_address']);
$payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
$special_instructions = mysqli_real_escape_string($conn, $_POST['special_instructions']);

$cart = $_SESSION['checkout_cart'];
$total = $_SESSION['cart_total'];

// Generate unique order number
$order_number = generateOrderNumber();

// Begin transaction
$conn->begin_transaction();

try {
    // Insert order
    $stmt = $conn->prepare("INSERT INTO orders (user_id, order_number, total_amount, customer_name, customer_email, customer_phone, customer_address, payment_method, special_instructions, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("isdssssss", $user_id, $order_number, $total, $customer_name, $customer_email, $customer_phone, $customer_address, $payment_method, $special_instructions);
    $stmt->execute();
    
    $order_id = $conn->insert_id;
    
    // Insert order items
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($cart as $item) {
        $product_id = $item['product_id'];
        $product_name = $item['name'];
        $quantity = $item['quantity'];
        $price = $item['verified_price'];
        
        $stmt->bind_param("iisid", $order_id, $product_id, $product_name, $quantity, $price);
        $stmt->execute();
        
        // Update stock
        $conn->query("UPDATE products SET stock = stock - $quantity WHERE id = $product_id");
    }
    
    // Commit transaction
    $conn->commit();
    
    // Clear cart from session
    unset($_SESSION['checkout_cart']);
    unset($_SESSION['cart_subtotal']);
    unset($_SESSION['cart_total']);
    unset($_SESSION['delivery_fee']);
    
    // Store order info for success page
    $_SESSION['last_order_id'] = $order_id;
    $_SESSION['last_order_number'] = $order_number;
    
    // Redirect to success page
    header('Location: order_success.php');
    exit;
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Redirect with error
    header('Location: checkout.php?error=order_failed');
    exit;
}
?>