<?php
include 'profanity_filter.php';

$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$content = isset($_POST['content']) ? trim($_POST['content']) : '';

$hasProfanity = containsProfanity($title) || containsProfanity($content);

echo json_encode(['hasProfanity' => $hasProfanity]);
?>