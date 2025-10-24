<?php
// Prevent any output before headers
ob_start();

// Turn off error reporting and display
error_reporting(0);
ini_set('display_errors', 0);

require_once '../auth.php';
require_once '../config/dbcon.php';

// Clear any output buffers
ob_clean();

// Set JSON header
header('Content-Type: application/json');

try {
    // Validate the request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Check if image was uploaded
    if (!isset($_FILES['gameImage']) || $_FILES['gameImage']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No image uploaded or upload error');
    }

    // Check if title was provided
    if (!isset($_POST['gameTitle']) || empty(trim($_POST['gameTitle']))) {
        throw new Exception('Game title is required');
    }

    $gameTitle = trim($_POST['gameTitle']);
    
    // Process the uploaded image
    $uploadDir = '../../IMG2/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            throw new Exception('Failed to create upload directory: ' . error_get_last()['message']);
        }
    }
    
    // Make sure the directory is writable
    if (!is_writable($uploadDir)) {
        throw new Exception('Upload directory is not writable');
    }
    
    $imageFileName = strtolower(str_replace(' ', '', $gameTitle)) . '_icon.png';
    $targetPath = $uploadDir . $imageFileName;

    // Move uploaded file first
    if (!move_uploaded_file($_FILES['gameImage']['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save uploaded file: ' . error_get_last()['message']);
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO games (title, icon_path) VALUES (:title, :icon_path)");
    
    $iconPath = 'IMG2/' . $imageFileName;
    
    $stmt->bindParam(':title', $gameTitle);
    $stmt->bindParam(':icon_path', $iconPath);
    
    if (!$stmt->execute()) {
        // If database insertion fails, delete the uploaded image
        if (file_exists($targetPath)) {
            unlink($targetPath);
        }
        throw new Exception('Failed to save game information to database: ' . implode(", ", $stmt->errorInfo()));
    }

    echo json_encode([
        'success' => true,
        'message' => 'Game added successfully',
        'data' => [
            'id' => $conn->lastInsertId(),
            'title' => $gameTitle,
            'icon_path' => $iconPath
        ]
    ]);

} catch (Exception $e) {
    error_log("Add game error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

// Flush the output buffer
ob_end_flush(); 