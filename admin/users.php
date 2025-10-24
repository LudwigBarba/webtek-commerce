<?php
require_once 'auth.php';
require_once 'config/dbcon.php'; // This gives us both $con (mysqli) and $conn (for compatibility)

// Now we can use $con for mysqli queries
$admin_id = $_SESSION['admin_user']['id'];
$query = "SELECT * FROM admin WHERE id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin_info = mysqli_fetch_assoc($result);

// Fetch all users from users table
$stmt = mysqli_prepare($conn, "
    SELECT id, username, email, password, DisplayName as display_name
    FROM users 
    ORDER BY id
");
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
  <link href= "../IMG2/K.png" rel="icon">
  <style>
    /* Make all text inside the table black */
    .table-container table td,
    .table-container table th {
      color: black !important; /* Ensure text is black */
    }
  
    /* Override the text color for the buttons (to keep them white) */
    .table-container .btn-warning,
    .table-container .btn-danger {
      color: white; /* Keep button text color white */
    }

    /* Set the background color of the table header */
    .table-container table thead {
      background-color: #B7B7B7; /* Set background color for header */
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

    /* Added styles for modal close button */
    .modal .btn-close {
      filter: invert(1) grayscale(100%) brightness(200%);
      opacity: 0.8;
    }
    .modal .btn-close:hover {
      opacity: 1;
    }

    /* Style for check icon */
    .check-icon {
      color: #28a745;
      transition: all 0.3s ease;
      font-size: 30px !important;
    }
    .check-icon:hover {
      opacity: 0.8;
    }

    /* Make sure icons in table cells are visible */
    .table td {
      position: relative;
    }
    
    .edit-icon, .check-icon {
      cursor: pointer;
      vertical-align: middle;
    }

    .edit-input {
      background-color: transparent;
      border: none;
      color: white !important;
    }

    .edit-input:read-only {
      background-color: transparent;
    }

    .edit-input:not(:read-only) {
      background-color: rgba(255, 255, 255, 0.1);
      border: 1px solid #ffffff3d;
    }

    #changeTableModal .table td {
      vertical-align: middle;
    }

    .check-icon {
      color: #28a745;
      font-size: 24px;
      cursor: pointer;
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
            <div class="container-fluid mb-5">
              <div class="row justify-content-center d-flex">
                <div class="col-lg-12 col-md-12 col-sm-12 text-center py-4 animated slideInDown" style="background-color: rgba(0, 0, 0, 1); border-radius: 15px; overflow: hidden;">
                  <h1 class="text-uppercase text-white animated slideInDown" style="font-weight: bold;"> Webtek USERS</h1>
                </div>
              </div>
            </div>
          
            <!-- Table Content -->
<div class="table-container">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-xl-10 col-lg-11 col-md-12 mb-4">
        <div class="table-responsive border border-dark" style="border-radius: 20px;">
          <table class="table align-items-center table-flush" style="width: 100%;">
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Password</th>
                <th>Display Name</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $user): ?>
                <tr data-user-id="<?php echo htmlspecialchars($user['id']); ?>">
                  <td><?php echo htmlspecialchars($user['id']); ?></td>
                  <td><?php echo htmlspecialchars($user['username']); ?></td>
                  <td><?php echo htmlspecialchars($user['email']); ?></td>
                  <td>********</td>
                  <td><?php echo htmlspecialchars($user['display_name']); ?></td>
                  <td>
                    <div class="d-flex gap-2">
                      <button class="btn btn-sm btn-dark edit-user" data-bs-toggle="modal" data-bs-target="#changeTableModal" data-user-id="<?php echo htmlspecialchars($user['id']); ?>">
                        <i class="fas fa-edit"></i> Edit
                      </button>
                      <button class="btn btn-sm btn-danger delete-user" data-user-id="<?php echo htmlspecialchars($user['id']); ?>">
                        <i class="fas fa-trash"></i> Delete
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
              
              
              
          </div>
          
           <!-- Modal -->
           <div class="modal fade" id="changeTableModal" tabindex="-1" aria-labelledby="changeTableModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
              <div class="modal-content">
                <div class="modal-header text-center" style="background-color: black; border-bottom: none; padding-bottom: 0;">
                  <h5 class="modal-title" id="changeTableModalLabel">EDIT USERS INFORMATION</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="background-color: black;">
                  <div class="table-container">
                    <div class="table-responsive border border-dark" style="border-radius: 20px;">
                      <table class="table align-items-center table-flush" style="width: 100%;">
                        <thead>
                          <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Password</th>
                            <th>Display Name</th>
                            <th>Edit</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr class="edit-row">
                            <td>
                              <input type="text" class="form-control edit-input" id="editUsername" name="username" readonly>
                            </td>
                            <td>
                              <input type="email" class="form-control edit-input" id="editEmail" name="email" readonly>
                            </td>
                            <td>
                              <input type="password" class="form-control edit-input" id="editPassword" name="password" readonly>
                            </td>
                            <td>
                              <input type="text" class="form-control edit-input" id="editDisplayName" name="displayName" readonly>
                            </td>
                            <td class="text-center">
                              <img src="../IMG2/editi.png" style="height: 30px;" alt="Edit" class="edit-icon">
                              <i class="bi bi-check-circle-fill check-icon" style="display: none;"></i>
                            </td>
                          </tr>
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
  </body>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
  <script>
    $(document).ready(function() {
      $("#sidebarToggle").on('click', function(e) {
        e.preventDefault();
        $(".sidebar-container").toggleClass('toggled');
      });

      // Handle edit button click from main table
      $('.edit-user').click(function(e) {
        e.preventDefault();
        const row = $(this).closest('tr');
        const userId = row.data('user-id');
        const username = row.find('td:eq(1)').text();
        const email = row.find('td:eq(2)').text();
        const displayName = row.find('td:eq(4)').text();

        // Populate modal fields and store original values
        const usernameInput = $('#editUsername');
        const emailInput = $('#editEmail');
        const displayNameInput = $('#editDisplayName');
        const passwordInput = $('#editPassword');

        usernameInput.val(username).prop('defaultValue', username);
        emailInput.val(email).prop('defaultValue', email);
        displayNameInput.val(displayName).prop('defaultValue', displayName);
        passwordInput.val('').prop('defaultValue', ''); // Clear password field
        
        // Store userId for later use
        $('.edit-row').data('user-id', userId);
        
        // Reset edit state
        $('.edit-input').prop('readonly', true);
        $('.edit-icon').show();
        $('.check-icon').hide();
        
        $('#changeTableModal').modal('show');
      });

      // Handle edit icon click in modal
      $(document).on('click', '.edit-icon', function() {
        const row = $(this).closest('tr');
        row.find('.edit-input').prop('readonly', false);
        $(this).hide();
        row.find('.check-icon').show();
      });

      // Handle check icon click in modal
      $(document).on('click', '.check-icon', function() {
        const row = $('.edit-row');
        const userId = row.data('user-id');
        const password = $('#editPassword').val().trim();
        
        // Get current values
        const username = $('#editUsername').val().trim();
        const email = $('#editEmail').val().trim();
        const displayName = $('#editDisplayName').val().trim();

        // Get original values
        const originalUsername = $('#editUsername').prop('defaultValue');
        const originalEmail = $('#editEmail').prop('defaultValue');
        const originalDisplayName = $('#editDisplayName').prop('defaultValue');

        // Only include fields that have changed
        const userData = {
            userId: userId
        };

        if (username !== originalUsername) userData.username = username;
        if (email !== originalEmail) userData.email = email;
        if (displayName !== originalDisplayName) userData.displayName = displayName;
        if (password) userData.password = password;

        // If nothing has changed, show message and return
        if (Object.keys(userData).length === 1) { // only userId is present
            Swal.fire({
                title: 'No Changes',
                text: 'No changes were made to update.',
                icon: 'info',
                confirmButtonColor: '#000000'
            });
            return;
        }

        // Create confirmation message based on what's changing
        const changes = [];
        if (userData.username) changes.push('username');
        if (userData.email) changes.push('email');
        if (userData.displayName) changes.push('display name');
        if (userData.password) changes.push('password');

        let confirmMessage = `Do you want to update the following: ${changes.join(', ')}?`;
        if (userData.password) {
            confirmMessage += ' Note: Changing the password will require the user to use the new password to login.';
        }

        Swal.fire({
            title: 'Save changes?',
            text: confirmMessage,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#000000',
            cancelButtonColor: '#8C0402',
            confirmButtonText: 'Yes, save it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/update_user.php',
                    method: 'POST',
                    data: userData,
                    success: function(response) {
                        const data = JSON.parse(response);
                        if (data.success) {
                            // Update the main table row
                            const mainRow = $(`tr[data-user-id="${userData.userId}"]`);
                            mainRow.find('td:eq(1)').text(userData.username);
                            mainRow.find('td:eq(2)').text(userData.email);
                            mainRow.find('td:eq(4)').text(userData.displayName);
                            
                            // Reset edit state
                            row.find('.edit-input').prop('readonly', true);
                            row.find('.edit-icon').show();
                            row.find('.check-icon').hide();
                            
                            // Clear password field if not changed
                            $('#editPassword').val('');
                            
                            Swal.fire({
                                title: 'Saved!',
                                text: 'User information has been updated.',
                                icon: 'success',
                                confirmButtonColor: '#000000'
                            }).then(() => {
                                $('#changeTableModal').modal('hide');
                            });
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message || 'Failed to update user',
                                icon: 'error',
                                confirmButtonColor: '#000000'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            title: 'Error',
                            text: 'Failed to connect to server',
                            icon: 'error',
                            confirmButtonColor: '#000000'
                        });
                    }
                });
            }
        });
      });

      // Handle delete button click
      $('.delete-user').click(function(e) {
        e.preventDefault();
        const userId = $(this).data('user-id');
        const row = $(this).closest('tr');
        
        if (!userId) {
            Swal.fire({
                title: 'Error',
                text: 'Could not determine user ID',
                icon: 'error',
                confirmButtonColor: '#000000'
            });
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this! All user data including posts and feedback will be deleted.",
            icon: 'warning',
            iconColor: '#8C0402',
            showCancelButton: true,
            confirmButtonColor: '#000000',
            cancelButtonColor: '#8C0402',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/delete_user.php',
                    method: 'POST',
                    data: { userId: userId },
                    dataType: 'json',
                    beforeSend: function() {
                        // Show loading state
                        Swal.fire({
                            title: 'Deleting...',
                            text: 'Please wait while we delete the user and related data',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    },
                    success: function(data) {
                        if (data.success) {
                            row.fadeOut(400, function() {
                                $(this).remove();
                                Swal.fire({
                                    title: 'Deleted!',
                                    text: data.message || 'User has been deleted successfully.',
                                    icon: 'success',
                                    confirmButtonColor: '#000000'
                                });
                            });
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message || 'Failed to delete user',
                                icon: 'error',
                                confirmButtonColor: '#000000'
                            });
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Delete error:', error);
                        let errorMessage = 'Failed to connect to server';
                        
                        try {
                            const response = xhr.responseText;
                            // Check if response contains HTML/script
                            if (response.includes('<script>') || response.includes('<!DOCTYPE')) {
                                errorMessage = 'Session expired. Please refresh the page and try again.';
                            } else {
                                const jsonResponse = JSON.parse(response);
                                errorMessage = jsonResponse.message || error;
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                        }
                        
                        Swal.fire({
                            title: 'Error',
                            text: errorMessage,
                            icon: 'error',
                            confirmButtonColor: '#000000'
                        });
                    }
                });
            }
        });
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
</html>