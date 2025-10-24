<?php
require_once '../check_auth.php';
require_once '../config/dbcon.php';

header('Content-Type: application/json');

try {
    // Get video ID from POST request
    $videoId = isset($_POST['videoId']) ? $_POST['videoId'] : null;
    
    if (!$videoId) {
        throw new Exception('Video ID is required');
    }
    
    // First get the video details to delete the file if it exists
    $stmt = $conn->prepare("SELECT video_url FROM videos WHERE id = ?");
    $stmt->execute([$videoId]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($video) {
        // If it's a local file (not a YouTube URL), delete it from the server
        if (strpos($video['video_url'], 'youtube.com') === false && strpos($video['video_url'], 'youtu.be') === false) {
            $filePath = "../../" . $video['video_url'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
        
        // Delete the record from database
        $stmt = $conn->prepare("DELETE FROM videos WHERE id = ?");
        $stmt->execute([$videoId]);
        
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Video not found');
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
exit; 