<?php
require_once '../config/dbcon.php';

$rating_filter = isset($_GET['rating']) ? $_GET['rating'] : 'all';

$query = "SELECT f.id, f.feedback_type, f.message, f.rating, f.created_at, u.Username, u.Email 
          FROM feedback f 
          JOIN users u ON f.user_id = u.Id";

if ($rating_filter !== 'all') {
    $query .= " WHERE f.rating = " . intval($rating_filter);
}

$query .= " ORDER BY f.created_at DESC";

$result = mysqli_query($con, $query);

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['Username']}</td>";
        echo "<td>{$row['feedback_type']}</td>";
        echo "<td>{$row['message']}</td>";
        echo "<td>" . getRatingIcon($row['rating']) . "</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6' class='text-center'>No feedback found for selected rating</td></tr>";
}

function getRatingIcon($rating) {
    $icons = [
        1 => '<i class="fa-solid fa-face-angry" style="color: #FF4D4D;"></i>',
        2 => '<i class="fa-solid fa-face-frown" style="color: #FFA64D;"></i>',
        3 => '<i class="fa-solid fa-face-meh" style="color: #FFD700;"></i>',
        4 => '<i class="fa-solid fa-face-smile" style="color: #90EE90;"></i>',
        5 => '<i class="fa-solid fa-face-grin-hearts" style="color: #FF69B4;"></i>'
    ];
    return $icons[$rating] ?? '';
}
?> 