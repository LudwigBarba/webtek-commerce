<?php
require_once __DIR__ . '/../config/dbcon.php';
session_start();

try {
    // Validate inputs
    if (empty($_POST['title']) || empty($_POST['content'])) {
        throw new Exception('Title and content are required');
    }

    // Handle image upload
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Please select an image');
    }

    $image = $_FILES['image'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    
    if (!in_array($image['type'], $allowedTypes)) {
        throw new Exception('Invalid image format. Please use JPG, PNG or GIF');
    }

    // Create uploads directory if it doesn't exist
    $uploadDir = __DIR__ . '/../../uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Generate unique filename
    $originalName = basename($image['name']);
    $sanitizedName = preg_replace('/[^a-zA-Z0-9\-_.]/', '', $originalName); // Remove special characters
    $filename = uniqid() . '_' . $sanitizedName;
    $uploadPath = $uploadDir . $filename;
    $dbImagePath = 'uploads/' . $filename;

    // Move uploaded file
    if (!move_uploaded_file($image['tmp_name'], $uploadPath)) {
        throw new Exception('Failed to upload image');
    }

    // Get URL if checkbox is checked
    $url = '';
    if (isset($_POST['publishCheck']) && $_POST['publishCheck'] === 'true') {
        $url = $_POST['url'] ?? '';
    }

    // Insert into database using mysqli
    $type = $_POST['type'] ?? 'news'; // Default to 'news' if not specified
    
    $stmt = $conn->prepare("INSERT INTO announcements (title, content, image_path, type, url, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("sssss", $_POST['title'], $_POST['content'], $dbImagePath, $type, $url);
    
    if ($stmt->execute()) {
        // Log the inserted data
        error_log("New announcement added - Title: " . $_POST['title'] . 
                  ", Type: " . $type . 
                  ", Image: " . $dbImagePath);
        
        // Query the inserted record
        $lastId = $stmt->insert_id;
        $checkStmt = $conn->prepare("SELECT * FROM announcements WHERE id = ?");
        $checkStmt->bind_param("i", $lastId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $inserted = $result->fetch_assoc();
        
        error_log("Retrieved announcement - Title: " . $inserted['title'] . 
                  ", Type: " . $inserted['type'] . 
                  ", Image: " . $inserted['image_path']);
        
        $response = [
            'success' => true,
            'message' => 'Announcement posted successfully',
            'announcement' => [
                'title' => $_POST['title'],
                'content' => $_POST['content'],
                'image_path' => $dbImagePath,
                'url' => $url,
                'type' => $type
            ]
        ];
    } else {
        throw new Exception('Failed to save announcement');
    }

    echo json_encode($response);

} catch (Exception $e) {
    error_log('Error in add_announcement.php: ' . $e->getMessage());
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
    echo json_encode($response);
} 