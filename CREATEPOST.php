<?php
session_start();
require_once 'admin/config/dbcon.php';
include 'modules/profanity_filter.php';

$parent_page = 'CONTACT.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/contact-logout.php");
    exit();
}

// Check if user is restricted (use users.restricted_until)
$user_id = $_SESSION['user_id'];
$check_restriction = "SELECT restricted_until FROM users WHERE id = ? AND restricted_until > NOW()";
$stmt = $conn->prepare($check_restriction);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $restricted_until = new DateTime($row['restricted_until']);
    $now = new DateTime();
    $interval = $now->diff($restricted_until);
    
    // Store restriction info in session
    $_SESSION['is_restricted'] = true;
    $_SESSION['restriction_days'] = $interval->days;
    $_SESSION['restriction_hours'] = $interval->h;
    
    // Redirect with restriction flag
    header("Location: CONTACT.php?restricted=true");
    exit();
}

// Handle post submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = $_POST['category'];
    $user_id = $_SESSION['user_id'];

    // Debug: Print the values
    error_log("Title: " . $title);
    error_log("Content: " . $content);
    error_log("Category: " . $category);
    error_log("User ID: " . $user_id);

    // Check for profanity
    if (containsProfanity($title) || containsProfanity($content)) {
        $error = "Your post contains inappropriate content";
    } elseif (empty($title) || empty($content) || empty($category)) {
        $error = "All fields are required";
    } else {
        try {
            // Prepare the SQL statement
            $sql = "INSERT INTO posts (user_id, title, content, category, created_at) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }

            // Bind parameters
            if (!$stmt->bind_param("isss", $user_id, $title, $content, $category)) {
                throw new Exception("Binding parameters failed: " . $stmt->error);
            }

            // Execute the statement
            if ($stmt->execute()) {
                $new_post_id = $conn->insert_id;
                
                // Debug: Print success message
                error_log("Post created successfully with ID: " . $new_post_id);
                
                header("Location: CONTACT.php?category=" . urlencode($category) . "&new_post=" . $new_post_id);
                exit();
            } else {
                throw new Exception("Execute failed: " . $stmt->error);
            }
        } catch (Exception $e) {
            error_log("Error creating post: " . $e->getMessage());
            $error = "Error creating post: " . $e->getMessage();
        }
    }
}

// Debug: Print any errors
if (isset($error)) {
    error_log("Error: " . $error);
}
?>







<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>KyusiEsportsCommunity</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">
    <meta name="viewport" content="width=device-width, initial-scale=1">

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
    <link href="css/feedback.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">

    <style>
        /* Set the body background color to white */
        body {
            background-color: white;
        }

        /* Create discussion */
        .capsule {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            background-color: black;
            color: white;
            font-size: 0.9em;
            margin-top: 10px;
        }

        /* Style for the guidelines box */
        .guidelines {
            border-radius: 5px;
            padding: 15px;
            color: black;
            text-align: center;
        }

        .dropdown-menu {
            max-height: 150px; /* Set a maximum height */
            overflow-y: auto;  /* Enable vertical scrolling */
        }

        /* Add black border */
        .border-black {
            border: 2px solid black; /* Adjust thickness and color here */
            border-radius: 15px;
        }

        /* Add black border with border-radius to form inputs */
        .form-control.border-black {
            border: 2px solid black; /* Adjust thickness and color here */
            border-radius: 15px; /* Set the desired border-radius */
            color: black;
        }


        body {
            overflow-x: hidden;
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
    </style>
</head>

<body>
    <?php include 'components/header.php'; ?>

    <div class="container mt-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="CONTACT.php" style="color: black; text-decoration: none;">General</a></li>
                <li class="breadcrumb-item active" aria-current="page" style="color: rgba(171, 170, 170, 1);">Creating...</li>
            </ol>
        </nav>

        <h2 style="color: black; margin-bottom: 20px;">CREATE DISCUSSION</h2>
        <div class="row">
            <div class="col-md-8">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="CREATEPOST.php" id="postForm">
                    <!-- Add this div for warnings -->
                    <div id="warning-container"></div>

                    <!-- Category Dropdown -->
                    <div class="dropdown mb-3">
                        <button class="btn dropdown-toggle border-black w-100 d-flex align-items-center justify-content-between p-3 fw-bold" 
                                type="button" 
                                id="dropdownMenuButton" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false" 
                                style="color: black;">
                            <span class="selected-category">
                                <img src="IMG2/generalicon.png" alt="" style="width: 25px; height: 25px;">
                                GENERAL
                            </span>
                        </button>
                        <ul class="dropdown-menu w-100">
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="CONTACT.php" onclick="selectOption('GENERAL')"><img src="IMG2/generalicon.png" alt="" style="margin-right: 5px; width: 25px; height: 25px;">GENERAL</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('VALORANT')"><img src="IMG2/valoranticon.png" alt="" style="margin-right: 5px; width: 25px; height: 25px;">VALORANT</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('MOBILE LEGENDS')"><img src="IMG2/mlicon.png" alt="" style="margin-right: 5px; width: 25px; height: 25px;">MOBILE LEGENDS</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('LEAGUE OF LEGENDS')"><img src="IMG2/lolicon.png" alt="" style="margin-right: 5px; width: 25px; height: 25px;">LEAGUE OF LEGENDS</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('CALL OF DUTY MOBILE')"><img src="IMG2/codmicon.png" alt="" style="margin-right: 5px; width: 25px; height: 25px;">CALL OF DUTY MOBILE</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('WILD RIFT')"><img src="IMG2/wildrifticon.png" alt="" style="margin-right: 5px; width: 25px; height: 25px;">WILD RIFT</a></li>
                            <li><a class="dropdown-item w-100 ms-4 fw-bold" href="#" onclick="selectOption('TEKKEN')"><img src="IMG2/tekken.png" alt="" style="margin-right: 5px; width: 25px; height: 25px;">TEKKEN</a></li>
                        </ul>
                    </div>
                    <input type="hidden" name="category" id="selectedCategory" value="GENERAL">

                    <!-- Post Title -->
                    <div class="mb-3">
                        <input type="text" 
                               class="form-control border-black p-3" 
                               name="title" 
                               placeholder="Title (Required)" 
                               required>
                    </div>

                    <!-- Post Content -->
                    <div class="mb-3">
                        <textarea class="form-control border-black" 
                                  name="content" 
                                  rows="10" 
                                  placeholder="Content (Required)" 
                                  required></textarea>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn capsule mb-5 p-2 px-4">Submit</button>
                    </div>
                </form>
            </div>

            <div class="col-md-4">
                <!-- Guidelines Box -->
                <div class="guidelines border-black">
                    <h4 style="color: black;">Post Guidelines</h4>
                    Post submissions should be civil and respectful. If in doubt, read our Community Guidelines.
                    <br><br>
                    Self promotion products and spam will be removed without delay.
                    <br><br>
                    Treat everybody kindly and no trash talk, even if you think in jest.
                    <br><br>
                    Impersonation of staff or players will result in account suspension.
                </div>
            </div>
        </div>
    </div>

    <?php include 'components/footer.php'; ?>
    <?php include 'components/feedback-modal.php'; ?>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Restriction Check Script -->
    <script>
    $(document).ready(function() {
        // Check if user is restricted
        <?php if (isset($_SESSION['is_restricted']) && $_SESSION['is_restricted']): ?>
            Swal.fire({
                title: 'Account Restricted',
                text: 'You are restricted for <?= $_SESSION['restriction_days'] ?> days and <?= $_SESSION['restriction_hours'] ?> hours',
                icon: 'warning',
                confirmButtonColor: '#000',
                allowOutsideClick: false
            }).then((result) => {
                window.location.href = 'CONTACT.php';
            });
        <?php endif; ?>

        // Handle form submission
        $('#postForm').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: 'check_restriction.php',
                method: 'GET',
                success: function(response) {
                    if (response.restricted) {
                        Swal.fire({
                            title: 'Account Restricted',
                            text: `You are restricted for ${response.days} days and ${response.hours} hours`,
                            icon: 'warning',
                            confirmButtonColor: '#000',
                            allowOutsideClick: false
                        }).then((result) => {
                            window.location.href = 'CONTACT.php';
                        });
                    } else {
                        $('#postForm')[0].submit();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    $('#postForm')[0].submit();
                }
            });
        });
    });
    </script>

    <!-- Other scripts -->
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>

    <!-- Category Selection Script -->
    <script>
    function selectOption(category) {
        const dropdownButton = document.querySelector('.selected-category');
        let iconPath;
        
        // Handle special cases for icon paths
        if (category === 'MOBILE LEGENDS: BANG BANG') {
            iconPath = 'IMG2/mlicon.png';
        } else {
            iconPath = `IMG2/${category.toLowerCase().replace(/ /g, '')}icon.png`;
        }
        
        dropdownButton.innerHTML = `<img src="${iconPath}" alt="" style="width: 25px; height: 25px;"> ${category}`;
        document.getElementById('selectedCategory').value = category;
    }

    // Form submission handling
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('postForm');
        
        form.addEventListener('submit', function(e) {
            const title = form.querySelector('input[name="title"]').value.trim();
            const content = form.querySelector('textarea[name="content"]').value.trim();
            const category = form.querySelector('input[name="category"]').value.trim();

            if (!title || !content || !category) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Posting...';
            }
        });
    });
    </script>

</body>

</html>
