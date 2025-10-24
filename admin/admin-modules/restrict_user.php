<?php
require_once '../check_auth.php';
require_once '../config/dbcon.php';

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['userId'] ?? null;
$days = $data['days'] ?? null;
$postId = $data['postId'] ?? null;
$commentId = $data['commentId'] ?? null;

if (!$userId || !$days) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

try {
    // Start transaction
    mysqli_begin_transaction($con);

    // (Removed) Dependency on reports table for calculating additional days
    $reportCount = 0;

    // Calculate additional days based on report count
    $additionalDays = 0;
    if ($reportCount >= 5) {
        $additionalDays = 14; // Add 14 days if 5 or more reports
    } elseif ($reportCount >= 3) {
        $additionalDays = 7; // Add 7 days if 3-4 reports
    } elseif ($reportCount >= 2) {
        $additionalDays = 3; // Add 3 days if 2 reports
    }

    // Calculate total restriction days
    $totalDays = $days + $additionalDays;
    
    // Get current restriction status
    $stmt = mysqli_prepare($con, "SELECT restricted_until FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // Calculate new restriction end date
    if ($user['restricted_until'] && strtotime($user['restricted_until']) > time()) {
        // User is already restricted, add days to current end date
        $currentEndDate = new DateTime($user['restricted_until']);
        $currentEndDate->modify("+{$totalDays} days");
        $endDate = $currentEndDate->format('Y-m-d H:i:s');
    } else {
        // New restriction
        $endDate = date('Y-m-d H:i:s', strtotime("+{$totalDays} days"));
    }
    
    // Update user's restriction status
    $stmt = mysqli_prepare($con, "UPDATE users SET restricted_until = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $endDate, $userId);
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

    // Return success with the total days for the frontend
    echo json_encode([
        'success' => true,
        'totalDays' => $totalDays,
        'additionalDays' => $additionalDays,
        'reportCount' => $reportCount
    ]);
} catch (Exception $e) {
    // Rollback on error
    mysqli_rollback($con);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($con);
?> 