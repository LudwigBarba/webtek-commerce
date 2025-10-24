<?php
session_start();
require_once '../admin/config/dbcon.php';
header('Content-Type: application/json');

// Function to add a new comment
function addComment($post_id, $content, $parent_id = null) {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        return ['status' => 'error', 'message' => 'Not logged in'];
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
        
        return [
            'status' => 'restricted',
            'message' => "You are restricted from commenting for {$interval->days} days and {$interval->h} hours"
        ];
    }

    try {
        // Insert the comment
        $sql = "INSERT INTO comments (post_id, user_id, content, parent_id) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisi", $post_id, $_SESSION['user_id'], $content, $parent_id);
        $success = $stmt->execute();
        
        if (!$success) {
            throw new Exception('Failed to add comment');
        }

        $new_comment_id = $stmt->insert_id;

        // Create notification for post owner if this is a main comment
        if (!$parent_id) {
            $get_post_owner = "SELECT user_id FROM posts WHERE id = ?";
            $stmt = $conn->prepare($get_post_owner);
            $stmt->bind_param("i", $post_id);
            $stmt->execute();
            $post_result = $stmt->get_result();
            $post_owner = $post_result->fetch_assoc();

            if ($post_owner && $post_owner['user_id'] != $_SESSION['user_id']) {
                $notification_sql = "INSERT INTO notifications (user_id, type, reference_id, from_user_id, post_id) VALUES (?, 'comment', ?, ?, ?)";
                $stmt = $conn->prepare($notification_sql);
                $stmt->bind_param("iiii", $post_owner['user_id'], $new_comment_id, $_SESSION['user_id'], $post_id);
                $stmt->execute();
            }
} else {
            // Create notification for parent comment owner if this is a reply
            $get_parent_owner = "SELECT user_id FROM comments WHERE id = ?";
            $stmt = $conn->prepare($get_parent_owner);
            $stmt->bind_param("i", $parent_id);
            $stmt->execute();
            $parent_result = $stmt->get_result();
            $parent_owner = $parent_result->fetch_assoc();

            if ($parent_owner && $parent_owner['user_id'] != $_SESSION['user_id']) {
                $notification_sql = "INSERT INTO notifications (user_id, type, reference_id, from_user_id, post_id) VALUES (?, 'reply', ?, ?, ?)";
                $stmt = $conn->prepare($notification_sql);
                $stmt->bind_param("iiii", $parent_owner['user_id'], $new_comment_id, $_SESSION['user_id'], $post_id);
                $stmt->execute();
            }
        }

        return [
            'status' => 'success',
            'message' => 'Comment added successfully',
            'comment_id' => $new_comment_id
        ];

    } catch (Exception $e) {
        error_log("Add Comment Error: " . $e->getMessage());
        return ['status' => 'error', 'message' => $e->getMessage()];
    }
}

// Function to edit a comment
function editComment($comment_id, $content) {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Not logged in'];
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
        return [
            'success' => false,
            'restricted' => true,
            'message' => "You are restricted from editing comments for {$interval->days} days and {$interval->h} hours."
        ];
    }

    try {
        // Check if user owns the comment
        $check_owner = "SELECT user_id FROM comments WHERE id = ?";
        $stmt = $conn->prepare($check_owner);
        $stmt->bind_param("i", $comment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $comment = $result->fetch_assoc();

        if (!$comment || $comment['user_id'] != $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'You can only edit your own comments'];
        }

        // Update the comment
        $sql = "UPDATE comments SET content = ?, updated_at = NOW() WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $content, $comment_id, $_SESSION['user_id']);
        $success = $stmt->execute();

        return ['success' => $success, 'message' => $success ? 'Comment updated successfully' : 'Failed to update comment'];

    } catch (Exception $e) {
        error_log("Edit Comment Error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Function to delete a comment
function deleteComment($comment_id) {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Not logged in'];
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
        return [
            'success' => false,
            'restricted' => true,
            'message' => "You are restricted from deleting comments for {$interval->days} days and {$interval->h} hours."
        ];
    }

    try {
        // Check if user owns the comment
        $check_owner = "SELECT user_id FROM comments WHERE id = ?";
        $stmt = $conn->prepare($check_owner);
        $stmt->bind_param("i", $comment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $comment = $result->fetch_assoc();

        if (!$comment || $comment['user_id'] != $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'You can only delete your own comments'];
        }

        // Delete the comment and its replies
        $sql = "DELETE FROM comments WHERE id = ? OR parent_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $comment_id, $comment_id);
        $success = $stmt->execute();

        return ['success' => $success, 'message' => $success ? 'Comment deleted successfully' : 'Failed to delete comment'];

    } catch (Exception $e) {
        error_log("Delete Comment Error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Handle incoming requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    
    if (empty($content) || !$post_id) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
        exit;
    }
    
    echo json_encode(addComment($post_id, $content, $parent_id));
    exit;
}
?> 