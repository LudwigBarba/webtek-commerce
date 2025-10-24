<?php
session_start();
require_once '../admin/config/dbcon.php';

$post_id = $_GET['post_id'];
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'default';
$preview = isset($_GET['preview']) ? true : false;

// Add this near the top of the file
function getReplyCount($conn, $comment_id) {
    $sql = "WITH RECURSIVE reply_tree AS (
        SELECT id FROM comments WHERE parent_id = ?
        UNION ALL
        SELECT c.id FROM comments c
        JOIN reply_tree rt ON c.parent_id = rt.id
    )
    SELECT COUNT(*) as count FROM reply_tree";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $comment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['count'];
}

// Get total comment count
$count_sql = "SELECT COUNT(*) as total FROM comments WHERE post_id = ? AND parent_id IS NULL";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("i", $post_id);
$count_stmt->execute();
$total_count = $count_stmt->get_result()->fetch_assoc()['total'];

// Main comments query (removed dependency on reports table)
$sql = "SELECT c.*, u.DisplayName, u.Photo 
        FROM comments c
        JOIN users u ON c.user_id = u.Id
        LEFT JOIN banned_users bu ON c.user_id = bu.user_id
        WHERE c.post_id = ? AND c.parent_id IS NULL 
        AND (bu.user_id IS NULL) -- User is not banned
        ";

switch ($sort) {
    case 'newest':
        $sql .= " ORDER BY c.created_at DESC";
        break;
    case 'oldest':
        $sql .= " ORDER BY c.created_at ASC";
        break;
    default:
        $sql .= " ORDER BY c.created_at DESC";
        break;
}

// If this is a preview, limit to 2 comments
if ($preview) {
    $sql .= " LIMIT 2";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<p class="text-muted">No comments yet. Be the first to comment!</p>';
} else {
    while ($comment = $result->fetch_assoc()) {
        // Get reply count for this comment
        $reply_count = getReplyCount($conn, $comment['id']);
        
        echo '<div class="comment mb-2 p-2 border-start" id="comment-' . $comment['id'] . '">';
        // User info and timestamp
        echo '<div class="d-flex align-items-center">';
        if ($comment['Photo']) {
            echo '<img src="data:image/jpeg;base64,' . base64_encode($comment['Photo']) . '" 
                  alt="Profile" class="rounded-circle me-2" style="width: 30px; height: 30px; object-fit: cover;">';
        } else {
            echo '<i class="fas fa-user-circle fa-2x me-2"></i>';
        }
        echo '<div>';
        echo '<strong style="color: black;">' . htmlspecialchars($comment['DisplayName']) . '</strong>';
        echo '<div class="text-muted small">' . date('M d, Y h:i A', strtotime($comment['created_at'])) . '</div>';
        echo '</div>';

        // Modify the Report Option Dropdown section
        if (isset($_SESSION['user_id']) && $comment['user_id'] != $_SESSION['user_id']) {
            echo '<div class="dropdown ms-auto">';
            echo '<button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">';
            echo '<i class="fas fa-ellipsis-v"></i>';
            echo '</button>';
            echo '<ul class="dropdown-menu dropdown-menu-end" style="border: 1px solid black; border-radius: 5px;">';
            echo '<li>';
            echo '<a class="dropdown-item d-flex align-items-center" 
                    href="report.php?comment_id=' . $comment['id'] . 
                    '&user_id=' . $comment['user_id'] . 
                    '&username=' . urlencode($comment['DisplayName']) . '">';
            echo '<i class="fas fa-flag me-2"></i> Report';
            echo '</a>';
            echo '</li>';
            echo '</ul>';
            echo '</div>';
        }

        // Inside the comment display section, add this before the report dropdown
        if (isset($_SESSION['user_id']) && $comment['user_id'] == $_SESSION['user_id']) {
            echo '<div class="dropdown ms-auto">';
            echo '<button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">';
            echo '<i class="fas fa-ellipsis-v"></i>';
            echo '</button>';
            echo '<ul class="dropdown-menu dropdown-menu-end" style="border: 1px solid black; border-radius: 5px;">';
            echo '<li><a class="dropdown-item" href="javascript:void(0)" onclick="showEditForm(' . $comment['id'] . ')" class="text-dark me-2"><i class="fas fa-edit me-2"></i>Edit</a></li>';
            echo '<li><a class="dropdown-item" href="javascript:void(0)" onclick="deleteComment(' . $comment['id'] . ')" class="text-dark"><i class="fas fa-trash me-2"></i>Delete</a></li>';
            echo '</ul>';
            echo '</div>';
        }

        echo '</div>';
        
        // Comment content with edit form
        echo '<div id="comment-content-' . $comment['id'] . '">';
        echo '<p class="mb-1 mt-2" style="color: black;">' . nl2br(htmlspecialchars($comment['content'])) . '</p>';
        echo '</div>';

        // Edit form
        echo '<div id="edit-form-' . $comment['id'] . '" style="display: none;" class="mt-2">';
        echo '<div id="edit-warning-' . $comment['id'] . '" class="mb-2"></div>';
        echo '<div class="input-group">';
        echo '<input type="text" class="form-control border-dark" value="' . htmlspecialchars($comment['content']) . '" oninput="checkEditProfanity(this, ' . $comment['id'] . ')">';
        echo '<button class="btn btn-dark" onclick="submitEdit(' . $comment['id'] . ')">Save</button>';
        echo '<button class="btn btn-outline-dark" onclick="cancelEdit(' . $comment['id'] . ')">Cancel</button>';
        echo '</div>';
        echo '</div>';

        // Reply button
        echo '<div class="d-flex gap-3">';
        echo '<button class="btn btn-link p-0" style="color: black;" onclick="' . 
             (!isset($_SESSION['user_id']) ? 'showLoginPrompt()' : 'showReplyForm(' . $comment['id'] . ')') . 
             '">Reply</button>';

        // Add the reply form right after the Reply button
        echo '<div id="reply-form-' . $comment['id'] . '" style="display: none;" class="mt-2 w-100">';
        echo '<div id="reply-warning-' . $comment['id'] . '" class="mb-2"></div>';
        echo '<form onsubmit="addReply(event, ' . $post_id . ', ' . $comment['id'] . ')" class="reply-form">';
        echo '<div class="input-group">';
        echo '<input type="text" 
                   class="form-control border-black" 
                   placeholder="Write a reply..." 
                   oninput="checkReplyProfanity(this, ' . $comment['id'] . ')">';
        echo '<button class="btn btn-dark" type="submit">Reply</button>';
        echo '</div>';
        echo '</form>';
        echo '</div>';

        // Show replies button (if there are replies)
        if ($reply_count > 0) {
            echo '<button class="btn btn-link p-0" style="color: black;" onclick="toggleReplies(' . $comment['id'] . ')">';
            echo '<span id="reply-button-' . $comment['id'] . '" data-count="' . $reply_count . '">Show Replies (' . $reply_count . ')</span>';
            echo '</button>';
        }
        echo '</div>';

        // Replies container
        echo '<div id="replies-' . $comment['id'] . '" class="replies ms-4 mt-2" style="display: none;"></div>';
    }

    // Show "Show More Comments" button if this is a preview and there are more comments
    if ($preview && $total_count > 2) {
        echo '<div class="text-center mt-3">';
        echo '<button class="btn btn-outline-dark" onclick="loadAllComments(' . $post_id . ')">';
        echo 'Show All Comments (' . $total_count . ')';
        echo '</button>';
        echo '</div>';
    }
}

$stmt->close();
$conn->close();
?>

<script>
    function toggleReplyForm(commentId) {
        const replyForm = document.getElementById('reply-form-' + commentId);
        const replyButton = document.querySelector('button[onclick="toggleReplyForm(' + commentId + ')"]');
        
        // Toggle reply form visibility
        if (replyForm.style.display === 'none' || replyForm.style.display === '') {
            replyForm.style.display = 'block';  // Show the reply form
            replyButton.style.display = 'none'; // Hide the "Reply" button
        } else {
            replyForm.style.display = 'none';   // Hide the reply form
            replyButton.style.display = 'inline'; // Show the "Reply" button again
        }
    }

    // Optionally, you can create a similar toggle function for the "Show Replies" button.
</script>
