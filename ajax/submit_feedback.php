<?php
session_start();
require_once '../admin/config/dbcon.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please login to submit feedback'
        ]);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $feedback_type = $_POST['feedbackType'];
    $message = $_POST['feedbackMessage'];
    $rating = $_POST['rating'];

    $sql = "INSERT INTO feedback (user_id, feedback_type, message, rating) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issi", $user_id, $feedback_type, $message, $rating);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Feedback submitted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error submitting feedback'
        ]);
    }
}
?> 