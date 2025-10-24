<?php
session_start();
require_once '../admin/config/dbcon.php';

$comment_id = $_GET['comment_id'];

// Modified query to get all levels of replies
$replies_query = "WITH RECURSIVE reply_tree AS (
    SELECT 
        r.id,
        r.user_id,
        r.post_id,
        r.parent_id,
        r.content,
        r.created_at,
        0 as level
    FROM comments r 
    WHERE r.parent_id = ?
    
    UNION ALL
    
    SELECT 
        c.id,
        c.user_id,
        c.post_id,
        c.parent_id,
        c.content,
        c.created_at,
        rt.level + 1
    FROM comments c
    INNER JOIN reply_tree rt ON c.parent_id = rt.id
)
SELECT 
    rt.*,
    u.DisplayName,
    u.Photo
FROM reply_tree rt
JOIN users u ON rt.user_id = u.Id
LEFT JOIN banned_users bu ON rt.user_id = bu.user_id
-- Removed LEFT JOIN to reports (table not present)
ORDER BY rt.created_at ASC";

$stmt = $conn->prepare($replies_query);
$stmt->bind_param("i", $comment_id);
$stmt->execute();
$replies = $stmt->get_result();

while ($reply = $replies->fetch_assoc()) {
    $margin_left = ($reply['level'] * 20) . 'px'; // Increase indentation for nested replies
    ?>
    <div class="comment-thread" data-comment-id="<?= $reply['id'] ?>" style="margin-left: <?= $margin_left ?>;">
        <!-- Comment content -->
        <div class="comment-content" id="comment-<?= $reply['id'] ?>">
            <div class="d-flex align-items-center">
                <?php if ($reply['Photo']): ?>
                    <img src="data:image/jpeg;base64,<?= base64_encode($reply['Photo']) ?>" 
                         alt="Profile" class="rounded-circle me-2" 
                         style="width: 30px; height: 30px; object-fit: cover;">
                <?php else: ?>
                    <i class="fas fa-user-circle fa-lg me-2"></i>
                <?php endif; ?>
                <strong><?= htmlspecialchars($reply['DisplayName']) ?></strong>
                <small class="text-muted ms-2">
                    <?= date('M d, Y H:i', strtotime($reply['created_at'])) ?>
                </small>
                
                <?php if ($reply['user_id'] == $_SESSION['user_id']): ?>
                    <div class="dropdown ms-auto">
                        <button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="border: 1px solid black; border-radius: 5px;">
                            <li><a class="dropdown-item" href="#" onclick="showEditForm(<?= $reply['id'] ?>)"><i class="fas fa-edit me-2"></i>Edit</a></li>
                            <li><a class="dropdown-item" href="#" onclick="deleteComment(<?= $reply['id'] ?>)"><i class="fas fa-trash me-2"></i>Delete</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="dropdown ms-auto">
                        <button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="border: 1px solid black; border-radius: 5px;">
                            <li>
                                <a class="dropdown-item d-flex align-items-center" 
                                   href="report.php?comment_id=<?= $reply['id'] ?>&user_id=<?= $reply['user_id'] ?>&username=<?= urlencode($reply['DisplayName']) ?>">
                                    <i class="fas fa-flag me-2"></i> Report
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
            <div class="ms-4 mt-1">
                <div id="comment-content-<?= $reply['id'] ?>">
                    <p class="mb-1"><?= nl2br(htmlspecialchars($reply['content'])) ?></p>
                    <div id="edit-form-<?= $reply['id'] ?>" style="display: none;" class="mt-2">
                        <div id="edit-warning-<?= $reply['id'] ?>" class="mb-2"></div>
                        <div class="input-group">
                            <input type="text" class="form-control border-dark" value="<?= htmlspecialchars($reply['content']) ?>" oninput="checkEditProfanity(this, <?= $reply['id'] ?>)">
                            <button class="btn btn-dark" onclick="submitEdit(<?= $reply['id'] ?>)">Save</button>
                            <button class="btn btn-outline-dark" onclick="cancelEdit(<?= $reply['id'] ?>)">Cancel</button>
                        </div>
                    </div>
                </div>
                
                <button class="btn btn-link text-dark p-0" onclick="showReplyForm(<?= $reply['id'] ?>)">
                    Reply
                </button>
                
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <div class="input-group mt-2">
                        <input type="text" 
                               class="form-control border-dark" 
                               placeholder="Please login to reply..." 
                               onclick="showLoginPrompt()"
                               readonly>
                    </div>
                <?php else: ?>
                    <div id="reply-form-<?= $reply['id'] ?>" style="display: none;" class="mt-2">
                        <div id="reply-warning-<?= $reply['id'] ?>" class="mb-2"></div>
                        <form onsubmit="addReply(event, <?= $reply['post_id'] ?>, <?= $reply['id'] ?>)" class="reply-form">
                            <div class="input-group">
                                <input type="text" 
                                       class="form-control border-dark" 
                                       placeholder="Write a reply..." 
                                       oninput="checkReplyProfanity(this, <?= $reply['id'] ?>)">
                                <button class="btn btn-dark" type="submit">Reply</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <!-- Nested replies container -->
        <div class="nested-replies" id="replies-<?= $reply['id'] ?>"></div>
    </div>
    <?php
}

$stmt->close();
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        .comment-thread {
            position: relative;
        }
        .comment-content {
            background: white;
            position: relative;
            z-index: 1;
        }
        .nested-replies {
            position: relative;
            z-index: 2;
        }
    </style>
</head>
<body>
    <script>
    function deleteComment(commentId) {
        if (confirm('Are you sure you want to delete this comment?')) {
            const commentContent = document.getElementById(`comment-${commentId}`);
            const commentThread = document.querySelector(`[data-comment-id="${commentId}"]`);
            
            if (commentContent) {
                // Only fade out the comment content
                commentContent.style.transition = 'opacity 0.5s ease';
                commentContent.style.opacity = '0';
                
                fetch('modules/delete_comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `comment_id=${commentId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        setTimeout(() => {
                            // Remove only the comment content
                            commentContent.remove();
                            
                            // If there are no replies, remove the entire thread
                            const nestedReplies = document.getElementById(`replies-${commentId}`);
                            if (nestedReplies && nestedReplies.children.length === 0 && commentThread) {
                                commentThread.remove();
                            }
                        }, 500);
                    } else {
                        commentContent.style.opacity = '1';
                        alert(data.message || 'Error deleting comment');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    commentContent.style.opacity = '1';
                });
            }
        }
    }
    </script>
</body>
</html>