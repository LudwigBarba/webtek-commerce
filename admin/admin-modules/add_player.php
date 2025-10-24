<?php
// Prevent any output before headers
ob_start();

require_once '../check_auth.php';
require_once '../config/dbcon.php';

// Clear any previous output
ob_clean();

// Set JSON header
header('Content-Type: application/json');

try {
    // Check if image was uploaded
    if (!isset($_FILES['playerImage']) || $_FILES['playerImage']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No image uploaded or upload error');
    }

    // Validate other fields
    if (!isset($_POST['playerName']) || empty(trim($_POST['playerName']))) {
        throw new Exception('Player name is required');
    }
    if (!isset($_POST['playerRole']) || empty(trim($_POST['playerRole']))) {
        throw new Exception('Player role is required');
    }
    if (!isset($_POST['gameId']) || empty($_POST['gameId'])) {
        throw new Exception('Game ID is required');
    }

    $playerName = trim($_POST['playerName']);
    $playerRole = trim($_POST['playerRole']);
    $gameId = $_POST['gameId'];

    // Process the uploaded image
    $uploadDir = __DIR__ . '/../../IMG2/players/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Make sure the directory is writable
    if (!is_writable($uploadDir)) {
        throw new Exception('Upload directory is not writable');
    }

    $imageFileName = strtolower(str_replace(' ', '', $playerName)) . '_' . time() . '.png';
    $targetPath = $uploadDir . $imageFileName;

    // Move uploaded file
    if (!move_uploaded_file($_FILES['playerImage']['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save image: ' . error_get_last()['message']);
    }

    // Define the image path for database
    $imagePath = 'IMG2/players/' . $imageFileName;

    // Insert into database
    $query = "INSERT INTO players (game_id, name, role, image_path) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $query);
    
    if (!$stmt) {
        throw new Exception('Database prepare error: ' . mysqli_error($con));
    }

    mysqli_stmt_bind_param($stmt, "isss", $gameId, $playerName, $playerRole, $imagePath);
    
    if (!mysqli_stmt_execute($stmt)) {
        // If database insertion fails, delete the uploaded image
        if (file_exists($targetPath)) {
            unlink($targetPath);
        }
        throw new Exception('Database error: ' . mysqli_stmt_error($stmt));
    }

    $response = [
        'success' => true,
        'message' => 'Player added successfully',
        'data' => [
            'id' => mysqli_insert_id($con),
            'name' => $playerName,
            'role' => $playerRole,
            'image_path' => $imagePath
        ]
    ];

    // Make sure we only output the JSON response
    while (ob_get_level()) ob_end_clean();
    echo json_encode($response);
    exit();

} catch (Exception $e) {
    // Clean output buffer
    while (ob_get_level()) ob_end_clean();
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit();
} 