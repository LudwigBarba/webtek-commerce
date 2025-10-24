<?php
require_once __DIR__ . '/../config/dbcon.php';

try {
    $type = $_POST['type'] ?? 'news';
    
    $stmt = $conn->prepare("SELECT * FROM announcements WHERE type = ? ORDER BY created_at DESC");
    $stmt->bind_param("s", $type);
    $stmt->execute();
    $result = $stmt->get_result();
    $announcements = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'success' => true,
        'announcements' => $announcements
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 