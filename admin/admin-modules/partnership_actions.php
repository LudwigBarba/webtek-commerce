<?php
// Prevent any output before our JSON response
ob_start();

// Set JSON content type
header('Content-Type: application/json');

// Include files and start session
include('../config/dbcon.php');
session_start();

// Function to return JSON response and exit
function json_response($status, $message, $data = null) {
    $response = [
        'status' => $status,
        'message' => $message
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response);
    exit();
}

// Check authentication
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    json_response('error', 'Unauthorized');
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle deletion
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['partner_id'])) {
        $partner_id = $_POST['partner_id'];
        
        // Get image path before deletion
        $query = "SELECT image_path FROM partnerships WHERE id = ?";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "i", $partner_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            json_response('error', 'Database error: ' . mysqli_error($con));
        }
        
        $result = mysqli_stmt_get_result($stmt);
        $partner = mysqli_fetch_assoc($result);
        
        if ($partner) {
            // Delete from database first
            $delete_query = "DELETE FROM partnerships WHERE id = ?";
            $stmt = mysqli_prepare($con, $delete_query);
            mysqli_stmt_bind_param($stmt, "i", $partner_id);
            
            if (mysqli_stmt_execute($stmt)) {
                // After successful database deletion, delete the file
                $file_path = "../../" . $partner['image_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                
                json_response('success', 'Partnership deleted successfully');
            } else {
                json_response('error', 'Failed to delete from database: ' . mysqli_error($con));
            }
        } else {
            json_response('error', 'Partnership not found');
        }
    }
    
    // Handle image upload
    if (isset($_FILES['partner_image'])) {
        $target_dir = "../../uploads/partnerships/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES["partner_image"]["name"], PATHINFO_EXTENSION));
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($_FILES["partner_image"]["tmp_name"], $target_file)) {
            $image_path = 'uploads/partnerships/' . $new_filename;
            $query = "INSERT INTO partnerships (image_path, name) VALUES (?, ?)";
            $stmt = mysqli_prepare($con, $query);
            $name = pathinfo($_FILES["partner_image"]["name"], PATHINFO_FILENAME);
            mysqli_stmt_bind_param($stmt, "ss", $image_path, $name);
            
            if (mysqli_stmt_execute($stmt)) {
                $partner_id = mysqli_insert_id($con);
                json_response('success', 'Partnership added successfully', [
                    'id' => $partner_id,
                    'image_path' => $image_path,
                    'name' => $name
                ]);
            } else {
                json_response('error', 'Database error: ' . mysqli_error($con));
            }
        } else {
            json_response('error', 'Failed to upload file');
        }
    }
}

// If we get here, no valid action was specified
json_response('error', 'Invalid request');
?>