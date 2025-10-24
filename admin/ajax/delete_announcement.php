<?php
require_once __DIR__ . '/../config/dbcon.php';
require_once __DIR__ . '/../auth.php';

try {
    if (!isset($_POST['id'])) {
        throw new Exception('Invalid announcement ID');
    }

    // Get image path before deletion
    $stmt = $conn->prepare("SELECT image_path FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $_POST['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $announcement = $result->fetch_assoc();

    if ($announcement) {
        // Delete image file
        $imagePath = __DIR__ . '/../../' . $announcement['image_path'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

        // Delete from database
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->bind_param("i", $_POST['id']);
        $success = $stmt->execute();

        if ($success) {
            echo json_encode([
                'success' => true,
                'message' => 'Announcement deleted successfully'
            ]);
        } else {
            throw new Exception('Failed to delete announcement');
        }
    } else {
        throw new Exception('Announcement not found');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}