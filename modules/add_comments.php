<?php
session_start();
require_once '../admin/config/dbcon.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

// Check if user is restricted
$user_id = $_SESSION['user_id'];
$check_restriction = "SELECT restricted_until FROM users WHERE id = ? AND restricted_until > NOW()";
$stmt = $conn->prepare($check_restriction);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $restriction = $result->fetch_assoc();
    $restricted_until = new DateTime($restriction['restricted_until']);
    $now = new DateTime();
    $interval = $now->diff($restricted_until);
    echo json_encode([
        'status' => 'restricted',
        'message' => "You are restricted from commenting for {$interval->days} days and {$interval->h} hours"
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : null;

    if (!$post_id || empty($content)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
        exit;
    }

    try {
        // Insert the comment
        $sql = "INSERT INTO comments (post_id, user_id, content, parent_id) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisi", $post_id, $_SESSION['user_id'], $content, $parent_id);
        $success = $stmt->execute();

        if ($success) {
            // Get the new comment's ID
            $new_comment_id = $stmt->insert_id;

            // Create notification for comments and replies
            if ($parent_id) {
                // This is a reply - notify the parent comment's author
                $notifSql = "INSERT INTO notifications (user_id, from_user_id, type, post_id, comment_id, created_at) 
                             SELECT c.user_id, ?, 'reply', c.post_id, ?, NOW()
                             FROM comments c 
                             WHERE c.id = ? AND c.user_id != ?";
                $notifStmt = $conn->prepare($notifSql);
                $notifStmt->bind_param("iiii", $_SESSION['user_id'], $new_comment_id, $parent_id, $_SESSION['user_id']);
                $notifStmt->execute();
            } else {
                // This is a comment - notify the post author
                $notifSql = "INSERT INTO notifications (user_id, from_user_id, type, post_id, comment_id, created_at) 
                             SELECT p.user_id, ?, 'comment', p.id, ?, NOW()
                             FROM posts p 
                             WHERE p.id = ? AND p.user_id != ?";
                $notifStmt = $conn->prepare($notifSql);
                $notifStmt->bind_param("iiii", $_SESSION['user_id'], $new_comment_id, $post_id, $_SESSION['user_id']);
                $notifStmt->execute();
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Comment added successfully',
                'comment_id' => $new_comment_id
            ]);
        } else {
            throw new Exception('Failed to add comment');
        }
    } catch (Exception $e) {
        error_log("Add Comment Error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
