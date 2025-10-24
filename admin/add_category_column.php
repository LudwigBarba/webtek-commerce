<?php
include('config/dbcon.php');

// Check if category column exists, if not add it
$check_query = "SHOW COLUMNS FROM products LIKE 'category'";
$result = mysqli_query($con, $check_query);

if (mysqli_num_rows($result) == 0) {
    // Category column doesn't exist, add it
    $alter_query = "ALTER TABLE products ADD COLUMN category VARCHAR(255) DEFAULT NULL AFTER price";
    if (mysqli_query($con, $alter_query)) {
        echo "Category column added successfully!";
    } else {
        echo "Error adding category column: " . mysqli_error($con);
    }
} else {
    echo "Category column already exists!";
}
?>