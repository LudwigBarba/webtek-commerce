<?php
session_start();

// Check if user is not logged in
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request - return JSON
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        exit();
    } else {
        // Regular request - redirect to login
        $_SESSION['requested_page'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
}

// Check session timeout (optional, set to 30 minutes)
$timeout = 1800; // 30 minutes in seconds
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request - return JSON
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Session timeout']);
        exit();
    } else {
        // Regular request - redirect to login
        header('Location: login.php?timeout=1');
        exit();
    }
}

// Update last activity time stamp
$_SESSION['last_activity'] = time();
?>