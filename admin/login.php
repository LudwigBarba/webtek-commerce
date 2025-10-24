<?php
session_start();

// If already logged in, redirect to index
if (isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true) {
    header('Location: index.php');
    exit();
}

include('config/dbcon.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $password = $_POST['password'];

    // Add debugging
    error_log("Login attempt for username: " . $username);

    $query = "SELECT * FROM admin WHERE username = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        error_log("User found in database");
        error_log("Stored password: " . $row['password']);
        
        // Check both hashed password and plain text password
        if (password_verify($password, $row['password']) || $password === $row['password']) {
            error_log("Password verified successfully");
            
            $_SESSION['admin_auth'] = true;
            $_SESSION['admin_user'] = [
                'id' => $row['id'],
                'username' => $row['username'],
                'display_name' => $row['display_name']
            ];
            $_SESSION['last_activity'] = time();
            
            // Redirect to stored page or default to index
            $redirect = isset($_SESSION['requested_page']) ? $_SESSION['requested_page'] : 'index.php';
            unset($_SESSION['requested_page']);
            
            echo json_encode(['status' => 'success', 'redirect' => $redirect]);
            exit();
        } else {
            error_log("Password verification failed");
            echo json_encode(['status' => 'error', 'message' => 'Invalid password']);
            exit();
        }
    } else {
        error_log("No user found with username: " . $username);
        echo json_encode(['status' => 'error', 'message' => 'Username not found']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Webtek Admin</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">
    <meta name="viewport" content="width=device-width, initial-scale=1">


    <!-- Favicon -->
    <link href="../IMG2/K.png" rel="icon">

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

    <style>
        /* Reset font settings */
        * {
            font-family: inherit !important;
        }

        /* Super specific font weight overrides */
        .sidebar-brand-text,
        .nav-item span,
        .nav-link span {
            font-weight: 900 !important;
            font-family: 'Arial Black', 'Helvetica Bold', sans-serif !important;
        }

        .sidebar-brand-text {
            font-size: 1.4rem !important;
            font-weight: 900 !important;
            font-family: 'Arial Black', 'Helvetica Bold', sans-serif !important;
            letter-spacing: 2px !important;
            text-transform: uppercase !important;
        }

        .sidebar-brand-icon img {
            width: 50px;
            height: 50px;
        }

        input::placeholder {
            color: #8C8C8C;
        }

        .carousel-img {
            width: 100%;;
            height: 1000px;
            object-fit: cover;
            object-position: center;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group-text {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            border: none !important;
            background: none !important;
            color: black;
            font-size: 18px;
            z-index: 10;
            pointer-events: auto;
            cursor: pointer;
            padding: 0;
        }

        .input-group .form-control {
            padding-right: 45px !important;
            position: relative;
            z-index: 1;
            width: 100%;
        }

        .custom-input {
          
            color: black;
            
            border-radius: 12px;
        }

        #inputPasswordLogin, #inputPasswordRegister {
            border-radius: 12px; 
        }
    </style>
</head>
<body style="background-color: white;">

    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php" style="background-color: black; text-decoration: none; padding: 15px;">
            <div class="sidebar-brand-icon">
                <img src="../IMG2/webteklogo.jpg" style="width: 150px; height: 50px;">
            </div>
            <div class="sidebar-brand-text mx-3" style="color: white; font-weight: 900 !important;">ADMIN</div>
            <div class="d-md-none" style="position: absolute; right: 1rem;">
                <span id="sidebarToggle" style="color: white; cursor: pointer; font-size: 20px; background: none;"></span>
            </div>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center align-items-center">
            <div class="col-md-5 ">
                <div style="background-color: white; color: #000000; border: 1px solid #000000; border-radius: 20px;">
                    <div class="p-5" style="border-bottom: none;">
                        <h1 class="text-center mt-4 text-dark" style="font-size: 30px; font-family: 'Arial Black', 'Helvetica Bold', sans-serif !important; font-weight: 900 !important; letter-spacing: 1px !important;">
                            LOGIN to WEBTEK </br>ADMIN
                        </h1>
                    </div>
                    <div class="p-5">
                        <form id="form1" class="form-group flex-wrap">
                            <!-- Sign In Form -->
                            <div class="form-input col-lg-12 ">
                                <label for="exampleInputEmail1" class="form-label fs-6 fw-bold" style="color: #000000;">Username</label>
                                <input type="text" id="exampleInputEmail1" name="email" required placeholder="Your username"
                                    class="form-control py-3 ps-3" style="color: black; border: 1px solid #000000; border-radius: 8px;">
                                <div class="invalid-feedback">
                                    Please enter your username.
                                </div>
                            </div>
                            <div class="form-input col-lg-12 my-4">
                                <label for="inputPasswordLogin" class="form-label fs-6 fw-bold">Password</label>
                                <div class="input-group">
                                    <input type="password" id="inputPasswordLogin" required placeholder="Your password"
                                        class="form-control custom-input py-3 ps-3" style="color: black; border: 1px solid black;  border-radius: 8px;">
                                    <span id="eye-icon-login" class="input-group-text">
                                        <i class="bi bi-eye-slash" id="eye-slash-login"></i>
                                        <i class="bi bi-eye d-none" id="eye-open-login"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="d-grid my-4">
                                <button class="btn btn-lg text-uppercase btn-rounded-none fs-6" style="background-color: #000000; color: white; border-radius: 14px;">LOGIN</button>
                            </div>
                            <div id="passwordHelpBlock" class="form-text text-center mt-4">
                                <a href="forgotpassword.php" class="password" style="text-decoration: underline; color: black; margin-top: 15px; display: inline-block;">Forgot Your Password?</a><br>
                                <!-- <a href="#registerModal" data-bs-toggle="modal" role="button" style="text-decoration: underline; color: black;">Create Account?</a> -->
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

   





    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../lib/wow/wow.min.js"></script>
    <script src="../lib/easing/easing.min.js"></script>
    <script src="../lib/waypoints/waypoints.min.js"></script>
    <script src="../lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Template Javascript -->
    <script src="../js/main.js"></script>

    <script>
        document.getElementById('form1').addEventListener('submit', async function(event) {
            event.preventDefault();
            
            const username = document.getElementById('exampleInputEmail1').value;
            const password = document.getElementById('inputPasswordLogin').value;
            
            try {
                const formData = new FormData();
                formData.append('username', username);
                formData.append('password', password);

                const response = await fetch('login.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                console.log('Login response:', data);
                
                if (data.status === 'success') {
                    await Swal.fire({
                        title: 'Success!',
                        text: 'Login successful',
                        icon: 'success',
                        confirmButtonColor: '#000000'
                    });
                    window.location.href = 'index.php';
                } else {
                    throw new Error(data.message || 'Invalid username or password');
                }
            } catch (error) {
                console.error('Login error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: error.message,
                    icon: 'error',
                    confirmButtonColor: '#000000'
                });
            }
        });

        // Toggle password visibility
        document.getElementById('eye-icon-login').addEventListener('click', function() {
            const passwordInput = document.getElementById('inputPasswordLogin');
            const eyeSlash = document.getElementById('eye-slash-login');
            const eyeOpen = document.getElementById('eye-open-login');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeSlash.classList.add('d-none');
                eyeOpen.classList.remove('d-none');
            } else {
                passwordInput.type = 'password';
                eyeSlash.classList.remove('d-none');
                eyeOpen.classList.add('d-none');
            }
        });
    </script>
</body>

</html>