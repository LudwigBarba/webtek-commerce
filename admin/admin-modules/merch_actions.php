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
        if (empty($_POST['name']) || empty($_FILES['images']) || empty($_POST['category'])) {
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
            // If inquire flag is set, ignore price and store 0
            $inquireFlag = isset($_POST['inquire']) && ($_POST['inquire'] === '1' || $_POST['inquire'] === 'yes' || $_POST['inquire'] === 'active');
            $price = $inquireFlag ? 0 : floatval($_POST['price'] ?? 0);
            $description = mysqli_real_escape_string($con, $_POST['description'] ?? '');
            $category = mysqli_real_escape_string($con, $_POST['category'] ?? '');
            
            // Always store images as JSON array (even for single images)
            $image_data = json_encode($uploaded_images);
            
            // Handle product options - combine into single strings
            $option_labels = '';
            $option_texts = '';
            $variant_prices = '';
            
            if (!empty($_POST['option_label']) && !empty($_POST['option_variants'])) {
                $option_label = $_POST['option_label'];
                $option_variants = $_POST['option_variants'];
                $option_prices = $_POST['option_prices'] ?? [];
                
                // Store the single label
                $option_labels = $option_label;
                
                // Remove duplicates and empty values from variants
                $clean_variants = array_unique(array_filter(array_map('trim', $option_variants)));
                
                // Store all variants as pipe-separated string (safer than comma)
                $option_texts = implode(' | ', $clean_variants);
                
                // Create variant-to-price mapping
                $variant_price_map = [];
                foreach ($clean_variants as $index => $variant) {
                    $price = isset($option_prices[$index]) ? floatval($option_prices[$index]) : 0;
                    $variant_price_map[$variant] = $price;
                }
                $variant_prices = json_encode($variant_price_map);
            }

            // Insert product into database  
            // Ensure inquire column is saved (defaults to 0 if not provided)
            $inquireValue = $inquireFlag ? '1' : '0';
            $query = "INSERT INTO products (name, image_path, description, price, category, option_lbl, option_text, variant_prices, inquire, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "sssdsssss", $name, $image_data, $description, $price, $category, $option_labels, $option_texts, $variant_prices, $inquireValue);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to insert product: ' . mysqli_error($con));
            }

            $product_id = mysqli_insert_id($con);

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
        if (!isset($_POST['id']) || $_POST['id'] === '') {
            $response = ['success' => false, 'message' => 'Missing product ID'];
            break;
        }

        try {
            // Start transaction
            mysqli_autocommit($con, false);

            // Get product data before deleting
            $id = mysqli_real_escape_string($con, $_POST['id']);
            $query = "SELECT image_path FROM products WHERE id = ?";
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

            // Delete product from database
            $query = "DELETE FROM products WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            
            if (!$stmt) {
                throw new Exception('Failed to prepare delete statement: ' . mysqli_error($con));
            }

            mysqli_stmt_bind_param($stmt, "i", $id);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to execute delete statement: ' . mysqli_stmt_error($stmt));
            }

            // Delete image files
            if (!empty($product['image_path'])) {
                // Handle both single image and multiple images (JSON array)
                $images_to_delete = [];
                
                // Try to decode as JSON first
                $decoded = json_decode($product['image_path'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $images_to_delete = $decoded; // Multiple images stored as JSON array
                } else {
                    $images_to_delete = [$product['image_path']]; // Single image stored as string (backward compatibility)
                }
                
                // Delete each image
                foreach ($images_to_delete as $image_path) {
                    $full_path = "../../" . $image_path;
                    if (file_exists($full_path)) {
                        if (unlink($full_path)) {
                            error_log("DELETED IMAGE: " . $full_path);
                        } else {
                            // Log the error but don't throw exception as the database delete was successful
                            error_log("Failed to delete image file: " . $full_path);
                        }
                    } else {
                        error_log("Image file not found: " . $full_path);
                    }
                }
            }

            // Commit transaction
            mysqli_commit($con);
            $response = ['success' => true, 'message' => 'Product deleted successfully'];

        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($con);
            $response = ['success' => false, 'message' => $e->getMessage()];
        } finally {
            // Restore autocommit
            mysqli_autocommit($con, true);
        }
        break;

    case 'update':
        // Debug logging - log all received data
        error_log("UPDATE REQUEST - All POST data: " . print_r($_POST, true));
        error_log("UPDATE REQUEST - ID value: " . (isset($_POST['id']) ? $_POST['id'] : 'NOT SET'));
        error_log("UPDATE REQUEST - ID type: " . (isset($_POST['id']) ? gettype($_POST['id']) : 'NOT SET'));
        
        if (!isset($_POST['id']) || $_POST['id'] === '') {
            error_log("UPDATE REQUEST - FAILED: Missing product ID");
            $response = ['success' => false, 'message' => 'Missing product ID'];
            break;
        }

        // Validate required fields
        if (empty($_POST['name']) || empty($_POST['category'])) {
            error_log("UPDATE REQUEST - FAILED: Missing required fields");
            $response = ['success' => false, 'message' => 'Missing required fields'];
            break;
        }

        try {
            // Start transaction
            mysqli_autocommit($con, false);

            $id = intval($_POST['id']);
            error_log("UPDATE REQUEST - Parsed ID: " . $id);
            
            // Check if ID is valid
            if ($id <= 0) {
                error_log("UPDATE REQUEST - FAILED: Invalid ID (ID is 0 or negative): " . $id);
                throw new Exception('Invalid product ID: ' . $id);
            }

            // Get current product data
            $query = "SELECT image_path FROM products WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $current_product = mysqli_fetch_assoc($result);

            if (!$current_product) {
                throw new Exception('Product not found');
            }

            // Start with current images
            $current_images = json_decode($current_product['image_path'], true) ?: [];
            $uploaded_images = $current_images;

            // Handle image removal if specified
            if (isset($_POST['remove_images']) && is_array($_POST['remove_images'])) {
                $images_to_remove = $_POST['remove_images'];
                
                foreach ($images_to_remove as $image_to_remove) {
                    // Remove from uploaded_images array
                    $uploaded_images = array_filter($uploaded_images, function($image) use ($image_to_remove) {
                        return $image !== $image_to_remove;
                    });
                    
                    // Delete the physical file
                    $full_path = "../../" . $image_to_remove;
                    if (file_exists($full_path)) {
                        unlink($full_path);
                        error_log("REMOVED IMAGE: " . $full_path);
                    }
                }
                
                // Re-index array to avoid gaps
                $uploaded_images = array_values($uploaded_images);
            }

            // Handle new image uploads if any
            if (isset($_FILES['new_images']) && !empty($_FILES['new_images']['name'][0])) {
                $target_dir = "../../uploads/products/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }

                $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                // Process each uploaded image
                for ($i = 0; $i < count($_FILES['new_images']['name']); $i++) {
                    if ($_FILES['new_images']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue; // Skip files with errors
                    }

                    $file_extension = strtolower(pathinfo($_FILES['new_images']['name'][$i], PATHINFO_EXTENSION));
                    
                    // Validate file type
                    if (!in_array($file_extension, $allowed_types)) {
                        throw new Exception('Invalid file type. Only JPG, JPEG, PNG, GIF & WEBP files are allowed.');
                    }

                    // Validate file size (max 5MB)
                    if ($_FILES['new_images']['size'][$i] > 5 * 1024 * 1024) {
                        throw new Exception('File size too large. Maximum 5MB allowed.');
                    }

                    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                    $target_file = $target_dir . $new_filename;

                    if (move_uploaded_file($_FILES['new_images']['tmp_name'][$i], $target_file)) {
                        $uploaded_images[] = 'uploads/products/' . $new_filename;
                    } else {
                        throw new Exception('Failed to upload image: ' . $_FILES['new_images']['name'][$i]);
                    }
                }
            }

            // Prepare product data
            $name = mysqli_real_escape_string($con, $_POST['name']);
            $price = floatval($_POST['price'] ?? 0);
            $description = mysqli_real_escape_string($con, $_POST['description'] ?? '');
            $category = mysqli_real_escape_string($con, $_POST['category'] ?? '');
            
            // Always store images as JSON array
            $image_data = json_encode($uploaded_images);
            
            // Handle product options
            $option_labels = '';
            $option_texts = '';
            $variant_prices = '';
            
            if (!empty($_POST['option_lbl']) && !empty($_POST['option_text'])) {
                $option_labels = $_POST['option_lbl'];
                
                // Remove duplicates and empty values from variants
                $variants = array_map('trim', explode(' | ', $_POST['option_text']));
                $clean_variants = array_unique(array_filter($variants));
                
                // Store all variants as pipe-separated string (safer than comma)
                $option_texts = implode(' | ', $clean_variants);
                
                // Keep existing variant prices if no new ones provided
                $variant_prices = ''; // Will be updated by database to keep existing value
            } elseif (!empty($_POST['option_lbl']) && !empty($_POST['option_variants'])) {
                // Handle new variant format from edit modal
                $option_labels = $_POST['option_lbl'];
                $option_prices = $_POST['option_prices'] ?? [];
                
                // Remove duplicates and empty values from variants
                $clean_variants = array_unique(array_filter(array_map('trim', $_POST['option_variants'])));
                
                // Store all variants as pipe-separated string (safer than comma)
                $option_texts = implode(' | ', $clean_variants);
                
                // Create variant-to-price mapping
                $variant_price_map = [];
                foreach ($clean_variants as $index => $variant) {
                    $price = isset($option_prices[$index]) ? floatval($option_prices[$index]) : 0;
                    $variant_price_map[$variant] = $price;
                }
                $variant_prices = json_encode($variant_price_map);
            }

            // Update product in database
            if (!empty($variant_prices)) {
                // Update with variant prices
                $query = "UPDATE products SET name = ?, image_path = ?, description = ?, price = ?, category = ?, option_lbl = ?, option_text = ?, variant_prices = ? WHERE id = ?";
                $stmt = mysqli_prepare($con, $query);
                mysqli_stmt_bind_param($stmt, "sssdssssi", $name, $image_data, $description, $price, $category, $option_labels, $option_texts, $variant_prices, $id);
            } else {
                // Update without changing variant prices
                $query = "UPDATE products SET name = ?, image_path = ?, description = ?, price = ?, category = ?, option_lbl = ?, option_text = ? WHERE id = ?";
                $stmt = mysqli_prepare($con, $query);
                mysqli_stmt_bind_param($stmt, "sssdsssi", $name, $image_data, $description, $price, $category, $option_labels, $option_texts, $id);
            }
            
            error_log("UPDATE REQUEST - SQL Query: " . $query);
            error_log("UPDATE REQUEST - Query parameters: name=" . $name . ", price=" . $price . ", category=" . $category . ", id=" . $id);

            if (!mysqli_stmt_execute($stmt)) {
                error_log("UPDATE REQUEST - SQL ERROR: " . mysqli_error($con));
                throw new Exception('Failed to update products: ' . mysqli_error($con));
            }
            
            $affected_rows = mysqli_stmt_affected_rows($stmt);
            error_log("UPDATE REQUEST - Affected rows: " . $affected_rows);
            
            // Check if too many rows were affected (should only be 1)
            if ($affected_rows > 1) {
                error_log("UPDATE REQUEST - WARNING: Multiple rows affected! This suggests the WHERE clause failed. Affected rows: " . $affected_rows);
                // Rollback the transaction since this is unexpected
                mysqli_rollback($con);
                throw new Exception('Unexpected error: Multiple products were affected. Update cancelled.');
            }
            
            if ($affected_rows === 0) {
                error_log("UPDATE REQUEST - WARNING: No rows affected. Product ID " . $id . " might not exist.");
                throw new Exception('Product not found or no changes made.');
            }

            // Commit transaction
            mysqli_commit($con);
            $response = ['success' => true, 'message' => 'Product updated successfully'];

        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($con);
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
 