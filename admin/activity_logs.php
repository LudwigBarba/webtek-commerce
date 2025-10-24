<?php
session_start();
require_once 'config/dbcon.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get the latest logs
$sql = "SELECT ul.*, u.DisplayName 
        FROM user_logs ul 
        JOIN users u ON ul.user_id = u.Id 
        ORDER BY ul.timestamp DESC 
        LIMIT 50";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - Webtek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .chat-container {
            height: 600px;
            overflow-y: auto;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        .chat-message {
            margin-bottom: 15px;
            padding: 10px 15px;
            border-radius: 10px;
            max-width: 80%;
        }
        .login-message {
            background-color: #d4edda;
            margin-left: auto;
        }
        .logout-message {
            background-color: #f8d7da;
        }
        .timestamp {
            font-size: 0.8em;
            color: #6c757d;
        }
    </style>
</head>
<body class="bg-dark">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-comments me-2"></i>
                            Activity Logs Chatbot
                        </h4>
                    </div>
                    <div class="card-body chat-container" id="chatContainer">
                        <?php
                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                $messageClass = $row['action'] == 'login' ? 'login-message' : 'logout-message';
                                $icon = $row['action'] == 'login' ? 'sign-in-alt' : 'sign-out-alt';
                                echo '<div class="chat-message ' . $messageClass . '">';
                                echo '<i class="fas fa-' . $icon . ' me-2"></i>';
                                echo '<strong>' . htmlspecialchars($row['DisplayName']) . '</strong> ';
                                echo $row['action'] == 'login' ? 'logged in' : 'logged out';
                                echo '<div class="timestamp">' . $row['timestamp'] . '</div>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="text-center text-muted">No activity logs found</div>';
                        }
                        ?>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between align-items-center">
                            <button class="btn btn-primary" onclick="refreshLogs()">
                                <i class="fas fa-sync-alt me-2"></i>Refresh Logs
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-scroll to bottom on load
        document.addEventListener('DOMContentLoaded', function() {
            var chatContainer = document.getElementById('chatContainer');
            chatContainer.scrollTop = chatContainer.scrollHeight;
        });

        // Function to refresh logs
        function refreshLogs() {
            location.reload();
        }

        // Auto-refresh every 30 seconds
        setInterval(refreshLogs, 30000);
    </script>
</body>
</html> 