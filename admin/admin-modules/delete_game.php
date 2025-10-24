<?php
include('../config/dbcon.php');

// Get the JSON data
$data = json_decode(file_get_contents('php://input'), true);
$gameId = $data['id'];

// Start transaction
mysqli_begin_transaction($con);

try {
    // First, get the game details to delete the image
    $query = "SELECT icon_path FROM games WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $gameId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $game = mysqli_fetch_assoc($result);

    // Delete associated players first (foreign key constraint)
    $query = "DELETE FROM players WHERE game_id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $gameId);
    mysqli_stmt_execute($stmt);

    // Then delete the game
    $query = "DELETE FROM games WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $gameId);
    mysqli_stmt_execute($stmt);

    // If game was deleted successfully, delete the image file
    if ($game && $game['icon_path']) {
        $fullPath = $_SERVER['DOCUMENT_ROOT'] . '/' . $game['icon_path'];
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }

    // Commit transaction
    mysqli_commit($con);

    // Return success response
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($con);
    echo json_encode([
        'success' => false,
        'message' => 'Error deleting game: ' . $e->getMessage()
    ]);
}

mysqli_close($con);
?> 