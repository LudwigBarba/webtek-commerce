<?php
include('../config/dbcon.php');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$reportId = $data['reportId'];

mysqli_begin_transaction($con);

try {
    // Reports feature not available
    mysqli_commit($con);
    echo json_encode(['success' => false, 'message' => 'Reports feature is disabled.']);

} catch (Exception $e) {
    mysqli_rollback($con);
    echo json_encode([
        'success' => false,
        'message' => 'Error updating report: ' . $e->getMessage()
    ]);
}

mysqli_close($con);
?> 