<?php
include('check_auth.php');
include('config/dbcon.php');

// Authentication check
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header('Location: login.php');
    exit();
}

// Get admin info
$admin_id = $_SESSION['admin_user']['id'];
$query = "SELECT * FROM admin WHERE id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin_info = mysqli_fetch_assoc($result);
?>
 
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
<link rel="shortcut icon" href="../IMG2/admin-logo.png" type="image/x-icon">  <title>Webtek Admin</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../img/K.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
  <link href="../IMG2/K.png" rel="icon">
  <style>
    /* Reset font settings */
    #accordionSidebar * {
      font-family: inherit !important;
    }

    /* Hamburger menu color */
    .fa-bars {
      color: white !important;
    }

    /* Super specific font weight overrides */
    body #wrapper #accordionSidebar.sidebar-light .nav-item span {
      font-weight: 900 !important;
    }

    body #wrapper #accordionSidebar.sidebar-light .sidebar-brand .sidebar-brand-text {
      font-weight: 900 !important;
    }

    .sidebar-light .nav-item .nav-link span {
      font-weight: 900 !important;
    }

    /* Override any potential external CSS */
    .sidebar-light .nav-item span,
    .sidebar-light .nav-link span,
    .sidebar span,
    .nav-item span,
    .nav-link span {
      font-weight: 900 !important;
      font-family: inherit !important;
    }

    /* Active menu item color */
    .nav-item.active span {
      color: #FF0000 !important;
    }

    /* Table and card styles */
    .table-container table td,
    .table-container table th {
      color: black !important;
    }
  
    .table-container .btn-warning,
    .table-container .btn-danger {
      color: white;
    }

    .table-container table thead {
      background-color: #B7B7B7;
    }

    .form-check-input {
      width: 1.5rem;
      height: 1.5rem;
      margin-bottom: 0.5rem;
      border: 2px solid black !important;
      cursor: pointer;
    }

    .form-check-input:checked {
      background-color: black !important;
      border-color: black !important;
    }

    .form-check-input:focus {
      box-shadow: none !important;
      border-color: black !important;
    }

    .form-check {
      margin-bottom: 1rem;
    }

    .card {
      background-color: white !important;
      color: black !important;
    }
    .card a {
      color: black;
    }
    .card a:hover {
      color: #7F7F7F;
    }

    .tournament-container {
      width: 100%;
      max-width: 300px;
    }

    .tournament-text {
      white-space: normal;
      overflow-wrap: break-word;
    }



/* Profile Section */
.profile-section {
    /* Move section lower so the whole card is visible */
    margin-top: 20px;
    max-width: 500px;
    margin-left: 50px;
    position: relative; /* Ensure it stays positioned correctly */
}

.profile-content {
    border-radius: 12px;
    overflow: hidden; /* Ensures children are clipped to the rounded corners */
}


/* Image Container */
.profile-img-container {
    width: 100px;
    height: 100px;
}

/* Edit Profile Button */
.profile-button {
    border-radius: 12px;
}

/* Responsive CSS for small (sm) screens */
@media (max-width: 767px) {
    .profile-section {
        max-width: 90%;   /* Limits width to 90% of the screen on small devices */
        margin-left: auto; /* Centers the section horizontally */
        margin-right: auto; /* Centers the section horizontally */
        margin-top: 16px;   /* Adjust top margin for small screens */
    }

    .profile-content {
        padding: 3rem; /* Maintain padding for good spacing */
    }

    .profile-img-container {
        width: 100px; /* Maintain image size */
        height: 100px;
    }

    .profile-button {
        font-size: 1rem; /* Adjust button font size for small screens */
    }
}

/* Responsive CSS for medium (md) and larger screens */
@media (min-width: 768px) {
    .profile-section {
        max-width: 500px; /* Maintain the width for md, lg, xl */
    }
    .profile-content {
        padding: 3rem; /* Adjust padding to make it look good on medium screens */
    }
    .profile-img-container {
        width: 100px; /* Maintain image size */
        height: 100px;
    }
    .profile-button {
        font-size: 1rem; /* Button font size adjustment for larger screens */
    }
}

@media (min-width: 992px) {
    .profile-section {
        max-width: 600px; /* Slightly larger width for lg screens */
    }
}

@media (min-width: 1200px) {
    .profile-section {
        max-width: 650px; /* Larger width for xl screens */
    }
}

    /* Style for input fields */
    .custom-input {
        background-color: black;
        color: white;
        border-radius: 15px;
        border: 1px solid white;
    }

    #editProfileModal .modal-content {
    border-radius: 15px; /* Adjust to your preferred radius */
}

.custom-input:focus {
    background-color: #000; /* Keeps the background black on focus */
    color: #fff; /* Keeps the text white on focus */
    border-color: #fff; /* Keeps the white border on focus */
}

/* Ensure the input group is aligned and the icon stays inside */
.input-group {
    position: relative;
}

/* Position the icon inside the text box */
.input-group-text {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: white;
    font-size: 18px;
    z-index: 10;
    cursor: pointer;
    pointer-events: auto;
}

/* Optional: Remove padding from the input to ensure the icon fits neatly */
.input-group .form-control {
    padding-right: 40px;
    position: relative;
    z-index: 1;
}

/* Input Fields (Including Password and Confirm Password) */
.custom-input {
    background-color: black;
    color: white;
    border: 1px solid white;
}

/* Password and Confirm Password Specific */
#newPassword, #confirmPassword {
    border-radius: 15px; /* Ensure password and confirm password fields match */
}

.dropdown-item-admin {
    white-space: nowrap !important;  /* Prevent word break on larger screens */
    color: black !important;  /* Force black text color */
}

@media (max-width: 767.98px) {
    .dropdown-item-admin {
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
    }
}

  </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <!-- Include Sidebar -->
        <?php include 'components/sidebar.php'; ?>

        <div id="content-wrapper" class="d-flex flex-column">
            <!-- Include Header -->
            <?php include 'components/header.php'; ?>

            <!-- Profile Section -->
            <div class="container position-relative my-5">
                <!-- Background Image Row -->
                <!-- <div class="row">
                    <img src="../IMG2/profilebg.png" alt="Background" class="img-fluid">
                </div> -->
            
                <!-- Floating Profile Section -->
                <div class="position-relative mb-5 profile-section">
                    <div class="d-flex align-items-center p-5 bg-white shadow profile-content">
                        <!-- Left Column: Image and Button -->
                        <div class="text-center me-3">
                            <!-- Image Container -->
                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center profile-img-container">
                                <?php if (!empty($admin_info['profile_image'])): ?>
                                    <img src="<?php echo $admin_info['profile_image']; ?>" 
                                         alt="Profile" 
                                         class="w-100 h-100 rounded-circle" 
                                         style="object-fit: cover;">
                                <?php else: ?>
                                    <img src="../IMG2/admin.png" 
                                         alt="Default Profile" 
                                         class="w-100 h-100 rounded-circle" 
                                         style="object-fit: cover; filter: grayscale(100%);">
                                <?php endif; ?>
                            </div>
                            <!-- Edit Profile Button -->
                            <button class="btn btn-dark mt-2 px-3 profile-button" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profile</button>
                        </div>
            
                        <!-- Right Column: Text Container -->
                        <div class="d-flex flex-column justify-content-center align-items-start">
                            <h5 class="mb-0 text-dark"><?php echo htmlspecialchars($admin_info['display_name']); ?></h5>
                            <p class="mb-0" id="usernameDisplay">@<?php echo htmlspecialchars($admin_info['username']); ?></p>
                            <p class="mt-0">Joined <?php echo date('F Y', strtotime($admin_info['joined_date'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile Modal -->
            <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
                <div class="modal-dialog" style="max-width: 700px;">
                    <div class="modal-content k text-white" style="background-color: black;">
                        <div class="modal-header border-0">
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-sm-flex">
                                <!-- Change Profile Section -->
                                <label for="profileImageInput" class="d-flex flex-column align-items-center me-4" style="cursor: pointer;">
                                    <div class="bg-black text-white d-flex align-items-center justify-content-center" style="width: 200px; height: 180px; border: 1px solid white;">
                                        <?php if (!empty($admin_info['profile_image'])): ?>
                                            <img src="<?php echo $admin_info['profile_image']; ?>" 
                                                 alt="Current Profile" id="profilePreview"
                                                 style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <img src="../IMG2/admin.png" 
                                                 alt="Change" id="profilePreview"
                                                 style="width: 40px; height: 40px; filter: grayscale(100%);">
                                        <?php endif; ?>
                                    </div>
                                    <span class="mt-2">Change profile</span>
                                </label>
                                <input type="file" id="profileImageInput" class="d-none" accept="image/*">

                                <!-- Form Section -->
                                <div class="flex-grow-1">
                                    <!-- Username -->
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control custom-input" id="username" 
                                               value="<?php echo htmlspecialchars($admin_info['username']); ?>" 
                                               placeholder="Enter username">
                                        <p style="color: #7F7F7F; font-size: 12px; margin-top: 5px;">Your username will be how other members recognise you across the Webtek platform.</p>
                                    </div>
                                    <!-- Password Fields -->
                                    <div class="mb-3">
                                        <label for="newPassword" class="form-label">New Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control custom-input" id="newPassword" placeholder="">
                                            <span class="input-group-text" id="togglePassword">
                                                <i class="fas fa-eye-slash" id="eyeIcon"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="confirmPassword" class="form-label">Confirm Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control custom-input" id="confirmPassword" placeholder="">
                                            <span class="input-group-text" id="toggleConfirmPassword">
                                                <i class="fas fa-eye-slash" id="eyeIconConfirm"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn" id="applyChangesBtn" style="background-color: #484647; color:white">Apply Changes</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/ruang-admin.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'components/logout-script.php'; ?>

    <!-- Profile Edit Scripts -->
    <script>
        // Toggle password visibility for New Password
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('newPassword');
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

        // Toggle password visibility for Confirm Password
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('confirmPassword');
            const eyeIcon = document.getElementById('eyeIconConfirm');
            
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

        // Live preview for selected profile image
        document.getElementById('profileImageInput').addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                Swal.fire({
                    title: 'Invalid file',
                    text: 'Please select an image file (JPG, PNG, GIF).',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    background: 'white',
                    color: 'black',
                    confirmButtonColor: '#8C0402'
                });
                this.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                const preview = document.getElementById('profilePreview');
                preview.src = e.target.result;
                // Remove grayscale if default avatar was shown
                preview.style.filter = 'none';
            };
            reader.readAsDataURL(file);
        });

        // Profile update functionality
        document.getElementById('applyChangesBtn').addEventListener('click', async function() {
            const usernameInput = document.getElementById('username');
            const newPassword = document.getElementById('newPassword').value.trim();
            const confirmPassword = document.getElementById('confirmPassword').value.trim();
            const profileImage = document.getElementById('profileImageInput').files[0];
            const currentUsername = '<?php echo htmlspecialchars($admin_info['username'], ENT_QUOTES); ?>';
            const username = usernameInput.value.trim();

            // Check if any meaningful changes were made (username actually changed, password provided, or image selected)
            const usernameChanged = username && username !== currentUsername;
            const changesMade = usernameChanged || !!newPassword || !!profileImage;
            if (!changesMade) {
                Swal.fire({
                    title: 'No Changes',
                    text: 'No changes were made to update.',
                    icon: 'info',
                    confirmButtonText: 'OK',
                    background: 'white',
                    color: 'black',
                    confirmButtonColor: '#8C0402'
                });
                return;
            }

            // Validate password match if new password is provided
            if (newPassword && newPassword !== confirmPassword) {
                Swal.fire({
                    title: 'Error!',
                    text: 'Passwords do not match. Please try again.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: 'white',
                    color: 'black',
                    confirmButtonColor: '#8C0402'
                });
                return;
            }

            const formData = new FormData();
            
            // Only append username if it has changed
            if (usernameChanged) {
                formData.append('username', username);
            }
            
            // Only append password if it's provided
            if (newPassword) {
                formData.append('new_password', newPassword);
            }
            
            // Only append profile image if it's provided
            if (profileImage) {
                formData.append('profile_image', profileImage);
            }

            try {
                const response = await fetch('admin-modules/update_profile.php', {
                    method: 'POST',
                    body: formData
                });
                if (!response.ok) {
                    throw new Error('Network error: ' + response.status + ' ' + response.statusText);
                }
                const data = await response.json();
                
                if (data.status === 'success') {
                    // Update profile information in real-time
                    if (data.data && data.data.profile_image) {
                        // Update all profile images on the page
                        const bust = '?v=' + Date.now();
                        const profileImages = document.querySelectorAll('img[alt="Profile"], img[alt="Current Profile"], img[alt="Default Profile"]');
                        profileImages.forEach(img => {
                            img.src = data.data.profile_image + bust;
                            img.style.filter = 'none';
                        });
                    }

                    // Update username display if changed
                    if (data.data && data.data.username) {
                        const usernameEl = document.getElementById('usernameDisplay');
                        if (usernameEl) usernameEl.textContent = '@' + data.data.username;
                    }

                    await Swal.fire({
                        title: 'Success!',
                        text: 'Your profile has been updated',
                        icon: 'success',
                        confirmButtonText: 'OK',
                        background: 'white',
                        color: 'black',
                        confirmButtonColor: '#8C0402'
                    });

                    // Use vanilla JavaScript to close the modal
                    const modal = document.getElementById('editProfileModal');
                    const modalInstance = bootstrap.Modal.getInstance(modal);
                    modalInstance.hide();
                    
                    // Clear password fields only
                    document.getElementById('newPassword').value = '';
                    document.getElementById('confirmPassword').value = '';
                    document.getElementById('profileImageInput').value = '';
                } else {
                    throw new Error(data.message || 'Failed to update profile');
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: error.message || 'An unexpected error occurred',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: 'white',
                    color: 'black',
                    confirmButtonColor: '#8C0402'
                });
            }
        });
    </script>
</body>
</html>
