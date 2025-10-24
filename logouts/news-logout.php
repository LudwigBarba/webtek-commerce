<?php
session_start();
require_once '../admin/config/dbcon.php';

// Define base path for includes
$basePath = '../';

// If user is already logged in, redirect to index.php
if (isset($_SESSION['user_id'])) {
    header("Location: ../NEWS.php");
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
    <meta name="viewport" content="width=device-width, initial-scale=1">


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
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">

    <style>
        html, body {
            overflow-x: hidden;
            width: 100%;
            position: relative;
            margin: 0;
            padding: 0;
            background-color: white;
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

        .btn-dark:hover {
            background-color: #6B0000 !important;
            border-color: white !important;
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
<style>
.password-container {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    z-index: 10;
    color: white;
    padding: 5px;
}

.password-toggle i {
    font-size: 18px;
}

.form-control {
    padding-right: 40px !important;
}
</style>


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
             <a href="../TEAMS.php" class="nav-item nav-link">SERVICES</a>
             <a href="../NEWS.php" class="nav-item nav-link active">GALLERY</a>
                 <a href="../CONTACT.php" class="nav-item nav-link">CONTACT</a>
                <a href="../about.php" class="nav-item nav-link">ABOUT US</a>
           
              
          
             
                <!-- LOGIN button with white border -->
                <a href="#" class="nav-item nav-link btn btn-primary rounded-0 py-1 px-3 text-center border border-white" style="background-color: #1E1D1D;" data-bs-toggle="modal" data-bs-target="#LOGINMODAL">LOGIN</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->


    <div class="container-fluid mb-5">
        <div class="row justify-content-center ">
            <div class="col-lg-5 col-md-8 col-sm-10 text-center py-4 animated slideInDown" style="background-color: rgba(0, 0, 0, 1); border: 2px solid white; border-radius: 10px; overflow: hidden;">
                <h1 class="display-4 text-uppercase text-white animated slideInDown">GALLERY</h1>
            </div>
        </div>
    </div>
    
    <div class="container my-5">
        <div class="row row-cols-1 row-cols-md-1 row-cols-lg-3 g-4">
            <?php foreach ($announcements as $announcement): ?>
            <div class="col">
                <div class="card h-100 bg-dark text-white wow fadeInUp" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#galleryModal<?= $announcement['id'] ?>">
                    <img src="../<?= $announcement['image_path'] ?>" class="card-img-top" alt="News Image" style="height: 200px; object-fit: cover;">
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
                            <img src="../<?= $announcement['image_path'] ?>" class="img-fluid mb-3" alt="News Image" style="width: 100%; max-height: 400px; object-fit: contain;">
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
    
    <!-- <div class="d-flex justify-content-center py-5 mt-4">
        <a href="../tournaments.php" class="btn btn-dark text-white border border-white mb-5 px-5">See More</a>
    </div> -->


<!--     
    <div class="container-fluid my-0 py-4" style="background-color: rgba(140, 4, 2, 1);">
        <div class="d-flex justify-content-evenly flex-wrap align-items-center"> 
            <div>
                <a href="https://www.twitch.tv/" target="_blank"><img src="../IMG2/twitch.png" alt="twitch" class="img-fluid"></a>
            </div>
            <div>
                <a href="https://www.monsterenergy.com/en-us/" target="_blank"><img src="../IMG2/monster.png" alt="monster" class="img-fluid"></a>
            </div>
            <div>
                <a href="https://www.razer.com/ap-en?srsltid=AfmBOor4ACs_tDuIdjOL55bAyVwQzD2kSP4-dCdCvUuiG6s2OJYB1UXW" target="_blank"><img src="../IMG2/razer.png" alt="razer" class="img-fluid"></a>
            </div>
            <div>
                <a href="https://secretlab.sg/" target="_blank"><img src="../IMG2/secretlab.png" alt="secretlab" class="img-fluid"></a>
            </div>
            <div>
                <a href="https://www.riotgames.com/en" target="_blank"><img src="../IMG2/riotgames.png" alt="riotgames" class="img-fluid"></a>
            </div>
            <div>
                <a href="https://discord.com/" target="_blank"><img src="../IMG2/discord.png" alt="discord" class="img-fluid"></a>
            </div>
        </div>
    </div> -->
    <?php include '../components/auth-modals.php'; ?>
   
    <!-- Footer -->
 


    <!-- Back to Top -->
 <?php include __DIR__ . '/../components/contact-modal.php'; ?>





















    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../lib/wow/wow.min.js"></script>
    <script src="../lib/easing/easing.min.js"></script>
    <script src="../lib/waypoints/waypoints.min.js"></script>
    <script src="../lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="../js/main.js"></script>




<!-- Add SweetAlert2 CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>




$('#LOGINMODAL').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false);
});


$('#registerModal').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false); 
});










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
                    // Redirect to about.php
                    window.location.href = '../NEWS.php';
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



// Login Modal: Password toggle
const passwordFieldLogin = document.getElementById('inputPassword1');
const eyeSlashIconLogin = document.getElementById('eye-slash-login');
const eyeOpenIconLogin = document.getElementById('eye-open-login');

// Register Modal: Password toggle
const passwordFieldRegister = document.getElementById('inputPassword2');
const eyeSlashIconRegister = document.getElementById('eye-slash-register');
const eyeOpenIconRegister = document.getElementById('eye-open-register');

// Function to toggle password visibility in Login Modal
document.querySelector('#eye-slash-login').parentElement.addEventListener('click', function() {
    if (passwordFieldLogin.type === "password") {
        passwordFieldLogin.type = "text";
        eyeSlashIconLogin.classList.add('d-none');
        eyeOpenIconLogin.classList.remove('d-none');
    } else {
        passwordFieldLogin.type = "password";
        eyeOpenIconLogin.classList.add('d-none');
        eyeSlashIconLogin.classList.remove('d-none');
    }
});

// Function to toggle password visibility in Register Modal
document.querySelector('#eye-slash-register').parentElement.addEventListener('click', function() {
    if (passwordFieldRegister.type === "password") {
        passwordFieldRegister.type = "text";
        eyeSlashIconRegister.classList.add('d-none');
        eyeOpenIconRegister.classList.remove('d-none');
    } else {
        passwordFieldRegister.type = "password";
        eyeOpenIconRegister.classList.add('d-none');
        eyeSlashIconRegister.classList.remove('d-none');
    }
});











</script>

<script>
function initializePasswordToggles() {
    // For login password
    const loginPasswordInput = document.getElementById('inputPasswordLogin');
    const loginEyeSlash = document.getElementById('eye-slash-login');
    const loginEyeOpen = document.getElementById('eye-open-login');

    if (loginEyeSlash && loginEyeOpen && loginPasswordInput) {
        loginEyeSlash.addEventListener('click', function() {
            loginPasswordInput.type = 'text';
            loginEyeSlash.classList.add('d-none');
            loginEyeOpen.classList.remove('d-none');
        });

        loginEyeOpen.addEventListener('click', function() {
            loginPasswordInput.type = 'password';
            loginEyeSlash.classList.remove('d-none');
            loginEyeOpen.classList.add('d-none');
        });
    }

    // For register password
    const registerPasswordInput = document.getElementById('inputPasswordRegister');
    const registerEyeSlash = document.getElementById('eye-slash-register');
    const registerEyeOpen = document.getElementById('eye-open-register');

    if (registerEyeSlash && registerEyeOpen && registerPasswordInput) {
        registerEyeSlash.addEventListener('click', function() {
            registerPasswordInput.type = 'text';
            registerEyeSlash.classList.add('d-none');
            registerEyeOpen.classList.remove('d-none');
        });

        registerEyeOpen.addEventListener('click', function() {
            registerPasswordInput.type = 'password';
            registerEyeSlash.classList.remove('d-none');
            registerEyeOpen.classList.add('d-none');
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initializePasswordToggles();
});
</script>





















    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../lib/wow/wow.min.js"></script>
    <script src="../lib/easing/easing.min.js"></script>
    <script src="../lib/waypoints/waypoints.min.js"></script>
    <script src="../lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="../js/main.js"></script>




<!-- Add SweetAlert2 CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>




$('#LOGINMODAL').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false);
});


$('#registerModal').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false); 
});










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
                    // Redirect to about.php
                    window.location.href = '../NEWS.php';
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



// Login Modal: Password toggle
const passwordFieldLogin = document.getElementById('inputPassword1');
const eyeSlashIconLogin = document.getElementById('eye-slash-login');
const eyeOpenIconLogin = document.getElementById('eye-open-login');

// Register Modal: Password toggle
const passwordFieldRegister = document.getElementById('inputPassword2');
const eyeSlashIconRegister = document.getElementById('eye-slash-register');
const eyeOpenIconRegister = document.getElementById('eye-open-register');

// Function to toggle password visibility in Login Modal
document.querySelector('#eye-slash-login').parentElement.addEventListener('click', function() {
    if (passwordFieldLogin.type === "password") {
        passwordFieldLogin.type = "text";
        eyeSlashIconLogin.classList.add('d-none');
        eyeOpenIconLogin.classList.remove('d-none');
    } else {
        passwordFieldLogin.type = "password";
        eyeOpenIconLogin.classList.add('d-none');
        eyeSlashIconLogin.classList.remove('d-none');
    }
});

// Function to toggle password visibility in Register Modal
document.querySelector('#eye-slash-register').parentElement.addEventListener('click', function() {
    if (passwordFieldRegister.type === "password") {
        passwordFieldRegister.type = "text";
        eyeSlashIconRegister.classList.add('d-none');
        eyeOpenIconRegister.classList.remove('d-none');
    } else {
        passwordFieldRegister.type = "password";
        eyeOpenIconRegister.classList.add('d-none');
        eyeSlashIconRegister.classList.remove('d-none');
    }
});











</script>















</body>

</html>