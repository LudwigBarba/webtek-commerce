<?php
session_start();
require_once '../admin/config/dbcon.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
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
        'success' => false,
        'restricted' => true,
        'message' => "You are restricted from editing comments for {$interval->days} days and {$interval->h} hours."
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';

    if (!$comment_id || empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit;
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
            echo json_encode(['success' => false, 'message' => 'You can only edit your own comments']);
            exit;
        }

        // Update the comment without updated_at field
        $sql = "UPDATE comments SET content = ? WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $content, $comment_id, $_SESSION['user_id']);
        $success = $stmt->execute();

        echo json_encode([
            'success' => $success,
            'message' => $success ? 'Comment updated successfully' : 'Failed to update comment'
        ]);

    } catch (Exception $e) {
        error_log("Edit Comment Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?> 