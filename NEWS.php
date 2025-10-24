<?php
session_start();
require_once 'admin/config/dbcon.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/news-logout.php"); 
    exit();
}

// Fetch news announcements
$type = 'news';
$sql = "SELECT * FROM announcements WHERE type = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();
$announcements = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Webtek Philippines Corporation</title>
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
            overflow-x: hidden;
            width: 100%;
            position: relative;
            margin: 0;
            padding: 0;
            background-color: WHITE;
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
            cursor: pointer;
            border-color: rgba(255, 255, 255, 0.3);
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
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
        }

        .card-text {
            color: #CCCCCC;
        }

        .btn-dark:hover {
            background-color: #6B0000 !important;
            border-color: white !important;
        }

        /* Modal styles */
        .modal-content {
            background-color: #1E1E1E !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .modal-header {
            border-bottom-color: rgba(255, 255, 255, 0.1);
        }

        .modal-body img {
            border-radius: 4px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.3);
        }

        .btn-close-white {
            filter: brightness(0) invert(1);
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

    <!-- Header Start -->
    <div class="container-fluid mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-8 col-sm-10 text-center py-4 animated slideInDown" style="background-color: rgba(0, 0, 0, 1); border: 2px solid white; border-radius: 10px; overflow: hidden;">
                <h1 class="display-4 text-uppercase text-white animated slideInDown">GALLERY</h1>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- News Section -->
    <div class="container my-5">
        <div class="row row-cols-1 row-cols-md-1 row-cols-lg-3 g-4">
            <?php foreach ($announcements as $announcement): ?>
            <div class="col">
                <div class="card h-100 bg-dark text-white wow fadeInUp" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#galleryModal<?= $announcement['id'] ?>">
                    <img src="<?= $announcement['image_path'] ?>" class="card-img-top" alt="News Image" style="height: 200px; object-fit: cover;">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($announcement['title']) ?></h5>
                        <p class="card-text"><?= mb_substr(htmlspecialchars($announcement['content']), 0, 100) ?>...</p>
                    </div>
                </div>
            </div>

            <!-- Modal for each announcement -->
            <div class="modal fade" id="galleryModal<?= $announcement['id'] ?>" tabindex="-1" aria-labelledby="galleryModalLabel<?= $announcement['id'] ?>" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content bg-dark text-white">
                        <div class="modal-header border-bottom border-secondary">
                            <h5 class="modal-title" id="galleryModalLabel<?= $announcement['id'] ?>"><?= htmlspecialchars($announcement['title']) ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <img src="<?= $announcement['image_path'] ?>" class="img-fluid mb-3" alt="News Image" style="width: 100%; max-height: 400px; object-fit: contain;">
                            <p class="text-white"><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                            <?php if (!empty($announcement['url'])): ?>
                            <div class="text-center mt-3">
                                <a href="<?= htmlspecialchars($announcement['url']) ?>" class="btn btn-primary" target="_blank">Read More</a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

  <?php include 'components/chatbot.php'; ?>
    <!-- Footer -->
  
    <?php include 'components/feedback-modal.php'; ?>
   



    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/feedback.js"></script>
</body>
</html>