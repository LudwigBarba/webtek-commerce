<?php
session_start();
require_once '../admin/config/dbcon.php';

// If user is already logged in, redirect to index.php
if (isset($_SESSION['user_id'])) {
    header("Location: ../TEAMS.php");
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

// Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $email = trim($_POST['email']);
    $displayName = trim($_POST['displayName']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    try {
        // Basic validation
        if (empty($email) || empty($displayName) || empty($username) || empty($password)) {
            throw new Exception('Please fill in all required fields.');
        }

        // Email format validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }

        // Check if email already exists
        $checkEmail = $conn->prepare("SELECT Email FROM users WHERE Email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        if ($checkEmail->get_result()->num_rows > 0) {
            throw new Exception('This email is already registered.');
        }

        // Check if username already exists
        $checkUsername = $conn->prepare("SELECT Username FROM users WHERE Username = ?");
        $checkUsername->bind_param("s", $username);
        $checkUsername->execute();
        if ($checkUsername->get_result()->num_rows > 0) {
            throw new Exception('This username is already taken.');
        }

        // Password strength validation
        if (strlen($password) < 8) {
            throw new Exception('Password must be at least 8 characters long.');
        }

        // Hash password and insert user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (DisplayName, Username, Password, Email) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $displayName, $username, $hashedPassword, $email);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Your account has been created successfully! Please log in.'
            ]);
        } else {
            throw new Exception('Error creating account: ' . $stmt->error);
        }

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit();
}

// Login

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['email'];
    $password = $_POST['password'];

    // Retrieve the user data
    $sql = "SELECT * FROM users WHERE Username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        // Verify password (banned_users check removed)
        if (password_verify($password, $user['Password'])) {
            $_SESSION['user_id'] = $user['Id'];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['displayName'] = $user['DisplayName'];
            $_SESSION['photo'] = $user['Photo'];
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful.',
                'redirect' => '../NEWS.php'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid username or password.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password.'
        ]);
    }
    exit();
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
     <link rel="shortcut icon" href="../IMG2/navicon-logo.png" type="image/x-icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="../lib/animate/animate.min.css" rel="stylesheet">
    <link href="../lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="../css/style.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        /* Team Members Modal Styles */
        #teamMembersModal .modal-dialog {
            max-width: 90vw !important;
        }

        #teamMembersModal .modal-body {
            max-height: 80vh !important;
            overflow-y: auto !important;
            padding: 30px !important;
            scroll-behavior: smooth !important;
        }

        /* Game Card Styles */
        .service-item {
            position: relative;
            height: 100%;
            transition: transform 0.3s ease;
        }

        .service-item:hover {
            transform: scale(1.05);
        }

        .game-card {
            position: relative;
            cursor: pointer;
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease;
            width: 100%;
            height: 300px;
        }

        .game-card img {
            width: 100%;
            height: 100%;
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

        .hover-text h5 {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .hover-text p {
            font-size: 16px;
            margin: 0;
        }

        .game-card:hover .hover-text {
            opacity: 1;
        }

        /* Team Member Card Styles */
        .team-member-card {
            background: #2E2E2E;
            border-radius: 15px;
            padding: 20px;
            transition: transform 0.3s ease;
        }

        .team-member-card:hover {
            transform: translateY(-5px);
        }

        .video-container {
            transition: transform 0.3s ease;
        }

        .video-container:hover {
            transform: scale(1.05);
        }

        /* General Page Styles */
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

        /* Container styles */
        .container {
            height: 100vh !important;
            margin: 48px !important;
        }

        .col-lg-12 {
            padding: 0 48px !important;
        }

        .section-title {
            margin-left: 20px;
        }

        /* Modal Styles */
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

        #teamMembersModal .btn-close {
            filter: invert(1);
            opacity: 0.7;
        }

        #teamMembersModal .btn-close:hover {
            opacity: 1;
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
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a href="../index.php" class="navbar-brand ms-4 ms-lg-0">
            <h1 class="mb-0 text-primary text-uppercase">
                <img src="../IMG2/WEBTEKlogo.jpg" alt="logo"  style="width: 250px; height: 50px;">
            </h1>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-center">
                <a href="../index.php" class="nav-item nav-link">Home</a>
                 <a href="../SHOP.php" class="nav-item nav-link">SHOP</a>
                <a href="../TEAMS.php" class="nav-item nav-link active">SERVICES</a>
                <a href="../NEWS.php" class="nav-item nav-link">GALLERY</a>
                <a href="../CONTACT.php" class="nav-item nav-link">CONTACT</a>
                <a href="../about.php" class="nav-item nav-link">ABOUT US</a>
       
             
               
                <!-- LOGIN button with white border -->
                <a href="#" class="nav-item nav-link btn btn-primary rounded-0 py-1 px-3 text-center border border-white" style="background-color: #1E1D1D;" data-bs-toggle="modal" data-bs-target="#LOGINMODAL">LOGIN</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->





    <!-- Service Start -->
    <div class="container-fluid">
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
                            <img src="../<?= htmlspecialchars($game['icon_path']) ?>" 
                                 alt="<?= htmlspecialchars($game['title']) ?>" 
                                 class="w-100">
                            <div class="hover-text">
                                <h5><?= htmlspecialchars($game['title']) ?></h5>
                                <p>See more</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <!-- Service End -->

    <!-- Back to Top -->
    <!-- <a href="#" class="btn btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a> -->

    <!-- Team Members Modal -->
    <div class="modal fade" id="teamMembersModal" tabindex="-1" aria-labelledby="teamMembersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content bg-dark">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-white" id="teamTitle"></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="container-fluid">
                        <h4 class="text-white mb-4">All projects</h4>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4" id="teamMembersContainer">
                            <!-- Team members will be dynamically inserted here -->
                        </div>
                        
                        <h4 class="text-white mb-4 mt-5">Projects Highlights</h4>
                        <div class="row" id="highlightsContainer">
                            <!-- Highlights will be dynamically inserted here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php include '../components/contact-modal.php'; ?>
    <!-- Include auth modals -->
    <?php include '../components/auth-modals.php'; ?>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../lib/wow/wow.min.js"></script>
    <script src="../lib/easing/easing.min.js"></script>
    <script src="../lib/waypoints/waypoints.min.js"></script>
    <script src="../lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="../js/main.js"></script>

    <!-- Add SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    // Login form submission
    $('#form1').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            type: 'POST',
            url: window.location.pathname,
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Show success message
                    Swal.fire({
                        title: 'Welcome Back!',
                        text: response.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        background: '#ffffff',
                        color: '#000000'
                    }).then(() => {
                        window.location.href = '../TEAMS.php';
                    });
                } else {
                    // Show error message
                    Swal.fire({
                        title: 'Error',
                        text: response.message,
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                }
            }
        });
    });

    // Registration form submission
    $('#form2').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            type: 'POST',
            url: window.location.pathname,
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Show success message
                    Swal.fire({
                        title: 'Welcome to Kyusi Esports!',
                        text: response.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        background: '#ffffff',
                        color: '#000000'
                    }).then(() => {
                        // Properly close the registration modal
                        $('#registerModal').modal('hide');
                        // Remove modal backdrop if it exists
                        $('.modal-backdrop').remove();
                        // Reset body classes
                        $('body').removeClass('modal-open');
                        // Clear any inline styles added by Bootstrap
                        $('body').removeAttr('style');
                        // Clear the form
                        $('#form2')[0].reset();
                        // Show login modal
                        $('#LOGINMODAL').modal('show');
                    });
                } else {
                    // Show error message
                    Swal.fire({
                        title: 'Error',
                        text: response.message,
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                Swal.fire({
                    title: 'Error',
                    text: 'An error occurred. Please try again.',
                    icon: 'error',
                    confirmButtonColor: '#6B0000',
                    background: '#ffffff',
                    color: '#000000'
                });
            }
        });
    });

    // Team members modal functionality
    function showTeamMembers(gameId) {
        // Get all data
        const games = <?= json_encode($games) ?>;
        const players = <?= json_encode($players) ?>;
        const videos = <?= json_encode($videos) ?>;
        
        const game = games.find(g => g.id == gameId);
        if (!game) return;

        const teamMembers = players[gameId] || [];
        const gameVideos = videos[gameId] || [];
        
        // Get modal elements
        const modal = new bootstrap.Modal(document.getElementById('teamMembersModal'));
        const teamTitle = document.getElementById('teamTitle');
        const teamMembersContainer = document.getElementById('teamMembersContainer');
        const highlightsContainer = document.getElementById('highlightsContainer');

        // Update modal content
        if (teamTitle) teamTitle.textContent = game.title + ' Team Members';
        
        // Generate HTML for team members
        if (teamMembersContainer) {
            teamMembersContainer.innerHTML = teamMembers.length > 0 ? teamMembers.map(player => `
                <div class="col" style="min-width: 200px; max-width: 220px;">
                    <div class="team-member-card">
                        <div class="text-center">
                            <img src="../${player.image_path}" 
                                 alt="${player.name}" 
                                 class="img-fluid mb-3" 
                                 style="height: 200px; width: 200px; object-fit: cover; border-radius: 10px;">
                            <h4 class="text-white">${player.name}</h4>
                            <p class="text-white-50">${player.role}</p>
                        </div>
                    </div>
                </div>
            `).join('') : '<div class="col-12 text-center text-white">No Projects yet.</div>';
        }
        
        // Generate HTML for highlights
        if (highlightsContainer) {
            highlightsContainer.innerHTML = gameVideos.length > 0 ? gameVideos.map(video => `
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
            `).join('') : '<div class="col-12 text-center text-white">No highlights available yet.</div>';
        }
        
        // Show the modal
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
</body>

</html>