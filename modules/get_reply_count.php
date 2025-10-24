<?php
session_start();
require_once '../admin/config/dbcon.php';

$comment_id = $_GET['comment_id'];

$count_query = "WITH RECURSIVE reply_tree AS (
    SELECT id FROM comments WHERE parent_id = ?
    UNION ALL
    SELECT c.id FROM comments c
    JOIN reply_tree rt ON c.parent_id = rt.id
)
SELECT COUNT(*) as count FROM reply_tree";

$stmt = $conn->prepare($count_query);
$stmt->bind_param("i", $comment_id);
$stmt->execute();
$result = $stmt->get_result();
$count = $result->fetch_assoc()['count'];

header('Content-Type: application/json');
echo json_encode(['count' => $count]);

$stmt->close();
$conn->close();
?>