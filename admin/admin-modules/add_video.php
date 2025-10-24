<?php
// Prevent any output before JSON response
ob_clean();

require_once '../check_auth.php';
require_once '../config/dbcon.php';

// Set JSON header
header('Content-Type: application/json');

try {
    // Get form data
    $gameId = $_POST['gameId'] ?? null;
    $videoTitle = $_POST['videoTitle'] ?? null;
    $videoUrl = $_POST['videoUrl'] ?? '';

    // Validate required fields
    if (!$gameId) {
        throw new Exception('Game ID is required');
    }
    if (!$videoTitle) {
        throw new Exception('Video title is required');
    }

    // Handle file upload if present
    if (isset($_FILES['videoFile']) && $_FILES['videoFile']['size'] > 0) {
        $targetDir = "../../uploads/videos/";
        
        // Create directory if it doesn't exist
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        // Get file info
        $fileName = time() . '_' . basename($_FILES['videoFile']['name']);
        $targetPath = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));

        // Validate file size (50MB limit)
        if ($_FILES['videoFile']['size'] > 50000000) {
            throw new Exception('File is too large. Maximum size is 50MB');
        }

        // Validate file type
        $allowedTypes = ['mp4', 'webm', 'ogg'];
        if (!in_array($fileType, $allowedTypes)) {
            throw new Exception('Invalid file type. Only MP4, WebM, and OGG files are allowed');
        }

        // Move uploaded file
        if (!move_uploaded_file($_FILES['videoFile']['tmp_name'], $targetPath)) {
            throw new Exception('Failed to upload video file');
        }

        $videoUrl = 'uploads/videos/' . $fileName;
    } else if (!empty($videoUrl)) {
        // Basic URL validation
        if (!filter_var($videoUrl, FILTER_VALIDATE_URL)) {
            throw new Exception('Please enter a valid URL');
        }
        
        // No need to modify the URL, store it as is
        $videoUrl = $videoUrl;
    } else {
        throw new Exception('Please provide either a video URL or upload a video file');
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO videos (game_id, title, video_url) VALUES (?, ?, ?)");
    if (!$stmt->execute([$gameId, $videoTitle, $videoUrl])) {
        throw new Exception('Failed to save video information to database');
    }

    // Clean output buffer before sending response
    while (ob_get_level()) {
        ob_end_clean();
    }

    // Send success response
    echo json_encode([
        'success' => true,
        'message' => 'Video added successfully'
    ]);
    exit;

} catch (Exception $e) {
    // Clean output buffer before sending error response
    while (ob_get_level()) {
        ob_end_clean();
    }

    error_log("Video upload error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
} 