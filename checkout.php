<?php
// Checkout - /cofee/checkout.php
require_once 'config/db.php';
require_once 'config/functions.php';

// Check if user is logged in using the new function
requireLogin($conn);

// Prevent admin from accessing checkout
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location: admin/admin_dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getUserById($conn, $user_id);

$error = '';
$success = '';
$order_number = '';

// Get cart data from POST or session
$cart_data = isset($_POST['cart_data']) ? $_POST['cart_data'] : '[]';
$cart_items = json_decode($cart_data, true);

// If cart is empty, redirect back to index
if (empty($cart_items) && empty($success)) {
    header('Location: index.php');
    exit;
}

// Process checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $customer_address = trim($_POST['customer_address']);
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    $payment_method = $_POST['payment_method'];

    if (empty($cart_items) || count($cart_items) == 0) {
        $error = 'Your cart is empty.';
    } elseif (empty($customer_address)) {
        $error = 'Please enter a delivery address.';
    } elseif (empty($customer_name)) {
        $error = 'Please enter your full name.';
    } else {
        // Calculate total
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $delivery_fee = $subtotal > 5000 ? 0 : 500;
        $total = $subtotal + $delivery_fee;

        // Store checkout data in session
        $_SESSION['checkout_data'] = [
            'cart_items' => $cart_items,
            'customer_address' => $customer_address,
            'customer_name' => $customer_name,
            'customer_phone' => $customer_phone,
            'payment_method' => $payment_method,
            'subtotal' => $subtotal,
            'delivery_fee' => $delivery_fee,
            'total' => $total
        ];

        // Redirect based on payment method
        if ($payment_method === 'cash_on_delivery') {
            // Place order immediately for COD
            placeOrder($conn, $user_id, $cart_items, $customer_address, $customer_name, $customer_phone, $payment_method, $total);
            exit;
        } elseif ($payment_method === 'bank_transfer') {
            header('Location: bank_payment.php');
            exit;
        } elseif ($payment_method === 'card_payment') {
            header('Location: card_payment.php');
            exit;
        }
    }
}

// Calculate totals for display
$subtotal = 0;
if (!empty($cart_items)) {
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
}
$delivery_fee = $subtotal > 5000 ? 0 : 500;
$total = $subtotal + $delivery_fee;

// Function to place order
function placeOrder($conn, $user_id, $cart_items, $customer_address, $customer_name, $customer_phone, $payment_method, $total)
{
    $user = getUserById($conn, $user_id);
    $order_number = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
    $status = ($payment_method === 'cash_on_delivery') ? 'pending' : 'processing';

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("INSERT INTO orders (user_id, order_number, total_amount, status, customer_name, customer_email, customer_phone, customer_address, payment_method, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        if ($stmt) {
            $customer_email = $user['email'] ?? '';
            $stmt->bind_param("isdsssss", $user_id, $order_number, $total, $status, $customer_name, $customer_email, $customer_phone, $customer_address, $payment_method);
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
            unset($_SESSION['checkout_data']);
            header("Location: order_confirmation.php?order_id=" . $order_id);
            exit;
        }
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['checkout_error'] = 'Failed to place order. Please try again.';
        header('Location: checkout.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Checkout - Coffee House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
            padding-top: 30px;
            padding-bottom: 80px;
        }

        .checkout-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .checkout-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px 35px;
            position: relative;
            overflow: hidden;
        }

        .checkout-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .checkout-header h3 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }

        .checkout-header p {
            opacity: 0.9;
        }

        .order-summary-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s;
        }

        .order-summary-item:hover {
            background: #f8f9fa;
            margin: 0 -10px;
            padding-left: 10px;
            padding-right: 10px;
            border-radius: 8px;
        }

        .order-summary-item:last-child {
            border-bottom: none;
        }

        .order-summary-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
        }

        .btn-place-order {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .btn-place-order::after {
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

        .btn-place-order:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(40, 167, 69, 0.4);
            color: white;
        }

        .btn-place-order:hover::after {
            opacity: 1;
        }

        .btn-place-order:active {
            transform: translateY(0);
        }

        .btn-back-home {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-back-home:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }

        .desktop-nav {
            background: #2c3e50 !important;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            padding: 10px 0;
            margin-bottom: 20px;
        }

        .desktop-nav .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .payment-option-card {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid #e9ecef;
            background: white;
            border-radius: 12px;
            padding: 15px 20px !important;
        }

        .payment-option-card:hover {
            border-color: #28a745;
            background: #f8fff8;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.08);
        }

        .payment-option-card.active {
            border-color: #28a745;
            background: #f0fff4;
            box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.1);
        }

        .payment-option-card input[type="radio"] {
            margin-top: 8px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .payment-option-card input[type="radio"]:checked {
            accent-color: #28a745;
        }

        .payment-option-card .icon-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .icon-cash {
            background: #d4edda;
            color: #28a745;
        }

        .icon-bank {
            background: #cce5ff;
            color: #0d6efd;
        }

        .icon-card {
            background: #fff3cd;
            color: #ffc107;
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.1);
        }

        .form-label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 15px 20px;
        }

        .alert-danger {
            background: #fde8ea;
            color: #721c24;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.7rem;
        }

        @media (max-width: 768px) {
            .desktop-nav {
                display: none !important;
            }

            body {
                padding-top: 60px;
            }

            .checkout-header {
                padding: 20px 25px;
            }

            .checkout-header h3 {
                font-size: 1.3rem;
            }

            .payment-option-card {
                padding: 12px 15px !important;
            }

            .payment-option-card .icon-circle {
                width: 40px;
                height: 40px;
                font-size: 1.1rem;
            }

            .order-summary-item {
                padding: 8px 0;
            }

            .order-summary-item img {
                width: 50px;
                height: 50px;
            }
        }

        @media (max-width: 480px) {
            .checkout-header {
                padding: 15px 20px;
            }

            .checkout-header h3 {
                font-size: 1.1rem;
            }

            .card-body {
                padding: 15px !important;
            }

            .payment-option-card {
                padding: 10px 12px !important;
            }

            .payment-option-card .icon-circle {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
                margin-right: 10px !important;
            }

            .order-summary-item {
                flex-wrap: wrap;
                gap: 10px;
            }

            .order-summary-item img {
                width: 40px;
                height: 40px;
            }

            .order-summary-item .flex-grow-1 {
                flex: 1;
                min-width: 100px;
            }

            .btn-place-order {
                font-size: 0.95rem;
                padding: 12px;
            }

            .btn-back-home {
                font-size: 0.85rem;
                padding: 8px 16px;
            }
        }
    </style>
</head>

<body>

    <!-- Desktop Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top desktop-nav">
        <div class="container">
            <a class="navbar-brand logo-text" href="index.php">
                <i class="fa fa-coffee me-2"></i>Coffee<span class="text-warning">House</span>
            </a>
            <div class="ms-auto">
                <span class="text-white me-3">
                    <i class="fa fa-user me-1"></i><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
                </span>
                <a href="auth/logout.php" class="btn btn-danger btn-sm">
                    <i class="fa fa-sign-out me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <a href="index.php" class="btn btn-back-home mb-3">
                    <i class="fa fa-arrow-left me-2"></i>Back to Shopping
                </a>

                <div class="checkout-card card">
                    <div class="checkout-header">
                        <h3 class="mb-0"><i class="fa fa-credit-card me-2"></i>Checkout</h3>
                        <p class="mb-0">Complete your order</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if (isset($_SESSION['checkout_error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fa fa-exclamation-circle me-2"></i><?= $_SESSION['checkout_error'] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['checkout_error']); ?>
                        <?php endif; ?>

                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fa fa-exclamation-circle me-2"></i><?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="checkoutForm">
                            <input type="hidden" name="cart_data" value="<?= htmlspecialchars($cart_data) ?>">

                            <!-- Order Summary -->
                            <h5 class="fw-bold mb-3"><i class="fa fa-shopping-bag me-2 text-warning"></i>Order Summary
                            </h5>
                            <div class="bg-body-tertiary p-3 rounded-3 mb-4">
                                <?php if (!empty($cart_items)): ?>
                                    <?php foreach ($cart_items as $item): ?>
                                        <div class="order-summary-item">
                                            <img src="<?= htmlspecialchars($item['image'] ?? '') ?>"
                                                onerror="this.src='https://images.unsplash.com/photo-1509042239860-f550ce710b93'">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-0"><?= htmlspecialchars($item['name']) ?></h6>
                                                <small class="text-muted">Qty: <?= $item['quantity'] ?></small>
                                            </div>
                                            <span
                                                class="fw-bold text-success">₦<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-center text-muted py-3">Your cart is empty.</p>
                                <?php endif; ?>

                                <div class="mt-3 pt-3 border-top">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Subtotal:</span>
                                        <span>₦<?= number_format($subtotal, 2) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Delivery Fee:</span>
                                        <span>₦<?= number_format($delivery_fee, 2) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between fw-bold fs-5 mt-2 pt-2 border-top">
                                        <span>Total:</span>
                                        <span class="text-success">₦<?= number_format($total, 2) ?></span>
                                    </div>
                                    <?php if ($delivery_fee == 0 && $subtotal > 0): ?>
                                        <small class="text-success d-block mt-2">
                                            <i class="fa fa-truck me-1"></i>Free delivery applied!
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Delivery Information -->
                            <h5 class="fw-bold mb-3"><i class="fa fa-user me-2 text-warning"></i>Delivery Information
                            </h5>
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="customer_name" class="form-control" required
                                        value="<?= htmlspecialchars($user['full_name'] ?? '') ?>"
                                        placeholder="Enter your full name">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="customer_phone" class="form-control"
                                        value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                                        placeholder="Enter phone number">
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Delivery Address <span
                                            class="text-danger">*</span></label>
                                    <textarea name="customer_address" class="form-control" rows="3" required
                                        placeholder="Enter your delivery address (house number, street, city)"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <h5 class="fw-bold mb-3"><i class="fa fa-credit-card me-2 text-warning"></i>Payment Method
                            </h5>
                            <div class="mb-4">
                                <!-- Cash on Delivery -->
                                <div class="form-check mb-3 p-3 border rounded-3 payment-option-card"
                                    onclick="selectPayment('cash_on_delivery')">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input me-3" type="radio" name="payment_method"
                                            value="cash_on_delivery" id="cash_on_delivery">
                                        <div class="icon-circle icon-cash me-3">
                                            <i class="fa fa-money-bill"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <strong>Cash on Delivery</strong>
                                            <p class="mb-0 text-muted small">Pay when your order arrives</p>
                                        </div>
                                        <span class="badge bg-success">Instant</span>
                                    </div>
                                </div>

                                <!-- Bank Transfer -->
                                <div class="form-check mb-3 p-3 border rounded-3 payment-option-card"
                                    onclick="selectPayment('bank_transfer')">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input me-3" type="radio" name="payment_method"
                                            value="bank_transfer" id="bank_transfer">
                                        <div class="icon-circle icon-bank me-3">
                                            <i class="fa fa-university"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <strong>Bank Transfer</strong>
                                            <p class="mb-0 text-muted small">Pay via bank transfer</p>
                                        </div>
                                        <span class="badge bg-primary">Redirect</span>
                                    </div>
                                </div>

                                <!-- Card Payment -->
                                <div class="form-check mb-3 p-3 border rounded-3 payment-option-card"
                                    onclick="selectPayment('card_payment')">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input me-3" type="radio" name="payment_method"
                                            value="card_payment" id="card_payment">
                                        <div class="icon-circle icon-card me-3">
                                            <i class="fa fa-credit-card"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <strong>Card Payment</strong>
                                            <p class="mb-0 text-muted small">Pay with debit/credit card</p>
                                        </div>
                                        <span class="badge bg-warning text-dark">Redirect</span>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="place_order" class="btn btn-place-order" id="placeOrderBtn">
                                <i class="fa fa-check-circle me-2"></i>Place Order
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="fa fa-arrow-left me-2"></i>Back to Cart
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPayment(value) {
            document.querySelectorAll('input[name="payment_method"]').forEach(input => {
                input.checked = false;
                input.closest('.payment-option-card').classList.remove('active');
            });
            const radio = document.getElementById(value);
            if (radio) {
                radio.checked = true;
                radio.closest('.payment-option-card').classList.add('active');
            }
        }

        // Highlight active payment option on load
        document.querySelectorAll('input[name="payment_method"]').forEach(input => {
            if (input.checked) {
                input.closest('.payment-option-card').classList.add('active');
            }
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(function () {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(function (alert) {
                const closeBtn = alert.querySelector('.btn-close');
                if (closeBtn) {
                    closeBtn.click();
                }
            });
        }, 5000);

        // Enter key support
        document.getElementById('checkoutForm').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.submit();
            }
        });
    </script>
</body>

</html>