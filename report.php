<?php
session_start();
require_once 'admin/config/dbcon.php';

// Set the parent page for proper navigation highlighting
$parent_page = 'CONTACT.php';

// Initial backend code - keep this at the top
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in']);
        exit;
    }

    if (!isset($_POST['reported_user_id']) || !isset($_POST['reason'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    $reporter_id = $_SESSION['user_id'];
    $reported_user_id = $_POST['reported_user_id'];
    $reason = $_POST['reason'];
    $details = $_POST['details'] ?? '';
    
    // Check if it's a post or comment report
    $post_id = $_POST['post_id'] ?? null;
    $comment_id = $_POST['comment_id'] ?? null;

    // Prevent self-reporting
    if ($reporter_id == $reported_user_id) {
        echo json_encode(['success' => false, 'message' => 'You cannot report yourself']);
        exit;
    }

    // Reporting feature is disabled because the 'reports' table is not available in this environment
    echo json_encode([
        'success' => false,
        'message' => 'Reporting is currently unavailable.'
    ]);
    exit;
}

// Get reported user's info from URL parameters
$reported_user_id = $_GET['user_id'] ?? '';
$post_id = $_GET['post_id'] ?? null;
$comment_id = $_GET['comment_id'] ?? null;
$reported_username = $_GET['username'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>KyusiEsportsCommunity - Report</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link rel="stylesheet" href="css/report.css">
    
    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/feedback.css" rel="stylesheet">
    
    <style>
        body { background-color: white; }
        .capsule {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            background-color: black;
            color: white;
            font-size: 0.9em;
            margin-top: 10px;
        }
        .border-black {
            border: 2px solid black;
            border-radius: 15px;
        }
        .dropdown-menu {
            max-height: 150px;
            overflow-y: auto;
        }
        #reportSuccessMessage {
            background-color: white;
            border: 2px solid #00FF00;
            border-radius: 15px;
            padding: 20px;
        }



        html, body {
            overflow-x: hidden !important;
            width: 100%;
            position: relative;
            margin: 0;
            padding: 0;
        }

        .container-fluid {
            width: 100% !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            overflow-x: hidden !important;
        }

        .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
    </style>
</head>

<body>
    <?php include 'components/header.php'; ?>

    <div class="container mt-5">
        <h2 style="color: black; margin-bottom: 20px;">REPORT</h2>
        
        <!-- Success message (initially hidden) -->
        <div id="reportSuccessMessage" style="display: none;" class="alert alert-success">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-2" style="color: #00FF00; font-size: 24px;"></i>
                <div>THANK YOU! Your submission has been received</div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <form method="POST" action="report.php" id="reportForm">
                    <?php if ($post_id): ?>
                        <input type="hidden" name="post_id" value="<?= htmlspecialchars($post_id) ?>">
                    <?php endif; ?>
                    <?php if ($comment_id): ?>
                        <input type="hidden" name="comment_id" value="<?= htmlspecialchars($comment_id) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="reported_user_id" value="<?= htmlspecialchars($reported_user_id) ?>">
                    
                    <!-- Dropdown for reason selection -->
                    <div class="dropdown mb-3">
                        <button class="btn dropdown-toggle border-black w-100 d-flex align-items-center justify-content-between p-3 fw-bold" 
                                type="button" id="dropdownMenuButton" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false" 
                                style="color: black;">
                            <span class="d-flex align-items-center">GENERAL</span>
                        </button>
                        <ul class="dropdown-menu w-100" aria-labelledby="dropdownMenuButton">
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('BULLYING OR HARASSMENT')">BULLYING OR HARASSMENT</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('HATE SPEECH OR OFFENSIVE LANGUAGE')">HATE SPEECH OR OFFENSIVE LANGUAGE</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('INAPPROPRIATE CONTENT')">INAPPROPRIATE CONTENT</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('MISINFORMATION OR FAKE NEWS')">MISINFORMATION OR FAKE NEWS</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('OTHER')">OTHER</a></li>
                        </ul>
                    </div>

                    <!-- Reported user's name -->
                    <div class="mb-3">
                        <input type="text" class="form-control border-black p-3" 
                               id="reportName" value="<?= htmlspecialchars($reported_username) ?>" 
                               readonly>
                    </div>

                    <!-- Details -->
                    <div class="mb-3">
                        <textarea class="form-control border-black" 
                                  name="details" rows="10" 
                                  placeholder="Add more details(Optional)"></textarea>
                    </div>

                    <!-- Hidden reason field that will be updated by JavaScript -->
                    <input type="hidden" name="reason" id="selectedReason" value="GENERAL">

                    <!-- Submit Button -->
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn capsule mb-5 p-2 px-4">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'components/feedback-modal.php'; ?>




    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <script>
    document.getElementById('reportForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const form = this;
        
        fetch('report.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Hide the form first
                form.style.display = 'none';
                
                // Show success message
                const successMessage = document.getElementById('reportSuccessMessage');
                successMessage.style.display = 'flex';
                
                // Redirect after 1 second
                setTimeout(() => {
                    window.location.href = 'CONTACT.php';
                }, 1000);
            } else {
                alert(data.message || 'Error submitting report');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error submitting report');
        });
    });

    function selectOption(option) {
        document.querySelector('#dropdownMenuButton span').textContent = option;
        document.getElementById('selectedReason').value = option;
    }
    </script>
    <script src="js/feedback.js"></script>
</body>
</html>
