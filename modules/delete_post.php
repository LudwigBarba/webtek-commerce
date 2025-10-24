<?php
session_start();
require_once '../admin/config/dbcon.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $user_id = $_SESSION['user_id'];

    // Verify post ownership
    $check_sql = "SELECT user_id FROM posts WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $post_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $post = $result->fetch_assoc();

    if ($post && $post['user_id'] == $user_id) {
        // Start transaction
        $conn->begin_transaction();

        try {
            // First delete notifications related to comments on this post
            $delete_comment_notifications = "DELETE FROM notifications WHERE post_id = ? OR comment_id IN (SELECT id FROM comments WHERE post_id = ?)";
            $stmt_notifications = $conn->prepare($delete_comment_notifications);
            $stmt_notifications->bind_param("ii", $post_id, $post_id);
            $stmt_notifications->execute();

            // (Removed) Delete from reports — table not present in this environment

            // Delete replies to comments
            $delete_replies = "DELETE FROM comments WHERE parent_id IN (SELECT id FROM comments WHERE post_id = ?)";
            $stmt_replies = $conn->prepare($delete_replies);
            $stmt_replies->bind_param("i", $post_id);
            $stmt_replies->execute();

            // Delete main comments
            $delete_comments = "DELETE FROM comments WHERE post_id = ?";
            $stmt_comments = $conn->prepare($delete_comments);
            $stmt_comments->bind_param("i", $post_id);
            $stmt_comments->execute();

            // Finally delete the post
            $delete_post = "DELETE FROM posts WHERE id = ? AND user_id = ?";
            $stmt_post = $conn->prepare($delete_post);
            $stmt_post->bind_param("ii", $post_id, $user_id);
            $stmt_post->execute();

            // Commit transaction
            $conn->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            error_log("Error deleting post ID $post_id: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error deleting post: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    }
    exit;
}
?>
