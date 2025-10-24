<?php
session_start();
require_once '../admin/config/dbcon.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

if (!isset($_SESSION['user_id'])) {
    exit();
}

function markAllNotificationsAsRead($conn, $userId) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
}

while (true) {
    $sql = "SELECT n.*, u.DisplayName as from_username, u.Photo as from_user_photo,
            CASE 
                WHEN n.type = 'comment' THEN 
                    (SELECT content FROM comments WHERE id = n.comment_id)
                WHEN n.type = 'reply' THEN 
                    (SELECT content FROM comments WHERE id = n.comment_id)
                ELSE NULL 
            END as comment_content
            FROM notifications n 
            JOIN users u ON n.from_user_id = u.Id 
            WHERE n.user_id = ? AND n.is_read = 0 
            ORDER BY n.created_at DESC 
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if ($row['from_user_photo']) {
            $row['from_user_photo'] = base64_encode($row['from_user_photo']);
        }
        
        // Customize message based on notification type
        if ($row['type'] === 'comment') {
            $row['message'] = "{$row['from_username']} commented on your post: \"" . 
                             (strlen($row['comment_content']) > 50 ? 
                             substr($row['comment_content'], 0, 50) . "..." : 
                             $row['comment_content']) . "\"";
        } else if ($row['type'] === 'reply') {
            $row['message'] = "{$row['from_username']} replied to your comment: \"" . 
                             (strlen($row['comment_content']) > 50 ? 
                             substr($row['comment_content'], 0, 50) . "..." : 
                             $row['comment_content']) . "\"";
        }
        
        echo "data: " . json_encode($row) . "\n\n";
        markAllNotificationsAsRead($conn, $_SESSION['user_id']);
    }

    if (connection_aborted()) {
        break;
    }

    ob_flush();
    flush();
    
    sleep(3);
}

$stmt->close();
$conn->close(); 
?>