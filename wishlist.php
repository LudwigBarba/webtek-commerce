<?php
require_once 'admin/config/dbcon.php';
session_start(); 

if (!isset($_SESSION['user_id'])) {
    header("Location: homepage.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT Id, DisplayName, Username, Email, Photo FROM users WHERE Id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// if (!$user) {
//     echo "User not found.";
//     exit();
// }

// Add this near the top of the file, after session_start()
if (isset($_FILES['photo']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $response = ['success' => false, 'message' => '', 'photoData' => ''];
    
    try {
        if ($_FILES['photo']['error'] === 0) {
            $photo = file_get_contents($_FILES['photo']['tmp_name']);
            
            // Update the photo in database
            $sql = "UPDATE users SET Photo = ? WHERE Id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $photo, $user_id);
            
            if ($stmt->execute()) {
                // Update the session variable
                $_SESSION['photo'] = $photo;
                
                $response['success'] = true;
                $response['message'] = 'Profile photo updated successfully!';
                $response['photoData'] = base64_encode($photo);
            } else {
                throw new Exception("Error updating profile photo");
            }
        }
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $displayName = $_POST['displayName'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $success_message = '';
    $error_message = '';

    try {
        if (!empty($displayName) && !empty($username)) {
            if (!empty($password)) {
                if ($password !== $confirmPassword) {
                    throw new Exception("Passwords do not match!");
                }
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET DisplayName = ?, Username = ?, Password = ? WHERE Id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $displayName, $username, $hashedPassword, $user_id);
            } else {
                $sql = "UPDATE users SET DisplayName = ?, Username = ? WHERE Id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssi", $displayName, $username, $user_id);
            }
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating profile information");
            }

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
                // Update the photo in database
                $sql = "UPDATE users SET Photo = ? WHERE Id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $photo, $user_id);
                $stmt->execute();
                
                // Update the session variable with the new photo
                $_SESSION['photo'] = $photo;
            }
            
            $success_message = "Profile updated successfully!";
            $_SESSION['DisplayName'] = $displayName;
                
            // Refresh user data
            $sql = "SELECT Id, DisplayName, Username, Email, Photo FROM users WHERE Id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Profile - Kyusi Esports Community</title>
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
    <style>
        html,body {
            background-color: white;
               overflow-x: hidden !important;
            width: 100%;
            position: relative;
            margin: 0;
            padding: 0;

        }

        .profile-section {
            margin-top: -150px;
            max-width: 500px;
            margin-left: 50px;
            position: relative;
        }

        .profile-content {
            border-radius: 12px;
            overflow: hidden;
        }

        .profile-img-container {
            width: 100px;
            height: 100px;
        }

        .profile-button {
            border-radius: 12px;
        }

        @media (max-width: 767px) {
            .profile-section {
                max-width: 90%;
                margin-left: auto;
                margin-right: auto;
                margin-top: -50px;
            }
            .profile-content {
                padding: 3rem;
            }
        }

        @media (min-width: 768px) {
            .profile-section {
                max-width: 500px;
            }
            .profile-content {
                padding: 3rem;
            }
        }

        .custom-input {
            background-color: black;
            color: white;
            border-radius: 15px;
            border: 1px solid white;
        }

        .input-group {
            position: relative;
        }

        .input-group-text {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
        }

        .input-group .form-control {
            padding-right: 40px;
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

        /* Wishlist Card Styles */
        .wishlist-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 12px;
            overflow: hidden;
        }

        .wishlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15) !important;
        }

        .wishlist-card .card-img-top {
            transition: all 0.3s ease;
        }

        .wishlist-card:hover .card-img-top {
            transform: scale(1.05);
        }

        .remove-wishlist {
            transition: all 0.3s ease;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.8;
        }

        .remove-wishlist:hover {
            opacity: 1;
            transform: scale(1.1);
        }

        .wishlist-card .btn-primary {
            background: linear-gradient(45deg, #007bff, #0056b3);
            border: none;
            transition: all 0.3s ease;
        }

        .wishlist-card .btn-primary:hover {
            background: linear-gradient(45deg, #0056b3, #004085);
            transform: translateY(-2px);
        }

        .text-primary {
            color: #007bff !important;
            font-weight: bold;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .wishlist-card .card-body {
                padding: 1rem;
            }
            
            .wishlist-card .btn-sm {
                font-size: 0.8rem;
                padding: 0.25rem 0.5rem;
            }
        }

        /* Animation for removing items */
        @keyframes slideOut {
            0% {
                opacity: 1;
                transform: scale(1);
            }
            100% {
                opacity: 0;
                transform: scale(0.8);
            }
        }

        .removing-item {
            animation: slideOut 0.5s ease-out forwards;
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

  

    <!-- Wishlist Section -->
    <div class="container-fluid py-5" style="background-color: #f8f9fa;">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 style="color: black;" class="text-center mb-3">My Wishlist</h2>
                    <p class="text-center text-muted">Your favorite products saved for later</p>
                </div>
            </div>
            
            <div class="row g-4" id="wishlistContainer">
                <!-- Sample Product 1 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="position-relative">
                            <img src="IMG2/default-product.svg" class="card-img-top" alt="Gaming Keyboard" style="height: 200px; object-fit: cover; opacity: 1; transition: opacity 0.3s ease;">
                            <button class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-wishlist" data-product-id="1">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">Gaming Mechanical Keyboard</h5>
                            <p class="card-text text-muted flex-grow-1">RGB backlit mechanical keyboard perfect for gaming</p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h5 text-primary mb-0">₱2,499</span>
                                <div>
                                    <button class="btn btn-primary btn-sm me-2 add-to-cart-btn" data-product-id="keyboard-1">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sample Product 2 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="position-relative">
                            <img src="IMG2/default-product.svg" class="card-img-top" alt="Gaming Mouse" style="height: 200px; object-fit: cover; opacity: 1; transition: opacity 0.3s ease;">
                            <button class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-wishlist" data-product-id="2">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">Gaming Mouse Pro</h5>
                            <p class="card-text text-muted flex-grow-1">High precision gaming mouse with customizable DPI</p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h5 text-primary mb-0">₱1,299</span>
                                <div>
                                    <button class="btn btn-primary btn-sm me-2 add-to-cart-btn" data-product-id="mouse-1">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sample Product 3 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="position-relative">
                            <img src="IMG2/default-product.svg" class="card-img-top" alt="Gaming Headset" style="height: 200px; object-fit: cover; opacity: 1; transition: opacity 0.3s ease;">
                            <button class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-wishlist" data-product-id="3">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">Gaming Headset</h5>
                            <p class="card-text text-muted flex-grow-1">Premium surround sound gaming headset</p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h5 text-primary mb-0">₱3,299</span>
                                <div>
                                    <button class="btn btn-primary btn-sm me-2 add-to-cart-btn" data-product-id="headset-1">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sample Product 4 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="position-relative">
                            <img src="IMG2/default-product.svg" class="card-img-top" alt="Gaming Chair" style="height: 200px; object-fit: cover; opacity: 1; transition: opacity 0.3s ease;">
                            <button class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-wishlist" data-product-id="4">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">Ergonomic Gaming Chair</h5>
                            <p class="card-text text-muted flex-grow-1">Comfortable gaming chair with lumbar support</p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h5 text-primary mb-0">₱8,999</span>
                                <div>
                                    <button class="btn btn-primary btn-sm me-2 add-to-cart-btn" data-product-id="chair-1">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sample Product 5 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="position-relative">
                            <img src="IMG2/default-product.svg" class="card-img-top" alt="Monitor" style="height: 200px; object-fit: cover; opacity: 1; transition: opacity 0.3s ease;">
                            <button class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-wishlist" data-product-id="5">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">24" Gaming Monitor</h5>
                            <p class="card-text text-muted flex-grow-1">144Hz refresh rate gaming monitor</p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h5 text-primary mb-0">₱12,999</span>
                                <div>
                                    <button class="btn btn-primary btn-sm me-2 add-to-cart-btn" data-product-id="monitor-1">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sample Product 6 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="position-relative">
                            <img src="IMG2/default-product.svg" class="card-img-top" alt="Controller" style="height: 200px; object-fit: cover; opacity: 1; transition: opacity 0.3s ease;">
                            <button class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-wishlist" data-product-id="6">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">Wireless Game Controller</h5>
                            <p class="card-text text-muted flex-grow-1">Bluetooth wireless controller for PC and console</p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h5 text-primary mb-0">₱1,899</span>
                                <div>
                                    <button class="btn btn-primary btn-sm me-2 add-to-cart-btn" data-product-id="controller-1">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State (Hidden by default, shown when no items) -->
            <div class="row d-none" id="emptyWishlist">
                <div class="col-12 text-center py-5">
                    <i class="fas fa-heart fa-5x text-muted mb-3"></i>
                    <h4 class="text-muted">Your wishlist is empty</h4>
                    <p class="text-muted">Start adding products you love to see them here!</p>
                    <a href="SHOP.php" class="btn btn-primary">Browse Products</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog" style="max-width: 700px;">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-0">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="wishlist.php" method="post" enctype="multipart/form-data">
                        <div class="d-sm-flex">
                            <!-- Profile Image Section -->
                            <label for="photo" class="d-flex flex-column align-items-center me-4" style="cursor: pointer;">
                                <div class="bg-black text-white d-flex align-items-center justify-content-center" 
                                     style="width: 200px; height: 180px; border: 1px solid white;">
                                    <?php if (isset($user['Photo']) && $user['Photo']): ?>
                                        <img src="data:image/jpeg;base64,<?= base64_encode($user['Photo']) ?>" 
                                             alt="Current Profile" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <img src="IMG2/pfp.png" 
                                             alt="Default Profile" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php endif; ?>
                                </div>
                                <span class="mt-2">Change profile</span>
                            </label>
                            <input type="file" id="photo" name="photo" class="d-none" accept="image/*">

                            <!-- Form Fields -->
                            <div class="flex-grow-1">
                                <div class="mb-3">
                                    <label for="displayName" class="form-label">Display Name</label>
                                    <input type="text" class="form-control custom-input" id="displayName" name="displayName" 
                                           value="<?= isset($user['DisplayName']) ? htmlspecialchars($user['DisplayName']) : '' ?>">
                                    <p style="color: #7F7F7F; font-size: 12px; margin-top: 5px;">
                                        If you do not want to set a custom display name, we will display your username.
                                    </p>
                                </div>

                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control custom-input" id="username" name="username" 
                                           value="<?= isset($user['Username']) ? htmlspecialchars($user['Username']) : '' ?>">
                                    <p style="color: #7F7F7F; font-size: 12px; margin-top: 5px;">
                                        Your username will be how other members recognise you across the Kyusi Esports Community.
                                    </p>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">New Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control custom-input" id="password" name="password">
                                        <span class="input-group-text" id="togglePassword">
                                            <i class="fas fa-eye-slash" id="eyeIcon"></i>
                                        </span>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirmPassword" class="form-label">Confirm Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control custom-input" id="confirmPassword" name="confirmPassword">
                                        <span class="input-group-text" id="toggleConfirmPassword">
                                            <i class="fas fa-eye-slash" id="eyeIconConfirm"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn" style="background-color: #484647; color:white">Apply Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'components/footer.php'; ?>
   
    <?php include 'components/feedback-modal.php'; ?>
     <?php include 'components/confirmation-modal.php'; ?> 
    <!-- Back to Top -->
    <a href="#" class="btn btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    
    <?php if (isset($success_message)): ?>
    <script>
        // Close modal after successful update
        var editProfileModal = document.getElementById('editProfileModal');
        var modal = bootstrap.Modal.getInstance(editProfileModal);
        if (modal) {
            modal.hide();
        }
    </script>
    <?php endif; ?>
    <script>
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
        });

        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmPasswordInput = document.getElementById('confirmPassword');
            const eyeIconConfirm = document.getElementById('eyeIconConfirm');
            
            if (confirmPasswordInput.type === 'password') {
                confirmPasswordInput.type = 'text';
                eyeIconConfirm.classList.remove('fa-eye-slash');
                eyeIconConfirm.classList.add('fa-eye');
            } else {
                confirmPasswordInput.type = 'password';
                eyeIconConfirm.classList.remove('fa-eye');
                eyeIconConfirm.classList.add('fa-eye-slash');
            }
        });
    </script>
    <script>
    document.getElementById('photo').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const formData = new FormData();
            formData.append('photo', file);
            formData.append('ajax', 'true');

            fetch('wishlist.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update modal preview
                    const modalPreview = document.querySelector('#editProfileModal .bg-black img');
                    if (modalPreview) {
                        modalPreview.src = `data:image/jpeg;base64,${data.photoData}`;
                    }
                    
                    // Update header profile picture
                    const headerProfilePic = document.querySelector('.navbar img.rounded-circle');
                    if (headerProfilePic) {
                        headerProfilePic.src = `data:image/jpeg;base64,${data.photoData}`;
                    }
                    
                    // Update main profile picture if it exists
                    const mainProfilePic = document.querySelector('.profile-img-container img');
                    if (mainProfilePic) {
                        mainProfilePic.src = `data:image/jpeg;base64,${data.photoData}`;
                    }
                } else {
                    alert('Error updating profile photo: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating profile photo');
            });
        }
    });

    // Wishlist functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Remove from wishlist functionality
        document.querySelectorAll('.remove-wishlist').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = this.getAttribute('data-product-id');
                const card = this.closest('.col-lg-3, .col-md-4, .col-sm-6');
                
                // Show confirmation dialog
                if (confirm('Are you sure you want to remove this item from your wishlist?')) {
                    // Add removing animation
                    card.classList.add('removing-item');
                    
                    // Remove the card after animation
                    setTimeout(() => {
                        card.remove();
                        checkEmptyWishlist();
                        
                        // Show success message
                        showToast('Item removed from wishlist', 'success');
                    }, 500);
                }
            });
        });

        // Add to cart functionality is now handled by cart.js

        function checkEmptyWishlist() {
            const wishlistContainer = document.getElementById('wishlistContainer');
            const emptyWishlist = document.getElementById('emptyWishlist');
            
            if (wishlistContainer.children.length === 0) {
                emptyWishlist.classList.remove('d-none');
            }
        }

        function showToast(message, type = 'info') {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = `alert alert-${type} position-fixed`;
            toast.style.cssText = `
                top: 20px; 
                right: 20px; 
                z-index: 9999; 
                min-width: 300px;
                opacity: 0;
                transition: all 0.3s ease;
            `;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i> 
                ${message}
                <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
            `;
            
            document.body.appendChild(toast);
            
            // Animate in
            setTimeout(() => {
                toast.style.opacity = '1';
            }, 100);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    if (toast.parentElement) {
                        toast.remove();
                    }
                }, 300);
            }, 3000);
        }
    });
    </script>
    <script src="js/feedback.js"></script>
</body>
</html>
