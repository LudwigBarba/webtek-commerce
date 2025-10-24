<?php
require_once 'check_auth.php';
require_once 'config/dbcon.php';

// Get all restricted users
$query = "SELECT u.id, u.username, u.email, u.restricted_until,
          0 AS report_count,
          NULL AS report_reasons
          FROM users u
          WHERE u.restricted_until > NOW()
          ORDER BY u.restricted_until DESC";
$result = mysqli_query($con, $query);
$restricted_users = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Restricted Users - Webtek Admin</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="css/ruang-admin.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
</head>

<body id="page-top">
    <div id="wrapper">
        <?php include 'components/sidebar.php'; ?>
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <?php include 'components/header.php'; ?>
                <div class="container-fluid" id="container-wrapper">
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Restricted Users</h1>
                    </div>

                    <div class="row">
                        <div class="col-lg-12">
                            <div class="card mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Currently Restricted Users</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($restricted_users)): ?>
                                        <div class="text-center py-4">
                                            <h4 class="text-muted">No restricted users found</h4>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>Username</th>
                                                        <th>Email</th>
                                                        <th>Reports Count</th>
                                                        <th>Report Reasons</th>
                                                        <th>Restricted Until</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($restricted_users as $user): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                                            <td><?= htmlspecialchars($user['email']) ?></td>
                                                            <td><?= $user['report_count'] ?></td>
                                                            <td><?= htmlspecialchars($user['report_reasons'] ?? 'No reasons recorded') ?></td>
                                                            <td>
                                                                <?php 
                                                                $until = new DateTime($user['restricted_until']);
                                                                $now = new DateTime();
                                                                $interval = $now->diff($until);
                                                                echo $interval->days . " days remaining";
                                                                ?>
                                                            </td>
                                                            <td>
                                                                <button class="btn btn-warning btn-sm extend-btn" 
                                                                        data-user-id="<?= $user['id'] ?>"
                                                                        data-username="<?= htmlspecialchars($user['username']) ?>">
                                                                    Extend Restriction
                                                                </button>
                                                                <button class="btn btn-success btn-sm remove-btn"
                                                                        data-user-id="<?= $user['id'] ?>"
                                                                        data-username="<?= htmlspecialchars($user['username']) ?>">
                                                                    Remove Restriction
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll to top -->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/ruang-admin.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            // Handle extend restriction
            $('.extend-btn').on('click', function() {
                const userId = $(this).data('userId');
                const username = $(this).data('username');
                
                Swal.fire({
                    title: 'Extend Restriction',
                    text: `How many additional days to restrict ${username}?`,
                    input: 'select',
                    inputOptions: {
                        '1': '1 day',
                        '3': '3 days',
                        '7': '7 days',
                        '14': '14 days',
                        '30': '30 days'
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Extend',
                    confirmButtonColor: '#000',
                    cancelButtonColor: '#d33'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('admin-modules/extend_restriction.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                userId: userId,
                                days: result.value
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Extended!',
                                    text: 'Restriction has been extended.',
                                    icon: 'success',
                                    confirmButtonColor: '#000'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                throw new Error(data.message || 'Failed to extend restriction');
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

            // Handle remove restriction
            $('.remove-btn').on('click', function() {
                const userId = $(this).data('userId');
                const username = $(this).data('username');

                Swal.fire({
                    title: 'Remove Restriction?',
                    text: `Are you sure you want to remove the restriction from ${username}?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove it!',
                    confirmButtonColor: '#000',
                    cancelButtonColor: '#d33'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('admin-modules/remove_restriction.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                userId: userId
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Removed!',
                                    text: 'Restriction has been removed.',
                                    icon: 'success',
                                    confirmButtonColor: '#000'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                throw new Error(data.message || 'Failed to remove restriction');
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
        });
    </script>
</body>
</html> 