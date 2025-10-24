<?php
session_start();
include('../config/dbcon.php');

if (!isset($_SESSION['admin_auth']) || !$_SESSION['admin_auth']) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated as admin']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_id = $_SESSION['admin_user']['id'];
    
    // Start transaction
    mysqli_begin_transaction($con);

    try {
        // Only update username if it's provided
        if (isset($_POST['username']) && !empty($_POST['username'])) {
            $username = mysqli_real_escape_string($con, $_POST['username']);
            
            // Check if username already exists for another admin
            $check_query = "SELECT id FROM admin WHERE username = ? AND id != ?";
            $check_stmt = mysqli_prepare($con, $check_query);
            mysqli_stmt_bind_param($check_stmt, "si", $username, $admin_id);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                throw new Exception('Username already exists');
            }
            
            // Update username
            $query = "UPDATE admin SET username = ? WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "si", $username, $admin_id);
            mysqli_stmt_execute($stmt);
        }

        // Update password if provided
        if (isset($_POST['new_password']) && !empty($_POST['new_password'])) {
            $new_password = $_POST['new_password'];
            if (strlen($new_password) < 8) {
                throw new Exception('Password must be at least 8 characters');
            }
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $query = "UPDATE admin SET password = ? WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "si", $hashed_password, $admin_id);
            mysqli_stmt_execute($stmt);
        }

        $profile_image_path = null;

        // Handle profile image upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['profile_image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                throw new Exception('Invalid file type. Only JPG, JPEG, PNG & GIF files are allowed.');
            }

            // Create uploads directory if it doesn't exist
            $upload_dir = '../uploads/profile_images/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Delete old profile image if exists
            $query = "SELECT profile_image FROM admin WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "i", $admin_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $old_image = mysqli_fetch_assoc($result);
            
            if ($old_image && $old_image['profile_image']) {
                $old_path = '../' . $old_image['profile_image'];
                if (file_exists($old_path)) {
                    unlink($old_path);
                }
            }

            // Save new image
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = $upload_dir . $new_filename;
            $db_path = 'uploads/profile_images/' . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                $query = "UPDATE admin SET profile_image = ? WHERE id = ?";
                $stmt = mysqli_prepare($con, $query);
                mysqli_stmt_bind_param($stmt, "si", $db_path, $admin_id);
                mysqli_stmt_execute($stmt);
                $profile_image_path = $db_path;
            } else {
                throw new Exception('Failed to upload image');
            }
        }

        mysqli_commit($con);

        // Update session data
        $_SESSION['admin_user']['username'] = isset($_POST['username']) ? $_POST['username'] : $_SESSION['admin_user']['username'];
        if ($profile_image_path) {
            $_SESSION['admin_user']['profile_image'] = $profile_image_path;
        }

        // Fetch updated admin info
        $query = "SELECT * FROM admin WHERE id = ?";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "i", $admin_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $updated_info = mysqli_fetch_assoc($result);

        // Set JSON header
        header('Content-Type: application/json');
        
        // Return success response with updated data
        echo json_encode([
            'status' => 'success',
            'data' => [
                'username' => $updated_info['username'],
                'profile_image' => $updated_info['profile_image'],
                'display_name' => $updated_info['display_name']
            ]
        ]);
        exit();
    } catch (Exception $e) {
        mysqli_rollback($con);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit();
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit();
}
