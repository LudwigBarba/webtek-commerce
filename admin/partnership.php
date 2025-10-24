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

// Fetch partnerships
$query = "SELECT * FROM partnerships ORDER BY created_at DESC";
$result = mysqli_query($con, $query);
$partnerships = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Fetch merchandise from database
$merch_query = "SELECT * FROM merchandise ORDER BY created_at DESC";
$merch_result = mysqli_query($con, $merch_query);
$merchandise = mysqli_fetch_all($merch_result, MYSQLI_ASSOC);

// Add this at the top of your file handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['partner_image'])) {
    $target_dir = "../uploads/partnerships/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    // Validate file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($_FILES['partner_image']['type'], $allowed_types)) {
        die(json_encode(['status' => 'error', 'message' => 'Only JPG, PNG & GIF files are allowed']));
    }

    // Validate file size (5MB max)
    if ($_FILES['partner_image']['size'] > 5000000) {
        die(json_encode(['status' => 'error', 'message' => 'File is too large (max 5MB)']));
    }

    $file_extension = strtolower(pathinfo($_FILES["partner_image"]["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($_FILES["partner_image"]["tmp_name"], $target_file)) {
        $image_path = 'uploads/partnerships/' . $new_filename;
        $query = "INSERT INTO partnerships (image_path, name) VALUES (?, ?)";
        $stmt = mysqli_prepare($con, $query);
        $name = pathinfo($_FILES["partner_image"]["name"], PATHINFO_FILENAME);
        mysqli_stmt_bind_param($stmt, "ss", $image_path, $name);
        
        if (mysqli_stmt_execute($stmt)) {
            $partner_id = mysqli_insert_id($con);
            echo json_encode([
                'status' => 'success',
                'message' => 'Partnership added successfully',
                'partner' => [
                    'id' => $partner_id,
                    'image_path' => $image_path,
                    'name' => $name
                ]
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to upload file']);
    }
}

// Add this at the top of your file after the includes
$base_url = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$base_url .= "://".$_SERVER['HTTP_HOST'];
$base_url .= dirname($_SERVER['PHP_SELF']);
?>




<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="../IMG2/logo/logo.png" rel="icon">
  <title>Webtek Admin</title>
  <!-- Load jQuery first -->
  <script src="vendor/jquery/jquery.min.js"></script>
  <!-- Then load Bootstrap -->
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <!-- Then other scripts -->
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
  <script src="vendor/chart.js/Chart.min.js"></script>
  <!-- Load SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  <!-- CSS files -->
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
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

    /* Card styles */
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

    .delete-overlay {
        position: absolute;
        top: 10px;
        left: 10px;
        width: 30px;
        height: 30px;
        background-color: red;
        color: white;
        border-radius: 50%;
        display: none;
        justify-content: center;
        align-items: center;
        font-weight: bold;
        cursor: pointer;
        z-index: 10;
    }

    .show-delete .delete-overlay {
        display: flex;
    }

    #postTitle::placeholder{
      color: white;
      opacity: 1; /* Ensures visibility */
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
      <!-- Sidebar -->
      <?php include 'components/sidebar.php'; ?>
  
      <!-- Content Wrapper -->
      <div id="content-wrapper" class="d-flex flex-column">
        
        <!-- Topbar -->
        <?php include 'components/header.php'; ?>
  
        <!-- Main Content -->
        <div class="main-content-container">

            <div class="container-fluid">
                <div class="d-flex justify-content-center my-5 ">
                    <h1 class="p-5 fw-bold text-center text-wrap" style="color: black; font-size: 70px; width: 70%; border: 2px solid black; border-radius: 20px; word-break: break-word; ">DISPLAY PARTNERSHIP</h1>
                </div>
            </div>

            <div class="container" style="background-color: black;">
                <div class="row justify-content-center" style="padding: 20px;">
                    <div class="col-12">
                        <div class="d-flex flex-wrap align-items-center justify-content-start gap-4">
                            <?php foreach($partnerships as $partner): ?>
                                <div class="position-relative" data-partner-id="<?php echo $partner['id']; ?>">
                                    <img src="../<?php echo $partner['image_path']; ?>" 
                                         alt="<?php echo $partner['name']; ?>" 
                                         style="width: 120px; height: 120px; object-fit: contain;">
                                    <div class="delete-overlay">X</div>
                                </div>
                            <?php endforeach; ?>

                            <!-- Add image button -->
                            <form id="addPartnerForm" enctype="multipart/form-data" style="display: inline;">
                                <label style="cursor: pointer; margin: 0; text-align: center;">
                                    <input type="file" name="partner_image" accept="image/*" style="display: none;" id="addPartnerInput">
                                    <img src="../IMG2/add.png" alt="Add Partner" style="width: 120px; height: 100px; object-fit: contain;">
                                    <div class="text-white mt-2">Add Partnership</div>
                                </label>
                            </form>

                            <button id="deleteToggleBtn" class="btn btn-danger px-4 py-2 ms-auto" 
                                    style="font-size: 1.2rem; background-color: #8C0402;">Delete</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JavaScript -->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteToggleBtn = document.getElementById('deleteToggleBtn');
            const partnerContainers = document.querySelectorAll('.position-relative');
            let deleteMode = false;

            if (deleteToggleBtn) {
                deleteToggleBtn.addEventListener('click', function() {
                    deleteMode = !deleteMode;
                    partnerContainers.forEach(container => {
                        if (deleteMode) {
                            container.classList.add('show-delete');
                        } else {
                            container.classList.remove('show-delete');
                        }
                    });
                    this.textContent = deleteMode ? 'Cancel' : 'Delete';
                });
            }

            // Handle delete clicks
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('delete-overlay') && deleteMode) {
                    e.preventDefault();
                    const container = e.target.closest('.position-relative');
                    const partnerId = container.dataset.partnerId;

                    Swal.fire({
                        title: 'Delete Partnership?',
                        text: 'Are you sure you want to remove this partnership?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, delete it!',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#000',
                        cancelButtonColor: '#d33',
                        reverseButtons: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Show loading state
                            Swal.fire({
                                title: 'Deleting...',
                                text: 'Please wait',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            const formData = new FormData();
                            formData.append('partner_id', partnerId);
                            formData.append('action', 'delete');

                            fetch('admin-modules/partnership_actions.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('Network response was not ok');
                                }
                                return response.json();
                            })
                            .then(data => {
                                if (data.status === 'success') {
                                    Swal.fire({
                                        title: 'Deleted!',
                                        text: 'Partnership has been removed successfully.',
                                        icon: 'success',
                                        confirmButtonColor: '#000'
                                    }).then(() => {
                                        window.location.reload();
                                    });
                                } else {
                                    throw new Error(data.message || 'Failed to delete partnership');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                Swal.fire({
                                    title: 'Error!',
                                    text: error.message || 'Failed to delete partnership',
                                    icon: 'error',
                                    confirmButtonColor: '#000'
                                });
                            });
                        }
                    });
                }
            });

            // Handle file upload
            const addPartnerInput = document.getElementById('addPartnerInput');
            if (addPartnerInput) {
                addPartnerInput.addEventListener('change', function(e) {
                    if (this.files && this.files[0]) {
                        const formData = new FormData();
                        formData.append('partner_image', this.files[0]);

                        fetch('admin-modules/partnership_actions.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok');
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.status === 'success') {
                                Swal.fire({
                                    title: 'Success!',
                                    text: 'Partnership added successfully',
                                    icon: 'success',
                                    confirmButtonColor: '#000'
                                }).then(() => {
                                    window.location.reload();
                                });
                            } else {
                                throw new Error(data.message || 'Failed to add partnership');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire({
                                title: 'Error!',
                                text: error.message || 'Failed to upload partnership',
                                icon: 'error',
                                confirmButtonColor: '#000'
                            });
                        });
                    }
                });
            }
        });
    </script>

    <!-- Custom scripts -->
    <script src="js/ruang-admin.min.js"></script>
</body>
</html>