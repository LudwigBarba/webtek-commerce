<?php
include('../check_auth.php');
include('../config/dbcon.php');

// Set JSON content type header
header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Handle different actions
$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action'];

switch($action) {
    case 'add':
        // Validate required fields
        if (empty($_POST['name']) || empty($_FILES['images'])) {
            $response = ['success' => false, 'message' => 'Missing required fields'];
            break;
        }

        try {
            // Start transaction
            mysqli_autocommit($con, false);

            // Handle multiple file uploads
            $target_dir = "../../uploads/products/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $uploaded_images = [];
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            // Process each uploaded image
            for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                    continue; // Skip files with errors
                }

                $file_extension = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                
                // Validate file type
                if (!in_array($file_extension, $allowed_types)) {
                    throw new Exception('Invalid file type. Only JPG, JPEG, PNG, GIF & WEBP files are allowed.');
                }

                // Validate file size (max 5MB)
                if ($_FILES['images']['size'][$i] > 5 * 1024 * 1024) {
                    throw new Exception('File size too large. Maximum 5MB allowed.');
                }

                $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $target_file = $target_dir . $new_filename;

                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $target_file)) {
                    $uploaded_images[] = 'uploads/products/' . $new_filename;
                } else {
                    throw new Exception('Failed to upload image: ' . $_FILES['images']['name'][$i]);
                }
            }

            if (empty($uploaded_images)) {
                throw new Exception('No valid images were uploaded');
            }

            // Prepare product data
            $name = mysqli_real_escape_string($con, $_POST['name']);
            $price = floatval($_POST['price'] ?? 0);
            $description = mysqli_real_escape_string($con, $_POST['description'] ?? '');
            $include_announcement = isset($_POST['publishCheck']) ? 1 : 0;
            
            // Store main image (first uploaded image) and all images as JSON
            $main_image = $uploaded_images[0];
            $all_images = json_encode($uploaded_images);

            // Insert product into database
            $query = "INSERT INTO products (name, price, description, image_path, images, include_announcement, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "sdsssi", $name, $price, $description, $main_image, $all_images, $include_announcement);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to insert product: ' . mysqli_error($con));
            }

            $product_id = mysqli_insert_id($con);

            // Handle product options
            if (!empty($_POST['option_names']) && !empty($_POST['option_values'])) {
                $option_names = $_POST['option_names'];
                $option_values = $_POST['option_values'];
                
                // Insert each option
                for ($i = 0; $i < count($option_names); $i++) {
                    if (!empty($option_names[$i]) && !empty($option_values[$i])) {
                        $option_name = mysqli_real_escape_string($con, $option_names[$i]);
                        $option_value = mysqli_real_escape_string($con, $option_values[$i]);
                        
                        $option_query = "INSERT INTO product_options (product_id, option_name, option_value) VALUES (?, ?, ?)";
                        $option_stmt = mysqli_prepare($con, $option_query);
                        mysqli_stmt_bind_param($option_stmt, "iss", $product_id, $option_name, $option_value);
                        
                        if (!mysqli_stmt_execute($option_stmt)) {
                            throw new Exception('Failed to insert product option: ' . mysqli_error($con));
                        }
                    }
                }
            }

            // Commit transaction
            mysqli_commit($con);
            $response = ['success' => true, 'message' => 'Product added successfully'];

        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($con);
            
            // Clean up uploaded files on error
            foreach ($uploaded_images as $image_path) {
                $full_path = "../../" . $image_path;
                if (file_exists($full_path)) {
                    unlink($full_path);
                }
            }
            
            $response = ['success' => false, 'message' => $e->getMessage()];
        } finally {
            // Restore autocommit
            mysqli_autocommit($con, true);
        }
        break;

    case 'delete':
        if (empty($_POST['id'])) {
            $response = ['success' => false, 'message' => 'Missing product ID'];
            break;
        }

        try {
            // Start transaction
            mysqli_autocommit($con, false);

            // Get product data before deleting
            $id = mysqli_real_escape_string($con, $_POST['id']);
            $query = "SELECT image_path, images FROM merchandise WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            
            if (!$stmt) {
                throw new Exception('Failed to prepare select statement: ' . mysqli_error($con));
            }

            mysqli_stmt_bind_param($stmt, "i", $id);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to execute select statement: ' . mysqli_stmt_error($stmt));
            }

            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);

            if (!$product) {
                throw new Exception('Product not found');
            }

            // Delete product options first
            $option_query = "DELETE FROM product_options WHERE product_id = ?";
            $option_stmt = mysqli_prepare($con, $option_query);
            
            if (!$option_stmt) {
                throw new Exception('Failed to prepare option delete statement: ' . mysqli_error($con));
            }

            mysqli_stmt_bind_param($option_stmt, "i", $id);
            
            if (!mysqli_stmt_execute($option_stmt)) {
                throw new Exception('Failed to delete product options: ' . mysqli_stmt_error($option_stmt));
            }

            // Delete product from database
            $query = "DELETE FROM merchandise WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            
            if (!$stmt) {
                throw new Exception('Failed to prepare delete statement: ' . mysqli_error($con));
            }

            mysqli_stmt_bind_param($stmt, "i", $id);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to execute delete statement: ' . mysqli_stmt_error($stmt));
            }

            // Delete image files
            $images_to_delete = [];
            
            // Add main image
            if (!empty($product['image_path'])) {
                $images_to_delete[] = $product['image_path'];
            }
            
            // Add all images from JSON
            if (!empty($product['images'])) {
                $all_images = json_decode($product['images'], true);
                if (is_array($all_images)) {
                    $images_to_delete = array_merge($images_to_delete, $all_images);
                }
            }

            // Remove duplicates and delete files
            $images_to_delete = array_unique($images_to_delete);
            foreach ($images_to_delete as $image_path) {
                $full_path = "../../" . $image_path;
                if (file_exists($full_path)) {
                    if (!unlink($full_path)) {
                        // Log the error but don't throw exception as the database delete was successful
                        error_log("Failed to delete image file: " . $full_path);
                    }
                }
            }

            // Commit transaction
            mysqli_commit($con);
            $response = ['success' => true, 'message' => 'Product deleted successfully'];

        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($e);
            $response = ['success' => false, 'message' => $e->getMessage()];
        } finally {
            // Restore autocommit
            mysqli_autocommit($con, true);
        }
        break;
}

// Ensure clean output buffer before sending JSON
if (ob_get_length()) ob_clean();
echo json_encode($response);
exit();