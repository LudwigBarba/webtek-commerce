<?php
require_once '../auth.php';
require_once '../config/dbcon.php';

header('Content-Type: application/json');

try {
    // Validate required fields
    if (!isset($_POST['playerId']) || empty($_POST['playerId'])) {
        throw new Exception('Player ID is required');
    }
    if (!isset($_POST['playerName']) || empty(trim($_POST['playerName']))) {
        throw new Exception('Player name is required');
    }
    if (!isset($_POST['playerRole']) || empty(trim($_POST['playerRole']))) {
        throw new Exception('Player role is required');
    }

    $playerId = $_POST['playerId'];
    $playerName = trim($_POST['playerName']);
    $playerRole = trim($_POST['playerRole']);

    // Handle image upload if provided
    $imagePath = null;
    if (isset($_FILES['playerImage']) && $_FILES['playerImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../IMG2/players/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $imageFileName = strtolower(str_replace(' ', '', $playerName)) . '_' . time() . '.png';
        $targetPath = $uploadDir . $imageFileName;

        // Get old image path to delete after successful update
        $stmt = $conn->prepare("SELECT image_path FROM players WHERE id = ?");
        $stmt->execute([$playerId]);
        $oldImage = $stmt->fetch();

        if (!move_uploaded_file($_FILES['playerImage']['tmp_name'], $targetPath)) {
            throw new Exception('Failed to save image');
        }

        $imagePath = 'IMG2/players/' . $imageFileName;
    }

    // Update database
    if ($imagePath) {
        $stmt = $conn->prepare("UPDATE players SET name = :name, role = :role, image_path = :image_path WHERE id = :id");
        $stmt->bindParam(':image_path', $imagePath);
    } else {
        $stmt = $conn->prepare("UPDATE players SET name = :name, role = :role WHERE id = :id");
    }
    
    $stmt->bindParam(':id', $playerId);
    $stmt->bindParam(':name', $playerName);
    $stmt->bindParam(':role', $playerRole);
    
    if (!$stmt->execute()) {
        if ($imagePath) {
            unlink($targetPath);
        }
        throw new Exception('Failed to update player information');
    }

    // Delete old image if new one was uploaded
    if ($imagePath && $oldImage && $oldImage['image_path']) {
        $oldImagePath = __DIR__ . '/../' . $oldImage['image_path'];
        if (file_exists($oldImagePath)) {
            unlink($oldImagePath);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Player updated successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 