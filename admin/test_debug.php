<?php
include('config/dbcon.php');

echo "<h3>Products in Database:</h3>";
$query = "SELECT id, name FROM products";
$result = mysqli_query($con, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "ID: " . $row['id'] . " - Name: " . $row['name'] . "<br>";
    }
} else {
    echo "Error: " . mysqli_error($con);
}
?>