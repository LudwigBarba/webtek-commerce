<?php
require_once '../check_auth.php';
require_once '../config/dbcon.php';

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['userId'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Missing user ID']);
    exit;
}

try {
    // Start transaction
    mysqli_begin_transaction($con);

    // Remove user's restriction by setting restricted_until to NULL
    $stmt = mysqli_prepare($con, "UPDATE users SET restricted_until = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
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