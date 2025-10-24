<?php
// Prevent any output before headers
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

require_once '../config/dbcon.php';

// Ensure this file doesn't output the session script
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

if (!isset($_POST['userId']) || !is_numeric($_POST['userId'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

$userId = intval($_POST['userId']);

try {
    // Start transaction
    mysqli_begin_transaction($con);

    // Delete related records in order to avoid foreign key constraint violations:
    
    // 1. Delete notifications first (they reference comments, posts, and users)
    $delete_notifications_user = "DELETE FROM notifications WHERE user_id = ? OR from_user_id = ?";
    $stmt_notifications_user = mysqli_prepare($con, $delete_notifications_user);
    mysqli_stmt_bind_param($stmt_notifications_user, "ii", $userId, $userId);
    mysqli_stmt_execute($stmt_notifications_user);
    
    // 2. Delete notifications for comments by this user (before deleting the comments)
    $delete_notifications_comments = "DELETE FROM notifications WHERE comment_id IN (SELECT id FROM comments WHERE user_id = ?)";
    $stmt_notifications_comments = mysqli_prepare($con, $delete_notifications_comments);
    mysqli_stmt_bind_param($stmt_notifications_comments, "i", $userId);
    mysqli_stmt_execute($stmt_notifications_comments);
    
    // 3. Delete notifications for posts by this user (before deleting the posts)
    $delete_notifications_posts = "DELETE FROM notifications WHERE post_id IN (SELECT id FROM posts WHERE user_id = ?)";
    $stmt_notifications_posts = mysqli_prepare($con, $delete_notifications_posts);
    mysqli_stmt_bind_param($stmt_notifications_posts, "i", $userId);
    mysqli_stmt_execute($stmt_notifications_posts);

    // 4. (Removed) Previously deleted from banned_users here to clear ban records.
    //    Connection to banned_users has been removed as per request.

    // 5 & 6. (Removed) Previously deleted from reports table (reporter_id / reported_user_id).
    //        The 'reports' table does not exist in this environment; removing this dependency.

    // 7. Delete feedback
    $delete_feedback = "DELETE FROM feedback WHERE user_id = ?";
    $stmt_feedback = mysqli_prepare($con, $delete_feedback);
    mysqli_stmt_bind_param($stmt_feedback, "i", $userId);
    mysqli_stmt_execute($stmt_feedback);

    // 8. (Removed) Previously deleted from user_restrictions; table no longer used.

    // 9. Delete replies to user's comments (they have parent_id referencing user's comments)
    $delete_replies = "DELETE FROM comments WHERE parent_id IN (SELECT id FROM (SELECT id FROM comments WHERE user_id = ?) AS temp)";
    $stmt_replies = mysqli_prepare($con, $delete_replies);
    mysqli_stmt_bind_param($stmt_replies, "i", $userId);
    mysqli_stmt_execute($stmt_replies);

    // 10. Delete user's comments (now safe since replies and notifications are gone)
    $delete_comments = "DELETE FROM comments WHERE user_id = ?";
    $stmt_comments = mysqli_prepare($con, $delete_comments);
    mysqli_stmt_bind_param($stmt_comments, "i", $userId);
    mysqli_stmt_execute($stmt_comments);

    // 11. Delete user's posts (CASCADE will handle related comments, but notifications are already cleaned)
    $delete_posts = "DELETE FROM posts WHERE user_id = ?";
    $stmt_posts = mysqli_prepare($con, $delete_posts);
    mysqli_stmt_bind_param($stmt_posts, "i", $userId);
    mysqli_stmt_execute($stmt_posts);

    // 12. Finally delete the user
    $delete_user = "DELETE FROM users WHERE id = ?";
    $stmt_user = mysqli_prepare($con, $delete_user);
    mysqli_stmt_bind_param($stmt_user, "i", $userId);
    $user_deleted = mysqli_stmt_execute($stmt_user);

    if ($user_deleted) {
        mysqli_commit($con);
        echo json_encode(['success' => true, 'message' => 'User and all related data deleted successfully']);
    } else {
        throw new Exception('Failed to delete user');
    }

} catch (Exception $e) {
    mysqli_rollback($con);
    echo json_encode([
        'success' => false, 
        'message' => 'Error deleting user: ' . $e->getMessage()
    ]);
} finally {
    // Close all prepared statements
    if (isset($stmt_notifications_user)) mysqli_stmt_close($stmt_notifications_user);
    if (isset($stmt_notifications_comments)) mysqli_stmt_close($stmt_notifications_comments);
    if (isset($stmt_notifications_posts)) mysqli_stmt_close($stmt_notifications_posts);
    // Note: No banned_users statement to close (connection removed)
    // No 'reports' statements to close (dependency removed)
    if (isset($stmt_feedback)) mysqli_stmt_close($stmt_feedback);
    // No user_restrictions statement to close
    if (isset($stmt_replies)) mysqli_stmt_close($stmt_replies);
    if (isset($stmt_posts)) mysqli_stmt_close($stmt_posts);
    if (isset($stmt_comments)) mysqli_stmt_close($stmt_comments);
    if (isset($stmt_user)) mysqli_stmt_close($stmt_user);
    mysqli_close($con);
}

