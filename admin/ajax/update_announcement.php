<?php
require_once '../check_auth.php';
require_once '../config/dbcon.php';  // Changed from database.php

header('Content-Type: application/json');

try {
    // Debug logging
    error_log("Update request received: " . print_r($_POST, true));
    error_log("Files received: " . print_r($_FILES, true));

    if (!isset($_POST['id']) || !isset($_POST['title']) || !isset($_POST['content'])) {
        throw new Exception('Missing required fields: ' . 
            (!isset($_POST['id']) ? 'id ' : '') .
            (!isset($_POST['title']) ? 'title ' : '') .
            (!isset($_POST['content']) ? 'content' : '')
        );
    }

    $id = $_POST['id'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $type = $_POST['type'];
    $url = isset($_POST['publishCheck']) && $_POST['publishCheck'] === 'true' ? $_POST['url'] : null;

    // Debug logging
    error_log("Processing update for announcement ID: $id");
    error_log("Type: $type, URL: " . ($url ?? 'null'));

    // Start transaction
    mysqli_query($con, "START TRANSACTION");

    // Handle image upload if provided
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // Get the old image path to delete it later
        $query = "SELECT image_path FROM announcements WHERE id = ?";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $oldImage = mysqli_fetch_assoc($result)['image_path'];

        // Upload new image
        $uploadDir = '../../uploads/announcements/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = uniqid() . '_' . basename($_FILES['image']['name']);
        $uploadPath = $uploadDir . $fileName;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            throw new Exception('Failed to upload image: ' . error_get_last()['message']);
        }

        $imagePath = 'uploads/announcements/' . $fileName;
        
        // Update with new image
        $query = "UPDATE announcements SET title = ?, content = ?, image_path = ?, url = ?, type = ? WHERE id = ?";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "sssssi", $title, $content, $imagePath, $url, $type, $id);
        mysqli_stmt_execute($stmt);

        // Delete old image if it exists
        if ($oldImage && file_exists('../../' . $oldImage)) {
            unlink('../../' . $oldImage);
        }
    } else {
        // Update without changing image
        $query = "UPDATE announcements SET title = ?, content = ?, url = ?, type = ? WHERE id = ?";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "ssssi", $title, $content, $url, $type, $id);
        mysqli_stmt_execute($stmt);
    }

    mysqli_query($con, "COMMIT");
    error_log("Update successful for announcement ID: $id");
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if (mysqli_query($con, "SELECT IS_AUTOCOMMIT()")) {
        mysqli_query($con, "ROLLBACK");
    }
    error_log("Update announcement error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 