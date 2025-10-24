<?php
session_start();
require_once '../admin/config/dbcon.php';
include 'profanity_filter.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $user_id = $_SESSION['user_id'];

    if (!$post_id || empty($title) || empty($content) || empty($category)) {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit;
    }

    // Check for profanity
    if (containsProfanity($title) || containsProfanity($content)) {
        echo json_encode(['success' => false, 'message' => 'Content contains inappropriate language']);
        exit;
    }

    try {
        // Verify ownership
        $check_sql = "SELECT user_id FROM posts WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $post_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $post = $result->fetch_assoc();

        if (!$post || $post['user_id'] != $user_id) {
            throw new Exception('Unauthorized');
        }

        // Update the post
        $update_sql = "UPDATE posts SET title = ?, content = ?, category = ? WHERE id = ? AND user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssii", $title, $content, $category, $post_id, $user_id);
        
        if (!$update_stmt->execute()) {
            throw new Exception('Failed to update post: ' . $conn->error);
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'title' => $title,
                'content' => $content,
                'category' => $category
            ]
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>