<?php
session_start();
require_once 'admin/config/dbcon.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['restricted' => false]);
    exit();
}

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
        'restricted' => true,
        'days' => $interval->days,
        'hours' => $interval->h,
        'message' => "You are restricted from posting and commenting for {$interval->days} days and {$interval->h} hours."
    ]);
} else {
    echo json_encode(['restricted' => false]);
}
?> 