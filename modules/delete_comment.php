<?php
session_start();
require_once '../admin/config/dbcon.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if (!isset($_POST['comment_id'])) {
    echo json_encode(['success' => false, 'message' => 'No comment ID provided']);
    exit;
}

$comment_id = (int)$_POST['comment_id'];

// First, check if the user owns the comment
$check_sql = "SELECT user_id, parent_id FROM comments WHERE id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $comment_id);
$check_stmt->execute();
$result = $check_stmt->get_result();
$comment = $result->fetch_assoc();

if (!$comment || $comment['user_id'] != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Start transaction
$conn->begin_transaction();

try {
    // First delete related notifications
    $delete_notifications = "DELETE FROM notifications WHERE comment_id = ?";
    $notification_stmt = $conn->prepare($delete_notifications);
    $notification_stmt->bind_param("i", $comment_id);
    $notification_stmt->execute();

    // Delete any replies' notifications first
    $delete_reply_notifications = "DELETE FROM notifications WHERE comment_id IN (SELECT id FROM comments WHERE parent_id = ?)";
    $reply_notification_stmt = $conn->prepare($delete_reply_notifications);
    $reply_notification_stmt->bind_param("i", $comment_id);
    $reply_notification_stmt->execute();

    // Then delete replies
    $delete_replies = "DELETE FROM comments WHERE parent_id = ?";
    $replies_stmt = $conn->prepare($delete_replies);
    $replies_stmt->bind_param("i", $comment_id);
    $replies_stmt->execute();

    // Finally delete the comment itself
    $delete_comment = "DELETE FROM comments WHERE id = ?";
    $comment_stmt = $conn->prepare($delete_comment);
    $comment_stmt->bind_param("i", $comment_id);
    $comment_stmt->execute();

    // Commit transaction
    $conn->commit();

    echo json_encode([
        'success' => true, 
        'comment_id' => $comment_id,
        'parent_id' => $comment['parent_id']
    ]);
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>