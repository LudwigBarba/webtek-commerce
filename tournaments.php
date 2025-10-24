<?php
require_once 'admin/config/dbcon.php';
session_start();

// Check if user is NOT logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/tournaments-logout.php");
    exit();
}

// Add logout handler
if (isset($_GET['logout'])) {
    // Destroy all session data
    session_destroy();
    session_unset();
    
    // Clear session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time()-3600, '/');
    }
    
    // Redirect to homepage
    header("Location: index.php");
    exit();
}

// Fetch tournament announcements
$type = 'tournament';
$sql = "SELECT * FROM announcements WHERE type = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();
$announcements = $result->fetch_all(MYSQLI_ASSOC);

// Add error logging
if (!$result) {
    error_log("Error fetching tournaments: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>KyusiEsportsCommunity</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Favicon -->
    <link href="img/K.png" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/feedback.css" rel="stylesheet">

    <style>
        html, body {
            height: 100%;
            margin: 0;
            background-color: black;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .main-content {
            flex: 1 0 auto;
        }

        .footer {
            flex-shrink: 0;
            width: 100%;
        }

        /* Maintain your existing responsive styles */
        @media (max-width: 768px) {
            .footer {
                padding: 20px 0;
            }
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

        .card {
            transition: transform 0.3s ease;
            background-color: #1E1E1E !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-img-top {
            height: 200px;
            object-fit: cover;
        }

        .card-body {
            background-color: #1E1E1E;
        }

        .card-title {
            color: white;
        }

        .card-text {
            color: #CCCCCC;
        }

        .btn-dark:hover {
            background-color: #6B0000 !important;
            border-color: white !important;
        }

        @keyframes pulse {
            0% { transform: scale(1.1); }
            50% { transform: scale(1); }
            100% { transform: scale(1.1); }
        }

        .feedback-icon {
            font-size: 2em;
            cursor: pointer;
            transition: transform 0.3s ease-in-out;
            filter: drop-shadow(0 0 2px rgba(0,0,0,0.1));
        }

        .fa-3x.feedback-icon {
            font-size: 3em !important;
        }

        .feedback-icon:hover {
            filter: drop-shadow(0 0 4px rgba(0,0,0,0.2));
        }

        .feedback-icon.selected {
            opacity: 1 !important;
            transform: scale(1.1);
            filter: drop-shadow(0 0 8px rgba(255,215,0,0.5));
        }

        .active-button {
            color: white;
            background-color: #6c757d; /* Adjust color as needed */
            border: 2px solid #6c757d;
            border-radius: 10px;
            font-size: 2rem;
            font-weight: bold;
            word-break: break-word;
        }

        .selected-card {
            border: 2px solid #FFD700 !important;
            box-shadow: 0 0 10px rgba(255, 215, 0, 0.5) !important;
        }
    </style>
</head>

<body>
    <!-- Spinner Start -->
    <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-grow text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>
    <!-- Spinner End -->

    <!-- Navbar Start -->
    <?php include 'components/header.php'; ?>
    <!-- Navbar End -->

    <!-- Main Content Start -->
    <div class="main-content">
        <!-- TOURNAMENTS -->
        <div class="container-fluid mb-5">
            <div class="d-flex justify-content-center">
                <button class="btn py-4 px-5" disabled
                        style="color: white; background-color: black; border: 2px solid white; border-radius: 10px; font-size: 2rem; font-weight: bold; word-break: break-word;">
                    TOURNAMENTS
                </button>
            </div>
        </div>
        <!-- TOURNAMENTS END -->

        <div class="container my-5">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php foreach ($announcements as $announcement): ?>
                    <div class="col">
                        <div class="card h-100 wow fadeInUp" data-wow-delay="0.1s">
                            <?php if (!empty($announcement['url'])): ?>
                                <a href="<?= htmlspecialchars($announcement['url']) ?>" target="_blank">
                            <?php endif; ?>
                                <img src="<?= htmlspecialchars($announcement['image_path']) ?>" class="card-img-top" alt="Tournament Image">
                            <?php if (!empty($announcement['url'])): ?>
                                </a>
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($announcement['title']) ?></h5>
                                <p class="card-text"><?= htmlspecialchars($announcement['content']) ?></p>
                                <?php if (!empty($announcement['url'])): ?>
                                    <a href="<?= htmlspecialchars($announcement['url']) ?>" class="btn btn-dark" target="_blank">Read More</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <!-- Main Content End -->

    <!-- Footer Start -->
    <?php include 'components/footer.php'; ?>
    <!-- Footer End -->

    <!-- Include Auth Modals -->
    <?php include 'components/auth-modals.php'; ?>
    <?php include 'components/feedback-modal.php'; ?>
   

    <!-- Back to Top -->
    <a href="#" class="btn btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>

    <script>
    $(document).ready(function() {
        // Logout confirmation
        $('#logoutBtn').on('click', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Are you sure you want to logout?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#6B0000',
                cancelButtonColor: '#7F7F7F',
                confirmButtonText: 'Yes, logout',
                background: '#ffffff',
                color: '#000000',
                iconColor: '#6B0000'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?logout=true';
                }
            });
        });
    });
    </script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const radioButtons = document.querySelectorAll('input[name="announcementRadio"]');
        if (radioButtons.length > 0) {
            radioButtons.forEach(radio => {
                radio.addEventListener('click', function(e) {
                    // Remove selected class from all cards
                    document.querySelectorAll('.card').forEach(card => {
                        card.classList.remove('selected-card');
                    });

                    // Add selected class to the chosen card
                    if (this.checked) {
                        const card = this.closest('.col').querySelector('.card');
                        card.classList.add('selected-card');
                    }
                });
            });
        }
    });
    </script>
</body>
</html>