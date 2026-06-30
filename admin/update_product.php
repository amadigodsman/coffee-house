<?php
include '../config/db.php';
include '../config/functions.php';

// Check if user is admin
requireAdmin($conn);

// Rest of your code...
$response = ['success' => false, 'message' => 'Invalid request'];

if (isset($_POST['update_product']) && isset($_POST['product_id'])) {
  $product_id = intval($_POST['product_id']);
  $name = mysqli_real_escape_string($conn, trim($_POST['name']));
  $description = mysqli_real_escape_string($conn, trim($_POST['description']));
  $price = floatval($_POST['price']);
  $category = mysqli_real_escape_string($conn, $_POST['category']);
  $stock = intval($_POST['stock']);
  $is_available = isset($_POST['is_available']) ? 1 : 0;
  $current_image = isset($_POST['current_image']) ? mysqli_real_escape_string($conn, $_POST['current_image']) : '';
  $image_url = isset($_POST['image_url']) ? trim(mysqli_real_escape_string($conn, $_POST['image_url'])) : '';

  // Validate required fields
  $errors = [];
  if (empty($name)) {
    $errors[] = 'Product name is required.';
  }
  if ($price <= 0) {
    $errors[] = 'Price must be greater than 0.';
  }
  if ($stock < 0) {
    $errors[] = 'Stock cannot be negative.';
  }

  if (!empty($errors)) {
    $_SESSION['update_errors'] = $errors;
    header('Location: manage_products.php?msg=validation_error');
    exit;
  }

  // Start with current image
  $image = $current_image;

  // Check if new image is uploaded
  if (isset($_FILES['image']) && $_FILES['image']['error'] == 0 && $_FILES['image']['size'] > 0) {
    $target_dir = "../uploads/products/";
    if (!file_exists($target_dir)) {
      mkdir($target_dir, 0777, true);
    }

    $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $file_name = time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $file_name;

    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    if (in_array($file_extension, $allowed_types)) {
      // Check file size (max 5MB)
      if ($_FILES['image']['size'] <= 5 * 1024 * 1024) {
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
          $image = 'uploads/products/' . $file_name;

          // Delete old image if it's a local file (not a URL)
          if ($current_image && strpos($current_image, 'uploads/products/') === 0 && file_exists('../' . $current_image)) {
            @unlink('../' . $current_image);
          }
        } else {
          $_SESSION['update_errors'] = ['Failed to upload image.'];
          header('Location: manage_products.php?msg=upload_error');
          exit;
        }
      } else {
        $_SESSION['update_errors'] = ['Image size exceeds 5MB limit.'];
        header('Location: manage_products.php?msg=upload_error');
        exit;
      }
    } else {
      $_SESSION['update_errors'] = ['Invalid file type. Allowed: JPG, JPEG, PNG, GIF, WEBP, SVG.'];
      header('Location: manage_products.php?msg=upload_error');
      exit;
    }
  }
  // If no file uploaded but image URL provided and not empty
  elseif (!empty($image_url)) {
    // Validate URL format
    if (filter_var($image_url, FILTER_VALIDATE_URL) || strpos($image_url, 'http') === 0) {
      $image = $image_url;
    } else {
      $_SESSION['update_errors'] = ['Invalid image URL format.'];
      header('Location: manage_products.php?msg=validation_error');
      exit;
    }
  }
  // If neither, keep current image (already set)

  // Update product using prepared statement for security
  $stmt = $conn->prepare("UPDATE products SET 
                            name = ?, 
                            description = ?, 
                            price = ?, 
                            image = ?, 
                            category = ?, 
                            stock = ?,
                            is_available = ?
                            WHERE id = ?");

  if ($stmt) {
    $stmt->bind_param("ssdssiii", $name, $description, $price, $image, $category, $stock, $is_available, $product_id);

    if ($stmt->execute()) {
      $response = ['success' => true, 'message' => 'Product updated successfully!'];
      $_SESSION['update_success'] = $response['message'];
      header('Location: manage_products.php?msg=updated');
      exit;
    } else {
      $response = ['success' => false, 'message' => 'Database error: ' . $stmt->error];
      $_SESSION['update_errors'] = [$response['message']];
      header('Location: manage_products.php?msg=error');
      exit;
    }
    $stmt->close();
  } else {
    $response = ['success' => false, 'message' => 'Failed to prepare statement: ' . $conn->error];
    $_SESSION['update_errors'] = [$response['message']];
    header('Location: manage_products.php?msg=error');
    exit;
  }
} else {
  header('Location: manage_products.php');
  exit;
}
?>