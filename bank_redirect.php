<?php
// Bank Redirect - /cofee/bank_redirect.php
require_once 'config/db.php';
require_once 'config/functions.php';

// Check if user is logged in
requireLogin($conn);

// Check if checkout data exists
if (!isset($_SESSION['checkout_data']) || !isset($_POST['bank_code'])) {
    header('Location: index.php');
    exit;
}

$checkout_data = $_SESSION['checkout_data'];
$bank_code = $_POST['bank_code'];
$bank_name = $_POST['bank_name'];
$order_reference = $_POST['order_reference'];

// Process the order (mark as processing since payment is being made)
$user_id = $_SESSION['user_id'];
$user = getUserById($conn, $user_id);
$cart_items = $checkout_data['cart_items'];
$total = $checkout_data['total'];
$customer_address = $checkout_data['customer_address'];
$customer_name = $checkout_data['customer_name'];
$customer_phone = $checkout_data['customer_phone'];
$payment_method = 'bank_transfer';

// Generate order number
$order_number = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("INSERT INTO orders (user_id, order_number, total_amount, status, customer_name, customer_email, customer_phone, customer_address, payment_method, created_at) VALUES (?, ?, ?, 'processing', ?, ?, ?, ?, ?, NOW())");
    if ($stmt) {
        $customer_email = $user['email'] ?? '';
        $stmt->bind_param("isdsssss", $user_id, $order_number, $total, $customer_name, $customer_email, $customer_phone, $customer_address, $payment_method);
        $stmt->execute();
        $order_id = $stmt->insert_id;
        $stmt->close();

        foreach ($cart_items as $item) {
            $product_name = $item['name'] ?? 'Product';
            $product_id = $item['id'] ?? 0;

            $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("iisid", $order_id, $product_id, $product_name, $item['quantity'], $item['price']);
                $stmt->execute();
                $stmt->close();

                if ($product_id > 0) {
                    $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                    if ($stmt) {
                        $stmt->bind_param("iii", $item['quantity'], $product_id, $item['quantity']);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }

        $conn->commit();
        
        // Clear session data
        unset($_SESSION['checkout_data']);
        unset($_SESSION['selected_bank']);
        
        // Store order info for bank redirect
        $_SESSION['bank_order_id'] = $order_id;
        $_SESSION['bank_order_number'] = $order_number;
        $_SESSION['bank_amount'] = $total;
        $_SESSION['bank_name'] = $bank_name;
        $_SESSION['bank_code'] = $bank_code;

        // Redirect to the bank's payment page (simulated)
        header("Location: bank_success.php?order_id=" . $order_id);
        exit;
    }
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['checkout_error'] = 'Failed to process payment. Please try again.';
    header('Location: checkout.php');
    exit;
}
?>