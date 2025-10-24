<?php
session_start();
header('Content-Type: application/json');

$logged_in = isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true;

echo json_encode(['logged_in' => $logged_in]);
?> 