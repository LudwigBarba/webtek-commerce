<?php
require_once '../admin/config/dbcon.php';
session_start();

header('Content-Type: application/json');

if (!isset($_POST['message'])) {
    die(json_encode(['error' => 'No message provided']));
}

$message = trim($_POST['message']);
$user_id = isset($_POST['user_id']) && $_POST['user_id'] !== 'null' ? (int)$_POST['user_id'] : null;

// Check if message is too short (less than 3 words)
$wordCount = str_word_count($message);
if ($wordCount < 3) {
    echo json_encode(['response' => "Please ask a complete question so I can better assist you."]);
    exit;
}

// First, try exact match
$stmt = $con->prepare("SELECT answer FROM chatbot_questions WHERE LOWER(question) = LOWER(?) AND is_predefined = 1");
$stmt->bind_param("s", $message);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode(['response' => $row['answer']]);
} else {
    // If no exact match, try partial match with at least 70% similarity
    $stmt = $con->prepare("SELECT question, answer FROM chatbot_questions WHERE is_predefined = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $bestMatch = null;
    $highestSimilarity = 0;
    
    while ($row = $result->fetch_assoc()) {
        similar_text(strtolower($message), strtolower($row['question']), $percent);
        if ($percent > 70 && $percent > $highestSimilarity) {
            $highestSimilarity = $percent;
            $bestMatch = $row['answer'];
        }
    }
    
    if ($bestMatch) {
        echo json_encode(['response' => $bestMatch]);
    } else {
        echo json_encode(['response' => "I am sorry but I don't know how to respond to your question. Please try asking something else or contact our support team for assistance."]);
    }
}

$stmt->close();
$con->close();
?> 