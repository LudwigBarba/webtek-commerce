<?php
include('config/dbcon.php');

$username = "YOUR_USERNAME"; // Palitan mo ng actual username na nilagay mo
$plain_password = "YOUR_PASSWORD"; // Palitan mo ng actual password na nilagay mo

// Create hashed password
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

// Update the password in database
$query = "UPDATE admin SET password = ? WHERE username = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $username);

if (mysqli_stmt_execute($stmt)) {
    echo "Password updated successfully!";
} else {
    echo "Error updating password: " . mysqli_error($con);
}

mysqli_close($con);
?> 