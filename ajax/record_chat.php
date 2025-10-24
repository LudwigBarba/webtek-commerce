<?php
require_once '../admin/config/dbcon.php';

// Initialize session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Get the POST data
$question = isset($_POST['question']) ? trim($_POST['question']) : '';
$response = isset($_POST['response']) ? trim($_POST['response']) : '';
$user_id = isset($_POST['user_id']) && $_POST['user_id'] !== 'null' ? (int)$_POST['user_id'] : null;

if (empty($question) || empty($response)) {
    die(json_encode(['error' => 'Missing required fields']));
}

// Prepare and execute the SQL statement
$stmt = $con->prepare("INSERT INTO chatbot_history (user_id, question, response) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $user_id, $question, $response);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Failed to record chat history']);
}

$stmt->close();
$con->close(); 