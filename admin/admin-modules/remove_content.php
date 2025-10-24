<?php
include('../config/dbcon.php');

$data = json_decode(file_get_contents('php://input'), true);
$contentId = $data['contentId'];
$type = $data['type'];
$reportId = $data['reportId'];

mysqli_begin_transaction($con);

try {
    // Delete the content
    $table = ($type === 'post') ? 'posts' : 'comments';
    $query = "DELETE FROM $table WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $contentId);
    mysqli_stmt_execute($stmt);

    // Reports feature not available; skipping report status update

    mysqli_commit($con);
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    mysqli_rollback($con);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to remove content: ' . $e->getMessage()
    ]);
}

mysqli_close($con);
?> 