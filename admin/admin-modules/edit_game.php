<?php
// Prevent any output before headers
ob_start();

// Turn off all error reporting
error_reporting(0);
ini_set('display_errors', 0);

require_once '../check_auth.php';
require_once '../config/dbcon.php';

// Set JSON content type header
header('Content-Type: application/json; charset=utf-8');

try {
    // Clear any previous output
    if (ob_get_length()) ob_clean();

    if (!isset($_POST['gameId']) || !isset($_POST['gameTitle'])) {
        throw new Exception('Missing required fields');
    }

    $gameId = $_POST['gameId'];
    $gameTitle = trim($_POST['gameTitle']);

    // Start transaction
    mysqli_begin_transaction($con);

    try {
        // Handle image upload if provided
        $imagePath = null;
        if (isset($_FILES['gameImage']) && $_FILES['gameImage']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../../IMG2/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Get old image path
            $query = "SELECT icon_path FROM games WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "i", $gameId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $oldImage = mysqli_fetch_assoc($result);

            $imageFileName = uniqid() . '_' . strtolower(str_replace(' ', '', $gameTitle)) . '_icon.png';
            $targetPath = $uploadDir . $imageFileName;

            if (!move_uploaded_file($_FILES['gameImage']['tmp_name'], $targetPath)) {
                throw new Exception('Failed to upload new image');
            }

            $imagePath = 'IMG2/' . $imageFileName;

            // Delete old image
            if ($oldImage && file_exists('../../' . $oldImage['icon_path'])) {
                unlink('../../' . $oldImage['icon_path']);
            }
        }

        // Update database
        if ($imagePath) {
            $query = "UPDATE games SET title = ?, icon_path = ? WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "ssi", $gameTitle, $imagePath, $gameId);
        } else {
            $query = "UPDATE games SET title = ? WHERE id = ?";
            $stmt = mysqli_prepare($con, $query);
            mysqli_stmt_bind_param($stmt, "si", $gameTitle, $gameId);
        }

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Failed to update game: ' . mysqli_error($con));
        }

        // Get the updated game data
        $query = "SELECT title, icon_path FROM games WHERE id = ?";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "i", $gameId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $updatedGame = mysqli_fetch_assoc($result);

        // Commit transaction
        mysqli_commit($con);

        // Clear any output before sending response
        if (ob_get_length()) ob_clean();

        die(json_encode([
            'success' => true,
            'message' => 'Game updated successfully',
            'data' => [
                'title' => $updatedGame['title'],
                'icon_path' => $updatedGame['icon_path']
            ]
        ]));

    } catch (Exception $e) {
        mysqli_rollback($con);
        throw $e;
    }

} catch (Exception $e) {
    // Clear any output before sending error response
    if (ob_get_length()) ob_clean();

    die(json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]));
} 