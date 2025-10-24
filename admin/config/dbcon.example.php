<?php
// Example DB config (do NOT use in production)
$host = 'localhost';
$username = 'your_user';
$password = 'your_password';
$database = 'your_db';

$con = mysqli_connect($host, $username, $password, $database);
if (!$con) {
    die('Connection failed: ' . mysqli_connect_error());
}
