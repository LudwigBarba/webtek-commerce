<?php
session_start();

require_once 'admin/config/dbcon.php';
$parent_page = 'TEAMS.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/teams-logout.php"); 
    exit();
}

// Fetch games and their players
$sql = "SELECT * FROM games ORDER BY created_at DESC";
$result = $conn->query($sql);
$games = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $games[] = $row;
    }
}

// Fetch players for each game
$players = [];
foreach ($games as $game) {
    $sql = "SELECT * FROM players WHERE game_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $game['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $players[$game['id']] = [];
    while ($row = $result->fetch_assoc()) {
        $players[$game['id']][] = $row;
    }
}

// Add this after your existing player queries
$videos = [];
foreach ($games as $game) {
    $sql = "SELECT * FROM videos WHERE game_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $game['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $videos[$game['id']] = [];
    while ($row = $result->fetch_assoc()) {
        $videos[$game['id']][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>WEBTEK</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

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

    <!-- Add this CSS in the head section, after your existing styles -->
    <style>
        html, body {
            overflow-x: hidden !important;
            width: 100%;
            position: relative;
            margin: 0;
            padding: 0;
            max-width: 100vw; /* Add this */
            background-Color: white;
        }

        .container-fluid {
            width: 100% !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            overflow-x: hidden !important;
            margin: 0 !important; /* Add this */
        }

        .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
            width: 100% !important; /* Add this */
        }

        .service-item {
            position: relative;
            transition: transform 0.3s ease;
        }

        .service-item:hover {
            transform: scale(1.05);
        }

        .service-item:hover .hover-text {
            opacity: 1;
        }

        .game-card {
            position: relative;
            cursor: pointer;
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .game-card:hover {
            transform: scale(1.05);
        }

        .game-card img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 15px;
        }

        .hover-text {
            position: absolute;
            width: 100%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: rgba(107, 0, 0, 1);   
            color: white;
            padding: 20px;
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }

        .game-card:hover .hover-text {
            opacity: 1;
        }

        .team-member-container {
            background: #2E2E2E;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .team-member-container:hover {
            transform: translateY(-5px);
        }

        .team-member-container img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .team-member-container h4 {
            color: white;
            margin-bottom: 5px;
            font-size: 1.5rem;
        }

        .team-member-container p {
            color: #aaa;
            margin: 0;
        }

        #teamMembersModal .modal-content {
            background-color: #1E1E1E;
            border: none;
            border-radius: 15px;
        }

        #teamMembersModal .modal-header {
            border-bottom: 1px solid #333;
            padding: 20px;
        }

        #teamMembersModal .modal-title {
            font-size: 24px;
            font-weight: bold;
            width: 100%;
            text-align: center;
        }

        #teamMembersModal .btn-close {
            filter: invert(1);
            opacity: 0.7;
        }

        #teamMembersModal .btn-close:hover {
            opacity: 1;
        }

        #teamMembersModal .modal-body {
            padding: 30px;
        }

        .game-card {
            cursor: pointer;
            border-radius: 15px;
            overflow: hidden;
            position: relative;
            transition: transform 0.3s ease;
        }

        .game-card:hover {
            transform: scale(1.05);
        }

        .game-card img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 15px;
        }


        .team-member-card {
            background: #2E2E2E;
            border-radius: 15px;
            padding: 20px;
            transition: transform 0.3s ease;
        }

        .team-member-card:hover {
            transform: translateY(-5px);
        }

        #teamMembersModal .modal-content {
            background-color: #1E1E1E;
            border: none;
            border-radius: 15px;
        }

        #teamMembersModal .modal-header {
            border-bottom: 1px solid #333;
        }

        #teamMembersModal .modal-title {
            font-size: 24px;
            font-weight: bold;
            width: 100%;
            text-align: center;
        }

        .video-container {
            transition: transform 0.3s ease;
        }

        .video-container:hover {
            transform: scale(1.05);
        }

        #teamMembersModal .modal-dialog {
            max-width: 90vw;
        }

        .modal-body {
            max-height: 80vh;
            overflow-y: auto;
        }

        /* Custom Scrollbar Styles */
        .modal-body::-webkit-scrollbar {
            width: 8px;
        }

        .modal-body::-webkit-scrollbar-track {
            background: #1E1E1E;
            border-radius: 10px;
        }

        .modal-body::-webkit-scrollbar-thumb {
            background: #6B0000;
            border-radius: 10px;
            border: 2px solid #1E1E1E;
        }

        .modal-body::-webkit-scrollbar-thumb:hover {
            background: #8C0402;
        }

        /* For Firefox */
        .modal-body {
            scrollbar-width: thin;
            scrollbar-color: #6B0000 #1E1E1E;
        }

        /* Update modal body styles */
        .modal-body {
            max-height: 80vh;
            overflow-y: auto;
            padding: 30px;
            scroll-behavior: smooth;
        }

        /* Ensure content doesn't touch scrollbar */
        #teamMembersContainer,
        #highlightsContainer {
            padding-right: 5px;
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
   <?php include 'components/auth-modals.php'; ?>
    <!-- Navbar End -->





    <!-- Service Start -->
    <div class="container-fluid ">
        <!-- Separate section for the title -->
        <div class="row">
            <div class="col-lg-12" style="padding: 0 48px !important;">
                <div class="section-title text-start mb-5" style="margin-left: 20px;">
                    <h1 style="color: black;" class="display-4 text-uppercase animated slideInDown">WEBTEK SERVICES</h1>
                </div>
            </div>
        </div>
    </div>

        <div class="container" style="height: 100vh !important; margin: 48px !important;">
            <div class="row g-4">
                <?php foreach ($games as $game): ?>
                    <div class="col-xl-4 col-lg-6 col-md-6 wow fadeInUp" data-wow-delay="0.1s">
                        <div class="service-item position-relative d-flex h-100">
                            <div class="game-card w-100" onclick="showTeamMembers(<?= $game['id'] ?>)">
                                <img src="<?= htmlspecialchars($game['icon_path']) ?>" 
                                     alt="<?= htmlspecialchars($game['title']) ?>" 
                                     class="w-100">
                                <div class="hover-text">
                                    <h5><?= htmlspecialchars($game['title']) ?></h5>
                                    <p>Click to view team members</p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        
    <!-- Service End -->
    
 
    <?php include 'components/chatbot.php'; ?>

      
        
        <!-- Chatbot Image -->
        <!-- <div class="col-md-3 d-flex justify-content-end footer-chatbot">
            <div class="d-flex align-items-center">
                <div class="feedback-wrapper position-relative">
                    <img src="IMG2/feedback.png" alt="" style="height: 100px; width: auto;" class="ms-4 feedback-img" data-bs-toggle="modal" data-bs-target="#feedbackModal">
                </div>
                <img src="IMG2/chatbot.png" alt="" style="max-height: 200px; width: auto;">
            </div>
        </div>
    </div>
</div> -->
        



    <!-- Back to Top -->
  <?php include 'components/contact-modal.php'; ?>


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>


    <script>
    function showTeamMembers(gameId) {
        // Get all data
        const games = <?= json_encode($games) ?>;
        const players = <?= json_encode($players) ?>;
        const videos = <?= json_encode($videos) ?>;
        
        const game = games.find(g => g.id == gameId);
        const teamMembers = players[gameId] || [];
        const gameVideos = videos[gameId] || [];
        
        // Update modal title
        document.getElementById('teamTitle').textContent = game.title + ' Team Members';
        
        // Generate HTML for team members
        const container = document.getElementById('teamMembersContainer');
        container.innerHTML = teamMembers.map(player => `
            <div class="col" style="min-width: 200px; max-width: 220px;">
                <div class="team-member-card">
                    <div class="text-center">
                        <img src="${player.image_path}" 
                             alt="${player.name}" 
                             class="img-fluid mb-3" 
                             style="height: 200px; width: 200px; object-fit: cover; border-radius: 10px;">
                        <h4 class="text-white">${player.name}</h4>
                        <p class="text-white-50">${player.role}</p>
                    </div>
                </div>
            </div>
        `).join('');

        // Generate HTML for highlights
        const highlightsContainer = document.getElementById('highlightsContainer');
        if (gameVideos.length > 0) {
            highlightsContainer.innerHTML = gameVideos.map(video => `
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="video-container">
                        ${video.video_url.includes('youtube.com') || video.video_url.includes('youtu.be') 
                            ? `<iframe 
                                src="${getEmbedUrl(video.video_url)}"
                                class="w-100"
                                style="height: 250px; border-radius: 10px;"
                                frameborder="0"
                                allowfullscreen>
                               </iframe>`
                            : `<video 
                                src="${video.video_url}"
                                class="w-100"
                                style="height: 250px; border-radius: 10px;"
                                controls>
                               </video>`
                        }
                        <h5 class="text-white mt-2">${video.title}</h5>
                    </div>
                </div>
            `).join('');
        } else {
            highlightsContainer.innerHTML = '<div class="col-12 text-center text-white">No highlights available yet.</div>';
        }
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('teamMembersModal'));
        modal.show();
    }

    // Helper function to convert YouTube URLs to embed URLs
    function getEmbedUrl(url) {
        if (url.includes('youtube.com/watch?v=')) {
            return url.replace('watch?v=', 'embed/');
        } else if (url.includes('youtu.be/')) {
            return url.replace('youtu.be/', 'youtube.com/embed/');
        }
        return url;
    }
    </script>

    <!-- Team Members Modal -->
    <div class="modal fade" id="teamMembersModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content bg-dark">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-white" id="teamTitle"></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Team Members Section -->
                    <div class="row justify-content-center" id="teamMembersContainer">
                        <!-- Team members will be loaded here -->
                    </div>

                    <!-- Highlights Section -->
                    <div class="mt-5">
                        <h3 class="text-white mb-4">Team Highlights</h3>
                        <div class="row" id="highlightsContainer">
                            <!-- Highlights will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</html>