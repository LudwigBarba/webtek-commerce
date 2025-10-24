<?php
session_start();
require_once 'config/dbcon.php';

// Add after session_start() and dbcon include
$admin_id = $_SESSION['admin_user']['id'];
$query = "SELECT * FROM admin WHERE id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin_info = mysqli_fetch_assoc($result);

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: login.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['question']) && isset($_POST['answer'])) {
        // Add new Q&A
        $stmt = $con->prepare("INSERT INTO chatbot_questions (question, answer, is_predefined) VALUES (?, ?, 1)");
        $stmt->bind_param("ss", $_POST['question'], $_POST['answer']);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Q&A added successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to add Q&A.";
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } elseif (isset($_POST['delete_id'])) {
        // Delete Q&A
        $stmt = $con->prepare("DELETE FROM chatbot_questions WHERE id = ?");
        $stmt->bind_param("i", $_POST['delete_id']);
        $success = $stmt->execute();
        echo json_encode(['success' => $success]);
        exit();
    } elseif (isset($_POST['edit_id']) && isset($_POST['edit_question']) && isset($_POST['edit_answer'])) {
        // Update Q&A
        $stmt = $con->prepare("UPDATE chatbot_questions SET question = ?, answer = ? WHERE id = ?");
        $stmt->bind_param("ssi", $_POST['edit_question'], $_POST['edit_answer'], $_POST['edit_id']);
        $success = $stmt->execute();
        echo json_encode(['success' => $success]);
        exit();
    }
}

// Get all predefined questions
$predefined = $con->query("SELECT * FROM chatbot_questions WHERE is_predefined = 1 ORDER BY created_at DESC");

// Get recent chat history
$history = $con->query("
    SELECT ch.*, u.username 
    FROM chatbot_history ch 
    LEFT JOIN users u ON ch.user_id = u.id 
    ORDER BY ch.timestamp DESC 
    LIMIT 50
");

// Get any messages
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
// Clear the messages
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Management - Webtek Admin</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="css/ruang-admin.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        .btn-primary {
            background-color: #000000 !important;
            border-color: #000000 !important;
        }
        .btn-primary:hover {
            background-color: #333333 !important;
            border-color: #333333 !important;
        }
        .text-primary {
            color: #000000 !important;
        }
        .card-header {
            background-color: #000000 !important;
            color: white !important;
        }
        .btn-danger {
            background-color: #dc3545 !important;
            border-color: #dc3545 !important;
        }
        .btn-danger:hover {
            background-color: #c82333 !important;
            border-color: #bd2130 !important;
        }
        .btn-edit {
            background-color: #ffc107 !important;
            border-color: #ffc107 !important;
            color: black !important;
        }
        .btn-edit:hover {
            background-color: #e0a800 !important;
            border-color: #d39e00 !important;
        }
    </style>
</head>
<body id="page-top">
    <div id="wrapper">
        <?php include 'components/sidebar.php'; ?>
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <?php include 'components/header.php'; ?>
                <div class="container-fluid">
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Chatbot Management</h1>
                    </div>

                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_message; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- Add New Q&A Card -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold">Add New Predefined Q&A</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="addQAForm">
                                <div class="form-group">
                                    <label>Question</label>
                                    <input type="text" class="form-control" name="question" required>
                                </div>
                                <div class="form-group">
                                    <label>Answer</label>
                                    <textarea class="form-control" name="answer" rows="3" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Add Q&A</button>
                            </form>
                        </div>
                    </div>

                    <!-- Existing Q&A Card -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold">Existing Predefined Q&A</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Question</th>
                                            <th>Answer</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = $predefined->fetch_assoc()): ?>
                                        <tr id="row_<?php echo $row['id']; ?>">
                                            <td class="question-text"><?php echo htmlspecialchars($row['question']); ?></td>
                                            <td class="answer-text"><?php echo htmlspecialchars($row['answer']); ?></td>
                                            <td><?php echo $row['created_at']; ?></td>
                                            <td>
                                                <button class="btn btn-edit btn-sm" onclick="editQA(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <button class="btn btn-danger btn-sm" onclick="deleteQA(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Chat History Card -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold">Recent Chat History</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Question</th>
                                            <th>Response</th>
                                            <th>Timestamp</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = $history->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $row['username'] ?? 'Guest'; ?></td>
                                            <td><?php echo htmlspecialchars($row['question']); ?></td>
                                            <td><?php echo htmlspecialchars($row['response']); ?></td>
                                            <td><?php echo $row['timestamp']; ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/ruang-admin.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    function deleteQA(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#000000',
            cancelButtonColor: '#dc3545',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('delete_id', id);

                fetch('chatbot.php', {
                    method: 'POST',
                    body: formData
                }).then(() => {
                    Swal.fire({
                        title: 'Deleted!',
                        text: 'Q&A has been deleted.',
                        icon: 'success',
                        confirmButtonColor: '#000000'
                    }).then(() => {
                        location.reload();
                    });
                });
            }
        });
    }

    function editQA(id) {
        const row = document.getElementById('row_' + id);
        const question = row.querySelector('.question-text').textContent;
        const answer = row.querySelector('.answer-text').textContent;

        Swal.fire({
            title: 'Edit Q&A',
            html: `
                <form id="editForm">
                    <div class="form-group">
                        <label>Question</label>
                        <input type="text" class="form-control" id="editQuestion" value="${question}" required>
                    </div>
                    <div class="form-group">
                        <label>Answer</label>
                        <textarea class="form-control" id="editAnswer" rows="3" required>${answer}</textarea>
                    </div>
                </form>
            `,
            showCancelButton: true,
            confirmButtonColor: '#000000',
            cancelButtonColor: '#dc3545',
            confirmButtonText: 'Save Changes',
            cancelButtonText: 'Cancel',
            preConfirm: () => {
                const editedQuestion = document.getElementById('editQuestion').value;
                const editedAnswer = document.getElementById('editAnswer').value;
                
                if (!editedQuestion || !editedAnswer) {
                    Swal.showValidationMessage('Please fill in all fields');
                    return false;
                }
                
                return {
                    question: editedQuestion,
                    answer: editedAnswer
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('edit_id', id);
                formData.append('edit_question', result.value.question);
                formData.append('edit_answer', result.value.answer);

                fetch('chatbot.php', {
                    method: 'POST',
                    body: formData
                }).then(() => {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Q&A updated successfully',
                        icon: 'success',
                        confirmButtonColor: '#000000'
                    }).then(() => {
                        location.reload();
                    });
                });
            }
        });
    }

    // Add this new code to prevent double submission
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form[method="POST"]');
        if (form) {
            form.addEventListener('submit', function() {
                // Disable the submit button
                const submitButton = this.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                }
            });
        }
    });

    // Logout functionality
    $('#logoutBtn').on('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Are you sure?',
            text: "You will be logged out of the system",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#000000',
            cancelButtonColor: '#dc3545',
            confirmButtonText: 'Yes, logout!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Logging out...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                window.location.href = 'logout.php';
            }
        });
    });
    </script>
</body>
</html> 