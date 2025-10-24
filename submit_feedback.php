<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Add protection against duplicate submissions
$user_id = $_SESSION['user_id'];
$current_time = time();
$last_submission_time = isset($_SESSION['last_feedback_time']) ? $_SESSION['last_feedback_time'] : 0;

// Prevent submissions within 5 seconds of each other
if ($current_time - $last_submission_time < 5) {
    echo json_encode(['success' => false, 'message' => 'Please wait a few seconds before submitting another feedback']);
    exit;
}

require_once 'admin/config/dbcon.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $feedback_type = isset($_POST['feedbackType']) ? trim($_POST['feedbackType']) : '';
    $message = isset($_POST['feedbackMessage']) ? trim($_POST['feedbackMessage']) : '';
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    
    // Validate inputs
    if (empty($feedback_type) || empty($message) || $rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
        exit;
    }
    
    $sql = "INSERT INTO feedback (user_id, feedback_type, message, rating) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issi", $user_id, $feedback_type, $message, $rating);
    
    if ($stmt->execute()) {
        $_SESSION['last_feedback_time'] = $current_time;
        echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?> 