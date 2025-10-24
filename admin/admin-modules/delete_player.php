<?php
require_once '../auth.php';
require_once '../config/dbcon.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        throw new Exception('Player ID is required');
    }

    // Get player info first (to delete the image)
    $stmt = mysqli_prepare($conn, "SELECT image_path FROM players WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $data['id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $player = mysqli_fetch_assoc($result);

    if (!$player) {
        throw new Exception('Player not found');
    }

    // Delete from database
    $stmt = mysqli_prepare($conn, "DELETE FROM players WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $data['id']);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to delete player from database');
    }

    // Delete the image file
    $imagePath = __DIR__ . '/../../' . $player['image_path'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Player deleted successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 