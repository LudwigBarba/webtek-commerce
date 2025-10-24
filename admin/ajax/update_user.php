<?php
require_once __DIR__ . '/../config/dbcon.php';
require_once __DIR__ . '/../auth.php';

if (!isset($_POST['userId']) || !is_numeric($_POST['userId'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

try {
    // Log the incoming data for debugging
    error_log(print_r($_POST, true));

    // First, get the current user data
    $getCurrentUser = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $getCurrentUser->execute([$_POST['userId']]);
    $currentUser = $getCurrentUser->fetch(PDO::FETCH_ASSOC);

    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Check if username already exists for other users (only if username is being changed)
    if (isset($_POST['username']) && !empty($_POST['username']) && $_POST['username'] !== $currentUser['Username']) {
        $checkUsername = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $checkUsername->execute([$_POST['username'], $_POST['userId']]);
        
        if ($checkUsername->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            exit;
        }
    }

    // Check if email already exists for other users (only if email is being changed)
    if (isset($_POST['email']) && !empty($_POST['email']) && $_POST['email'] !== $currentUser['Email']) {
        $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkEmail->execute([$_POST['email'], $_POST['userId']]);
        
        if ($checkEmail->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            exit;
        }
    }

    // Build the update query dynamically based on what's being updated
    $updateFields = [];
    $params = [];

    // Only update fields that have actually changed
    if (isset($_POST['username']) && !empty($_POST['username']) && $_POST['username'] !== $currentUser['Username']) {
        $updateFields[] = "Username = ?";
        $params[] = $_POST['username'];
    }
    if (isset($_POST['email']) && !empty($_POST['email']) && $_POST['email'] !== $currentUser['Email']) {
        $updateFields[] = "Email = ?";
        $params[] = $_POST['email'];
    }
    if (isset($_POST['displayName']) && $_POST['displayName'] !== $currentUser['DisplayName']) {
        $updateFields[] = "DisplayName = ?";
        $params[] = $_POST['displayName'];
    }
    // Only update password if it's explicitly provided and not empty
    if (isset($_POST['password']) && !empty($_POST['password'])) {
        $updateFields[] = "Password = ?";
        $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    // Only proceed with update if there are fields to update
    if (!empty($updateFields)) {
        // Add userId to params array
        $params[] = $_POST['userId'];

        $query = "UPDATE users SET " . implode(", ", $updateFields) . " WHERE Id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
    }

    // Verify the update
    $verifyStmt = $conn->prepare("SELECT Username, Email, DisplayName FROM users WHERE Id = ?");
    $verifyStmt->execute([$_POST['userId']]);
    $updatedUser = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($updatedUser) {
        echo json_encode([
            'success' => true,
            'message' => 'User updated successfully',
            'user' => $updatedUser
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to verify update']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
;