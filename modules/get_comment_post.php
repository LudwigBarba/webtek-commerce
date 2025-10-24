<?php
session_start();
require_once '../admin/config/dbcon.php';
header('Content-Type: application/json');

if (!isset($_GET['comment_id'])) {
    echo json_encode(['error' => 'Comment ID not provided']);
    exit;
}

$comment_id = intval($_GET['comment_id']);

try {
    $sql = "SELECT post_id, parent_id FROM comments WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $comment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            'post_id' => $row['post_id'],
            'parent_id' => $row['parent_id']
        ]);
    } else {
        echo json_encode(['error' => 'Comment not found']);
    }
} catch (Exception $e) {
    error_log("Error getting comment info: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to get comment information']);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
} 