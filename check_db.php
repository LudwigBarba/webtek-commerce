<?php
require_once 'admin/config/dbcon.php';

$stmt = $conn->query("SELECT * FROM announcements");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($announcements as $announcement) {
    echo "ID: " . $announcement['id'] . "\n";
    echo "Title: " . $announcement['title'] . "\n";
    echo "Image Path: " . $announcement['image_path'] . "\n";
    echo "Type: " . $announcement['type'] . "\n";
    echo "-------------------\n";
} 