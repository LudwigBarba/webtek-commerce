<?php
require_once '../check_auth.php';
require_once '../config/dbcon.php';

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['userId'] ?? null;
$postId = $data['postId'] ?? null;
$commentId = $data['commentId'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Missing user ID']);
    exit;
}

try {
    // Start transaction
    mysqli_begin_transaction($con);

    // Ban the user by inserting into banned_users table
    $stmt = mysqli_prepare($con, "INSERT INTO banned_users (user_id, banned_at) VALUES (?, CURRENT_TIMESTAMP())");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);

    // Delete reported content if exists
    if ($postId) {
        // Then delete notifications related to the post
        $stmt = mysqli_prepare($con, "DELETE FROM notifications WHERE post_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $postId);
        mysqli_stmt_execute($stmt);

        // Then delete comments related to the post
        $stmt = mysqli_prepare($con, "DELETE FROM comments WHERE post_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $postId);
        mysqli_stmt_execute($stmt);

        // Finally delete the post
        $stmt = mysqli_prepare($con, "DELETE FROM posts WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $postId);
        mysqli_stmt_execute($stmt);
    }

    if ($commentId) {
        // Then delete notifications related to the comment
        $stmt = mysqli_prepare($con, "DELETE FROM notifications WHERE comment_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $commentId);
        mysqli_stmt_execute($stmt);

        // Finally delete the comment
        $stmt = mysqli_prepare($con, "DELETE FROM comments WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $commentId);
        mysqli_stmt_execute($stmt);
    }

    // (Removed) Update of reports status; table not present

    // Commit transaction
    mysqli_commit($con);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    // Rollback on error
    mysqli_rollback($con);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($con);
?> 