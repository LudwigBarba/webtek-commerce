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

// Reports feature is disabled (no reports table). Provide empty list to keep page functional.
$reports = [];
?>




<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="img/logo/logo.png" rel="icon">
  <title>Webtek Admin</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../img/K.png" rel="icon">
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



        <div class="container">
            <h1 class="fw-bold my-5" style="color: black;">REPORT POST</h1>
        </div>
    <div class="container mt-4">
        <?php foreach ($reports as $report): ?>
            <div class="row">
                <div class="col-9">
                    <div class="card mb-4 shadow-sm" style="border-radius: 50px; border: 2px solid black;">
                        <div class="card-body position-relative p-5">
                            <!-- Report Type Indicator -->
                            <div class="position-absolute top-0 end-0 m-3 me-4 d-flex align-items-center">
                                <span class="badge me-2" style="background-color: <?= $report['post_id'] ? '#FF6B6B' : '#4ECDC4' ?>;">
                                    <?= $report['post_id'] ? 'POST' : 'COMMENT' ?>
                                </span>
                                <img src="../img/reporticon.png" alt="">
                            </div>

                            <!-- Reported Content First -->
                            <div class="d-flex align-items-center mb-3">
                                <div class="me-3">
                                    <?php if (isset($report['reported_photo']) && $report['reported_photo']): ?>
                                        <img src="data:image/jpeg;base64,<?= base64_encode($report['reported_photo']) ?>" 
                                             alt="" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">
                                    <?php else: ?>
                                        <img src="../IMG2/pfp.svg" 
                                             alt="Default Profile Photo" 
                                             class="rounded-circle" 
                                             style="width: 50px; height: 50px; object-fit: cover; background-color: white;">
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h5 class="mb-0" style="color: black;"><?= htmlspecialchars($report['reported_name']) ?></h5>
                                </div>
                            </div>

                            <!-- Reported Content in Red Border -->
                            <div class="p-3 mb-4" style="border: 2px solid #FF6B6B; border-radius: 15px;">
                                <?php if ($report['post_id']): ?>
                                    <!-- Post Content -->
                                    <h4 class="card-title" style="color: black;">
                                        <?= htmlspecialchars($report['post_title']) ?>
                                    </h4>
                                    <p class="card-text text-dark">
                                        <?= htmlspecialchars($report['post_content']) ?>
                                    </p>
                                    <div class="d-flex align-items-center mt-3">
                                        <span class="badge p-2 px-4 me-3 fw-light" style="border-radius: 15px; background-color: #626262;">
                                            <?= htmlspecialchars($report['post_category']) ?>
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <!-- Comment Content -->
                                    <p class="card-text text-dark mb-0">
                                        <?= htmlspecialchars($report['comment_content']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <!-- Reporter Info at Bottom -->
                            <div class="mt-4 pt-3 border-top">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <small class="text-muted">Reported by:</small>
                                        <div class="d-flex align-items-center mt-2">
                                            <?php if (isset($report['reporter_photo']) && $report['reporter_photo']): ?>
                                                <img src="data:image/jpeg;base64,<?= base64_encode($report['reporter_photo']) ?>" 
                                                     alt="" class="rounded-circle me-2" style="width: 30px; height: 30px; object-fit: cover;">
                                            <?php else: ?>
                                                <img src="../IMG2/pfp.svg" 
                                                     alt="Default Profile Photo" 
                                                     class="rounded-circle me-2" 
                                                     style="width: 30px; height: 30px; object-fit: cover; background-color: white;">
                                            <?php endif; ?>
                                            <span class="fw-bold"><?= htmlspecialchars($report['reporter_name']) ?></span>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">Reason:</small>
                                            <div class="fw-bold"><?= htmlspecialchars($report['reason']) ?></div>
                                            <?php if ($report['details']): ?>
                                                <small class="text-muted">Details:</small>
                                                <div><?= htmlspecialchars($report['details']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        Reported on: <?= date('F j, Y g:i A', strtotime($report['created_at'])) ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="col-3 d-flex align-items-center">
                    <div class="d-flex flex-column w-100">
                        <div class="d-flex flex-column flex-xxl-row gap-2">
                            <button class="btn btn-warning px-2 mb-xxl-0 ignore-btn" 
                                    data-report-id="<?= $report['id'] ?>"
                                    style="font-size: 1rem; border-radius: 5px; background-color: #000000; color: white; height: 38px;">
                                Ignore
                            </button>
                            <div class="d-flex flex-column gap-1 mb-xxl-0">
                                <button class="btn btn-danger px-2 restrict-btn" 
                                        data-user-id="<?= $report['reported_user_id'] ?>"
                                        data-username="<?= htmlspecialchars($report['reported_name'], ENT_QUOTES) ?>"
                                        data-post-id="<?= $report['post_id'] ?? '' ?>"
                                        data-comment-id="<?= $report['comment_id'] ?? '' ?>"
                                        style="font-size: 1rem; background-color: #000000; height: 38px;">
                                    Restrict
                                </button>
                                <div class="restriction-options" style="display: none;">
                                    <label style="font-size: 7px; font-weight: bold; color: #7C7C7C; margin-bottom: 0;">
                                        DAYS OF RESTRICTION
                                    </label>
                                    <select class="form-select restriction-days" 
                                            style="font-size: 11px; background-color: white; color: black; width: 100%; height: 20px; padding-top: 2px; padding-bottom: 2px; border: 1px solid;">
                                        <option selected disabled></option>
                                        <option value="1">1 day</option>
                                        <option value="3">3 days</option>
                                        <option value="7">7 days</option>
                                        <option value="14">14 days</option>
                                        <option value="30">30 days</option>
                                        <option value="40">40 days</option>
                                        <option value="45">45 days</option>
                                        <option value="50">50 days</option>
                                    </select>
                                </div>
                            </div>
                            <button class="btn btn-danger px-3 ban-btn" 
                                    data-user-id="<?= $report['reported_user_id'] ?>"
                                    style="font-size: 1rem; background-color: #8C0402; height: 38px;">
                                Ban
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($reports)): ?>
            <div class="text-center py-5">
                <h4 class="text-muted">No reports found</h4>
            </div>
        <?php endif; ?>
    </div>
    </div>
        </div>
  </body>
  <!-- Load jQuery first -->
  <script src="vendor/jquery/jquery.min.js"></script>
  <!-- Then Bootstrap and other dependencies -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="vendor/chart.js/Chart.min.js"></script>
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Then custom scripts -->
  <script src="js/ruang-admin.min.js"></script>
  <script src="js/demo/chart-area-demo.js"></script>
  
  <script>
    $(document).ready(function() {
      // Prevent going back after logout
      window.history.pushState(null, null, window.location.href);
      window.onpopstate = function () {
          window.history.pushState(null, null, window.location.href);
      };
      
      // Check session status periodically
      function checkSession() {
          fetch('check_session.php')
              .then(response => response.json())
              .then(data => {
                  if (!data.logged_in) {
                      window.location.href = 'login.php';
                  }
              });
      }
      
      // Check session every 30 seconds
      setInterval(checkSession, 30000);

      // Sidebar toggle
      $("#sidebarToggle").on('click', function(e) {
        e.preventDefault();
        $(".sidebar-container").toggleClass('toggled');
      });

      // Logout button
      $('#logoutBtn').on('click', function(e) {
        e.preventDefault();
        Swal.fire({
          title: 'Ready to Leave?',
          text: "Are you sure you want to logout?",
          icon: 'warning',
          iconColor: '#d33',
          showCancelButton: true,
          confirmButtonColor: '#3085d6',
          cancelButtonColor: '#d33',
          confirmButtonText: 'Yes, logout!'
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = 'logout.php';
          }
        });
      });

      // Handle Restrict button click
      $('.restrict-btn').on('click', function() {
        const button = $(this);
        const optionsDiv = button.next('.restriction-options');
        
        // Toggle dropdown visibility
        optionsDiv.toggle();
      });

      // Handle restriction days selection
      $('.restriction-days').on('change', function() {
        const select = $(this);
        const button = select.closest('.d-flex').find('.restrict-btn');
        const selectedDays = select.val();
        const userId = button.data('userId');
        const username = button.data('username');
        const postId = button.data('postId') || null;
        const commentId = button.data('commentId') || null;

        Swal.fire({
          title: 'Restrict User?',
          text: `Are you sure you want to restrict ${username} for ${selectedDays} days?`,
          icon: 'warning',
          showCancelButton: true,
          iconColor: 'orange',
          confirmButtonColor: '#000',
          cancelButtonColor: '#d33',
          confirmButtonText: 'Yes, restrict!'
        }).then((result) => {
          if (result.isConfirmed) {
            const data = {
              userId: userId,
              days: selectedDays
            };
            
            if (postId) data.postId = postId;
            if (commentId) data.commentId = commentId;

            fetch('admin-modules/restrict_user.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                let message = `${username} has been restricted for ${selectedDays} days`;
                if (data.additionalDays > 0) {
                  message += ` (+${data.additionalDays} additional days due to ${data.reportCount} previous reports)`;
                }
                message += `.`;

                Swal.fire({
                  title: 'Restricted!',
                  text: message,
                  icon: 'success',
                  confirmButtonColor: '#000'
                }).then(() => {
                  button.closest('.row').remove();
                });
              } else {
                throw new Error(data.message || 'Failed to restrict user');
              }
            })
            .catch(error => {
              Swal.fire({
                title: 'Error!',
                text: error.message,
                icon: 'error',
                confirmButtonColor: '#000'
              });
            });
          }
        });
      });

      // Handle Ban button click
      $('.ban-btn').on('click', function() {
        const button = $(this);
        const userId = button.data('userId');
        const username = button.data('username');
        const restrictBtn = button.closest('.row').find('.restrict-btn');
        const postId = restrictBtn.data('postId') || null;
        const commentId = restrictBtn.data('commentId') || null;

        Swal.fire({
          title: 'Ban User?',
          text: "Are you sure you want to ban this user? This action cannot be undone!",
          icon: 'warning',
          iconColor: '#8C0402',
          showCancelButton: true,
          confirmButtonColor: '#000',
          cancelButtonColor: '#d33',
          confirmButtonText: 'Yes, ban user!'
        }).then((result) => {
          if (result.isConfirmed) {
            const data = {
              userId: userId
            };
            
            if (postId) data.postId = postId;
            if (commentId) data.commentId = commentId;

            fetch('admin-modules/ban_user.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                Swal.fire({
                  title: 'Banned!',
                  text: 'The user has been permanently banned.',
                  icon: 'success',
                  confirmButtonColor: '#000'
                }).then(() => {
                  button.closest('.row').remove();
                });
              } else {
                throw new Error(data.message || 'Failed to ban user');
              }
            })
            .catch(error => {
              Swal.fire({
                title: 'Error!',
                text: error.message,
                icon: 'error',
                confirmButtonColor: '#000'
              });
            });
          }
        });
      });

      // Handle Ignore button click
      $('.ignore-btn').on('click', function() {
        const button = $(this);
        const reportId = button.data('reportId');
        console.log('Ignore button clicked, report ID:', reportId);

        Swal.fire({
          title: 'Ignore Report?',
          text: "Are you sure you want to ignore this report?",
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#000',
          cancelButtonColor: '#d33',
          confirmButtonText: 'Yes, ignore it!'
        }).then((result) => {
          if (result.isConfirmed) {
            console.log('User confirmed ignore action');
            fetch('admin-modules/ignore_report.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify({ reportId: reportId })
            })
            .then(response => response.json())
            .then(data => {
              console.log('Server response:', data);
              if (data.success) {
                Swal.fire({
                  title: 'Ignored!',
                  text: 'The report has been ignored.',
                  icon: 'success',
                  confirmButtonColor: '#000'
                }).then(() => {
                  button.closest('.row').remove();
                });
              } else {
                throw new Error(data.message || 'Failed to ignore report');
              }
            })
            .catch(error => {
              console.error('Error:', error);
              Swal.fire({
                title: 'Error!',
                text: error.message,
                icon: 'error',
                confirmButtonColor: '#000'
              });
            });
          }
        });
      });
    });
  </script>
</html>