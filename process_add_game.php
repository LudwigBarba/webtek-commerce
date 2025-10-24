<?php
require_once 'auth.php';
require_once __DIR__ . '/admin/config/dbcon.php';

header('Content-Type: application/json'); // Ensure JSON response

try {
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
    $uploadDir = '../IMG2/';
    $imageFileName = strtolower(str_replace(' ', '', $gameTitle)) . 'icon.png';
    $targetPath = $uploadDir . $imageFileName;

    // Move uploaded file
    if (!move_uploaded_file($_FILES['gameImage']['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save image');
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO games (title, icon_path) VALUES (:title, :icon_path)");
    
    $iconPath = 'IMG2/' . $imageFileName; // Store relative path in database
    
    $stmt->bindParam(':title', $gameTitle);
    $stmt->bindParam(':icon_path', $iconPath);
    
    if (!$stmt->execute()) {
        // If database insertion fails, delete the uploaded image
        unlink($targetPath);
        throw new Exception('Failed to save game information to database');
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
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 