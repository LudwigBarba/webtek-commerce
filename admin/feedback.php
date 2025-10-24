<?php
include('check_auth.php');
include('config/dbcon.php');

// Authentication check
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header('Location: login.php');
    exit();
}

// Add after the authentication check
$admin_id = $_SESSION['admin_user']['id'];
$query = "SELECT * FROM admin WHERE id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin_info = mysqli_fetch_assoc($result);

function getRatingIcon($rating) {
    $icons = [
        1 => '<i class="fa-solid fa-face-angry" style="color: #FF4D4D;"></i>',
        2 => '<i class="fa-solid fa-face-frown" style="color: #FFA64D;"></i>',
        3 => '<i class="fa-solid fa-face-meh" style="color: #FFD700;"></i>',
        4 => '<i class="fa-solid fa-face-smile" style="color: #90EE90;"></i>',
        5 => '<i class="fa-solid fa-face-grin-hearts" style="color: #FF69B4;"></i>'
    ];
    return $icons[$rating] ?? '';
}

// Then update your query to explicitly select the id column
$query = "SELECT f.id, f.feedback_type, f.message, f.rating, f.created_at, u.Username, u.Email 
          FROM feedback f 
          JOIN users u ON f.user_id = u.Id 
          ORDER BY f.created_at DESC";
$result = mysqli_query($con, $query);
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
  <title>Webtek</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../img/K.png" rel="icon">
  <style>
    /* Make all text inside the table black */
    .table-container table th {
      color: white !important; /* Ensure text is black */
    }
    .table-container table td {
      color: black !important; /* Ensure text is black */
    }

    /* Override the text color for the buttons (to keep them white) */
    .table-container .btn-warning,
    .table-container .btn-danger {
      color: white; /* Keep button text color white */
    }

    /* Set the background color of the table header */
    .table-container table thead {
      background-color: black; /* Set background color for header */
    }

    /* Styles for the modal table */
    #changeTableModal .table td {
      color: white !important;
      border: none !important;
    }

    #changeTableModal .table {
      border: none !important;
    }

    #changeTableModal .modal-title {
      color: white;
      width: 100%;
      text-align: center;
    }

    /* Hamburger menu color */
    .fa-bars {
      color: white;
    }

    /* Bold sidebar navigation items */
    body #wrapper #accordionSidebar.sidebar-light .nav-item span {
      font-weight: 900 !important;
    }

    /* Active menu item color */
    .active-menu {
      color: #6777ef !important;
    }

    /* Font weight consistency */
    .nav-item span {
      font-weight: 900 !important;
    }

    .sidebar-brand-text {
      font-weight: 900 !important;
    }

    /* Active menu item color */
    .nav-item.active span {
      color: #FF0000 !important;
    }

    /* Additional font weight for all sidebar items */
    .sidebar span {
      font-weight: 900 !important;
    }

    /* Ensure consistent boldness in sidebar */
    #accordionSidebar .nav-item span {
      font-weight: 900 !important;
    }

    /* Added dropdown-item-admin style */
    .dropdown-item-admin {
      white-space: nowrap !important; /* Prevent word break on larger screens */
      color: black !important; /* Force black text color */
    }

    @media (max-width: 939px) {
      .dropdown-item-admin {
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
      }

      .dropdown-toggle,
      .dropdown-item {
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
      }

      /* New styles for small screens */
      .dropdown-toggle .d-flex.align-items-center,
      .dropdown-item.d-flex.align-items-center {
        flex-direction: column !important;
        text-align: center;
      }

      .fa-2x.me-3 {
        margin-right: 0 !important;
        margin-bottom: 10px;
      }

      .dropdown-toggle {
        width: 50% !important;
      }

      .dropdown-menu {
        width: 50% !important;
      }

      .text-wrap {
        text-align: center;
        width: 100%;
      }
    }

    .dropdown-item {
        margin: 5px;
        transition: all 0.3s ease;
    }

    .dropdown-item:hover {
        background-color: #f8f9fa;
        transform: scale(1.02);
    }

    .dropdown-menu {
        padding: 10px;
        border: 2px solid black;
        border-radius: 15px;
    }

    .password-toggle {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        z-index: 1000;
    }

    .password-toggle i {
        font-size: 1.2rem;
        color: #6c757d;
    }

    .password-input-wrapper {
        position: relative;
    }

  </style>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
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
        <div class="container-fluid mb-5 flex justify-content-center align-items-center">
          <h1 class=" text-center fw-bold my-3" style="color: black; font-size: 70px;">FEEDBACK</h1>
          <div class="dropdown" style="display:flex !important;justify-content:center !important ; transform: scale(.5) !important;z-index: 1000 !important; ">
                <button class="btn dropdown-toggle py-4 d-flex align-items-center justify-content-between" 
                        type="button" 
                        id="ratingFilterBtn" 
                        data-bs-toggle="dropdown" 
                        aria-expanded="false" 
                        style="width: 25%; color: black; border: 2px solid black; border-radius: 10px; font-size: 1.8rem; font-weight: bold; word-break: break-word;">
                    <div class="d-flex align-items-center" style="flex: 1;">
                        <i class="fa-solid fa-filter fa-2x me-3" style="color: #FFD43B; cursor: pointer; transition: transform 0.2s;" 
                           onmouseover="this.style.transform='scale(1.2)'" 
                           onmouseout="this.style.transform='scale(1)'"></i>
                        <span class="text-wrap">Filter Ratings</span>
                    </div>
                </button>
                <ul class="dropdown-menu w-25" aria-labelledby="ratingFilterBtn">
                    <li>
                        <a class="dropdown-item py-4 d-flex align-items-center rating-filter" 
                           href="#" 
                           data-rating="all" 
                           style="font-size: 1.8rem; border: 2px solid black; border-radius: 10px; color: black; font-weight: bold;">
                            <i class="fa-solid fa-list-ul fa-2x me-3" style="color: #FFD43B;"></i>
                            <span>ALL RATINGS</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-4 d-flex align-items-center rating-filter" 
                           href="#" 
                           data-rating="1" 
                           style="font-size: 1.8rem; border: 2px solid black; border-radius: 10px; color: black; font-weight: bold;">
                            <i class="fa-solid fa-face-angry fa-2x me-3" style="color: #FFD43B;"></i>
                            <span>VERY BAD</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-4 d-flex align-items-center rating-filter" 
                           href="#" 
                           data-rating="2" 
                           style="font-size: 1.8rem; border: 2px solid black; border-radius: 10px; color: black; font-weight: bold;">
                            <i class="fa-solid fa-face-frown fa-2x me-3" style="color: #FFD43B;"></i>
                            <span>BAD</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-4 d-flex align-items-center rating-filter" 
                           href="#" 
                           data-rating="3" 
                           style="font-size: 1.8rem; border: 2px solid black; border-radius: 10px; color: black; font-weight: bold;">
                            <i class="fa-solid fa-face-meh fa-2x me-3" style="color: #FFD43B;"></i>
                            <span>NEUTRAL</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-4 d-flex align-items-center rating-filter" 
                           href="#" 
                           data-rating="4" 
                           style="font-size: 1.8rem; border: 2px solid black; border-radius: 10px; color: black; font-weight: bold;">
                            <i class="fa-solid fa-face-smile fa-2x me-3" style="color: #FFD43B;"></i>
                            <span>GOOD</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-4 d-flex align-items-center rating-filter" 
                           href="#" 
                           data-rating="5" 
                           style="font-size: 1.8rem; border: 2px solid black; border-radius: 10px; color: black; font-weight: bold;">
                            <i class="fa-solid fa-face-grin-hearts fa-2x me-3" style="color: #FFD43B;"></i>
                            <span>EXCELLENT</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Table Content -->
        <div class="table-container">
          <div class="container">
            <div class="row justify-content-center">
              <div class="col-xl-8 col-lg-11 col-md-12 mb-4">
                <div class="table-responsive border border-dark" style="border-radius: 20px;">
                  <table class="table align-items-center table-flush" id="feedbackTable">
                    <thead>
                      <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Rating</th>
                        <th>Date</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      if (mysqli_num_rows($result) > 0) {
                          while ($row = mysqli_fetch_assoc($result)) {
                              echo "<tr>";
                              echo "<td>{$row['id']}</td>";
                              echo "<td>{$row['Username']}</td>";
                              echo "<td>{$row['feedback_type']}</td>";
                              echo "<td>{$row['message']}</td>";
                              echo "<td>" . getRatingIcon($row['rating']) . "</td>";
                              echo "<td>{$row['created_at']}</td>";
                              echo "</tr>";
                          }
                      } else {
                          echo "<tr><td colspan='6' class='text-center'>No feedback submitted yet</td></tr>";
                      }
                      ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>













      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    $(document).ready(function() {
        $("#sidebarToggle").on('click', function(e) {
            e.preventDefault();
            $(".sidebar-container").toggleClass('toggled');
        });

        // Add click event handler for edit icons
        $(document).on('click', '.modal-body img[src="../img/editi.png"]', function() {
            // Get the row that contains the clicked edit icon
            var row = $(this).closest('tr');

            // Check if the row is already in edit mode
            var isEditing = row.hasClass('editing');

            if (!isEditing) {
                // Enable editing
                row.addClass('editing');
                row.find('td:not(:last-child)').each(function() {
                    var cell = $(this);
                    var currentText = cell.text();
                    cell.html('<input type="text" class="form-control" value="' + currentText + '">');
                });
            } else {
                // Disable editing and save the current values
                row.removeClass('editing');
                row.find('td:not(:last-child)').each(function() {
                    var cell = $(this);
                    var input = cell.find('input');
                    var newText = input.val();
                    cell.html(newText);
                });
            }
        });
    });
  </script>
  <script>
    document.getElementById('logoutBtn').addEventListener('click', function(e) {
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
  </script>
  <script>
    function updateFeedbackTable() {
        $.ajax({
            url: 'ajax/get_feedback.php',
            type: 'GET',
            success: function(data) {
                $('#feedbackTable tbody').html(data);
            }
        });
    }

    // Update every 30 seconds
    setInterval(updateFeedbackTable, 30000);
  </script>
  <script>
    $(document).ready(function() {
        // Handle rating filter clicks
        $('.rating-filter').on('click', function(e) {
            e.preventDefault();
            const selectedRating = $(this).data('rating');
            
            // Update button text and icon
            const buttonIcon = $(this).find('i').clone();
            const buttonText = $(this).find('span').text();
            $('#ratingFilterBtn').html(`
                <div class="d-flex align-items-center" style="flex: 1;">
                    ${buttonIcon.prop('outerHTML')}
                    <span class="text-wrap">${buttonText}</span>
                </div>
            `);
            
            // Filter the table
            $.ajax({
                url: 'ajax/get_feedback.php',
                type: 'GET',
                data: { rating: selectedRating },
                success: function(data) {
                    $('#feedbackTable tbody').html(data);
                }
            });
        });
    });
  </script>
  <script>
    // Password toggle functionality
    document.addEventListener('DOMContentLoaded', function() {
        const passwordInputs = document.querySelectorAll('input[type="password"]');
        
        passwordInputs.forEach((input, index) => {
            // Create wrapper div
            const wrapper = document.createElement('div');
            wrapper.className = 'password-input-wrapper';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.appendChild(input);

            // Create toggle button
            const toggleDiv = document.createElement('div');
            toggleDiv.className = 'password-toggle';
            toggleDiv.innerHTML = `
                <i class="bi bi-eye-slash" id="eye-slash-${index}"></i>
                <i class="bi bi-eye d-none" id="eye-${index}"></i>
            `;
            wrapper.appendChild(toggleDiv);

            // Add click event
            toggleDiv.addEventListener('click', function() {
                const eyeSlash = document.getElementById(`eye-slash-${index}`);
                const eyeOpen = document.getElementById(`eye-${index}`);
                
                if (input.type === 'password') {
                    input.type = 'text';
                    eyeSlash.classList.add('d-none');
                    eyeOpen.classList.remove('d-none');
                } else {
                    input.type = 'password';
                    eyeSlash.classList.remove('d-none');
                    eyeOpen.classList.add('d-none');
                }
            });
        });
    });
  </script>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="vendor/jquery/jquery.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="js/ruang-admin.min.js"></script>
</html>