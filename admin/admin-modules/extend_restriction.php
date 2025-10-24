<?php
require_once '../check_auth.php';
require_once '../config/dbcon.php';

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['userId'] ?? null;
$days = $data['days'] ?? null;

if (!$userId || !$days) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

try {
    // Start transaction
    mysqli_begin_transaction($con);

    // Get current restriction end date
    $stmt = mysqli_prepare($con, "SELECT restricted_until FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // Calculate new restriction end date
    $currentEndDate = new DateTime($user['restricted_until']);
    $currentEndDate->modify("+{$days} days");
    $newEndDate = $currentEndDate->format('Y-m-d H:i:s');

    // Update user's restriction status
    $stmt = mysqli_prepare($con, "UPDATE users SET restricted_until = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $newEndDate, $userId);
    mysqli_stmt_execute($stmt);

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