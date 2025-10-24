<?php
function isUserRestricted($userId, $con) {
    $stmt = mysqli_prepare($con, "SELECT restricted_until FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user['restricted_until']) {
        return false; // Not restricted
    }

    $restrictedUntil = new DateTime($user['restricted_until']);
    $now = new DateTime();

    return $now < $restrictedUntil; // Returns true if still restricted
}

function getRestrictionMessage($userId, $con) {
    $stmt = mysqli_prepare($con, "SELECT restricted_until FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user['restricted_until']) {
        $restrictedUntil = new DateTime($user['restricted_until']);
        $now = new DateTime();
        $interval = $now->diff($restrictedUntil);
        return "You can't comment or post until " . $interval->days . " days. You are restricted.";
    }
    return "";
}

// Function to check restriction and return JSON response
function checkRestrictionAjax($userId, $con) {
    $stmt = mysqli_prepare($con, "SELECT restricted_until FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user['restricted_until']) {
        $restrictedUntil = new DateTime($user['restricted_until']);
        $now = new DateTime();
        
        if ($now < $restrictedUntil) {
            $interval = $now->diff($restrictedUntil);
            return json_encode([
                'restricted' => true,
                'days' => $interval->days,
                'message' => "You can't comment or post until " . $interval->days . " days. You are restricted."
            ]);
        }
    }
    
    return json_encode(['restricted' => false]);
}

// If this is an AJAX request, handle it
if (isset($_POST['action']) && $_POST['action'] === 'check_restriction') {
    require_once '../admin/config/dbcon.php';
    $userId = $_POST['userId'] ?? null;
    
    if ($userId) {
        header('Content-Type: application/json');
        echo checkRestrictionAjax($userId, $con);
        exit;
    }
}
?>
?> 