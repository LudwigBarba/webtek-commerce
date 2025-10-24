<?php
// Start the session to access session variables
session_start();

// Check if the user is already logged in before attempting to log out
if (isset($_SESSION['user_id'])) {
    // Destroy all session data
    session_destroy();

    // Redirect to the login page after logging out
    header("Location: homepage.php");
    exit(); // Ensure no further code is executed
} else {
    // If the user is not logged in, redirect them to the login page directly
    header("Location: homepage.php");
    exit(); // Ensure no further code is executed
}
?>
