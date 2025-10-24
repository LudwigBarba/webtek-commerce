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

function getCurrentType() {
    $path = $_SERVER['PHP_SELF'];
    if (strpos($path, 'tournaments.php') !== false) {
        return 'tournament';
    }
    return 'news';
}

// Fetch all users from both tables
$stmt = $conn->prepare("
    SELECT id, username, email, password, DisplayName as display_name
    FROM users 
    ORDER BY id
");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);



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
  <title>KyusiEsports Admin</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../img/K.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
      cursor: pointer !important;
      opacity: 1 !important;
      visibility: visible !important;
      position: relative !important;
      margin-left: 0 !important;
      width: 25px !important;
      height: 25px !important;
      z-index: 100 !important;
    }

    .selected-card {
      border: 2px solid #FFD700 !important;
      box-shadow: 0 0 10px rgba(255,215,0,0.5) !important;
    }

    .form-check {
      position: absolute !important;
      top: 10px !important;
      left: 10px !important;
      z-index: 100 !important;
      margin: 0 !important;
    }

    .form-check-input:checked {
      background-color: #000 !important;
      border-color: #000 !important;
    }

    .form-check-input:hover {
      border-color: #000 !important;
    }

    .col {
      position: relative !important;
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

  #postTitle::placeholder,
  #postContent::placeholder,
  #capsuleText::placeholder {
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

  .form-check-input:checked {
    background-color: #000 !important;
    border-color: #000 !important;
  }
  
  .form-check-input:hover {
    border-color: #000 !important;
    box-shadow: 0 0 5px rgba(0,0,0,0.5) !important;
  }

  .selected-card {
    border: 2px solid #FFD700 !important;
    box-shadow: 0 0 10px rgba(255,215,0,0.5) !important;
  }

  .form-check {
    position: absolute !important;
    top: 10px !important;
    left: 10px !important;
    z-index: 100 !important;
    margin: 0 !important;
  }

  .form-check-input:checked {
    background-color: #000 !important;
    border-color: #000 !important;
  }

  .form-check-input:hover {
    border-color: #000 !important;
  }

  .col {
    position: relative !important;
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
        <div class="container-fluid mb-5">
            <div class="d-flex justify-content-center gap-4">
                <button class="btn py-4 px-5" disabled
                        style="color: white; background-color: black; border: 2px solid black; border-radius: 10px; font-size: 2rem; font-weight: bold; word-break: break-word;">
                    NEWS
                </button>
                <a href="tournaments.php" class="btn py-4 px-5"
                   style="color: black; border: 2px solid black; border-radius: 10px; font-size: 2rem; font-weight: bold; word-break: break-word;">
                    TOURNAMENTS
                </a>
            </div>
        </div>
        
        <div class="container-fluid mb-3">
            <div class="text-center">
                <?php
                // Get the count here
                $type = getCurrentType();
                $sql = "SELECT COUNT(*) as count FROM announcements WHERE type = ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$type]);
                $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                ?>
                <h5 class="mb-0">Number of announcements found: <?= $count ?></h5>
            </div>
        </div>
        
        <div class="container-fluid">
            <div class="d-flex justify-content-end">
              <button class="d-flex justify-content-end btn-warning mx-3 px-4 py-2" 
              style="font-size: 1.2rem; border-radius: 5px; background-color: #000000;" 
              data-bs-toggle="modal" data-bs-target="#addPostModal">
                Add
              </button>
              <button class="d-flex justify-content-end btn btn-danger px-4 py-2 me-md-5" style="font-size: 1.2rem; background-color: #8C0402;">Delete</button>
           
            </div>
        </div>
        
        <!-- Modal -->
        <div class="modal fade" id="addPostModal" tabindex="-1" aria-labelledby="addPostModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content" style="background-color: black; color: white; border: none;">
              <div class="modal-header" style="justify-content: center; border: none;">
                <h2 class="modal-title mt-3 text-center" id="addPostModalLabel">CREATE YOUR ANNOUNCEMENT</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="position: absolute; right: 15px;"></button>
              </div>

              <!-- Image upload -->
<div class="mb-4 px-4" style="width: 100%; max-width: 500px; margin: 0 auto;">
  <label for="imageUpload" class="form-label" style="color: white;">Upload Image</label>
  <input type="file" class="form-control" id="imageUpload" accept="image/*" style="background-color: black; color: white; border-radius: 7px; width: 100%;">
  <div class="mt-2 text-center">
      <img id="imagePreview" src="" alt="" style="max-width: 200px; max-height: 150px; display: none; margin: 0 auto;">
  </div>
</div>
              <div class="modal-body" style="border: none;">
                <div class="row">
                  <div class="col-md-8">
                    <!-- Title input -->
                    <div class="mb-3">
                      <input type="text" class="form-control" id="postTitle" placeholder="Title (Required)" style="background-color: black; color: white; border-radius: 7px;">
                    </div>
                    
                    <!-- Content input -->
                    <div class="mb-3">
                      <textarea class="form-control" id="postContent" rows="8" placeholder="Content (Required)" style="background-color: black; color: white; border-radius: 7px;"></textarea>
                    </div>
                  </div>
                  
                  <div class="col-md-4">
                    <div class="d-flex flex-column h-100 justify-content-end">
                      <!-- Checkbox first -->
                      <div>
                        <div class="form-check d-flex align-items-center" style="gap: 5px;"> 
                          <input type="checkbox" class="form-check-input" id="publishCheck" style="background-color: white; width: 15px; height: 15px;">
                          <label class="form-check-label" for="publishCheck" style="color: white; font-size: 12px;">Include button in announcement</label>
                        </div>
                        
                        
                      </div>
                      
                      <!-- Capsule text second -->
                      <div class="mb-3">
                        <label for="capsuleText" class="form-label" style="color: white; font-size: 12px;">Destination URL</label>
                        <input type="text" 
                               class="form-control" 
                               id="capsuleText" 
                               placeholder="" 
                               style="background-color: black; color: white; border-radius: 50px; padding: 5px 15px; height: 25px; font-size: 12px;">
                      </div>
                      
                    </div>
                  </div>
                </div>
              </div>
              <div class="modal-footer mb-3 me-2" style="border: none;">
                <!-- Post button -->
                <button type="button" class="btn btn-light px-4" id="postButton" style="padding-top: 1px; padding-bottom: 1px;">Post</button>
              </div>
            </div>
          </div>
        </div>
        <!--Modal end-->
        
        <!-- Add this after your add modal -->
        <div class="modal fade" id="editPostModal" tabindex="-1" aria-labelledby="editPostModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-md modal-dialog-centered">
                <div class="modal-content" style="background-color: black; color: white; border: none;">
                    <div class="modal-header" style="justify-content: center; border: none;">
                        <h2 class="modal-title mt-3 text-center" id="editPostModalLabel">EDIT ANNOUNCEMENT</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="position: absolute; right: 15px;"></button>
                    </div>

                    <div class="mb-4 px-4" style="width: 100%; max-width: 500px; margin: 0 auto;">
                        <label for="editImageUpload" class="form-label" style="color: white;">Upload New Image (Optional)</label>
                        <input type="file" class="form-control" id="editImageUpload" accept="image/*" style="background-color: black; color: white; border-radius: 7px; width: 100%;">
                        <div class="mt-2 text-center">
                            <img id="editImagePreview" src="" alt="" style="max-width: 200px; max-height: 150px; margin: 0 auto;">
                        </div>
                    </div>

                    <div class="modal-body" style="border: none;">
                        <input type="hidden" id="editPostId">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <input type="text" class="form-control" id="editPostTitle" placeholder="Title (Required)" 
                                           style="background-color: black; color: white; border-radius: 7px;">
                                </div>
                                
                                <div class="mb-3">
                                    <textarea class="form-control" id="editPostContent" rows="8" placeholder="Content (Required)" 
                                             style="background-color: black; color: white; border-radius: 7px;"></textarea>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="d-flex flex-column h-100 justify-content-end">
                                    <div>
                                        <div class="form-check d-flex align-items-center" style="gap: 5px;"> 
                                            <input type="checkbox" class="form-check-input" id="editPublishCheck" 
                                                   style="background-color: white; width: 15px; height: 15px;">
                                            <label class="form-check-label" for="editPublishCheck" 
                                                   style="color: white; font-size: 12px;">Include button in announcement</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="editCapsuleText" class="form-label" 
                                               style="color: white; font-size: 12px;">Destination URL</label>
                                        <input type="text" class="form-control" id="editCapsuleText" placeholder="" 
                                               style="background-color: black; color: white; border-radius: 50px; padding: 5px 15px; height: 25px; font-size: 12px;">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer mb-3 me-2" style="border: none;">
                        <button type="button" class="btn btn-light px-4" id="updateButton" 
                                style="padding-top: 1px; padding-bottom: 1px;">Update</button>
                    </div>
                </div>
            </div>
        </div>
        
        




        <div class="container my-5">
            <div class="row row-cols-1 row-cols-md-1 row-cols-lg-3 g-4">
                <?php
                // Fetch announcements from database
                $type = getCurrentType();
                $sql = "SELECT * FROM announcements WHERE type = ? ORDER BY created_at DESC";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$type]);
                $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($announcements as $announcement): ?>
                    <div class="col position-relative">
                        <div class="form-check">
                            <input class="form-check-input" 
                                   type="radio" 
                                   name="announcementRadio" 
                                   value="<?= htmlspecialchars($announcement['id']) ?>"
                                   style="width: 25px; height: 25px;">
                        </div>
                        <div class="card h-100 text-white wow fadeInUp" data-wow-delay="0.1s" style="background-color: black;">
                            <?php if (!empty($announcement['url'])): ?>
                            <a href="<?= htmlspecialchars($announcement['url']) ?>" target="_blank">
                            <?php endif; ?>
                                <img src="../<?= $announcement['image_path'] ?>" class="card-img-top" alt="Announcement Image" style="height: 200px; object-fit: cover;">
                            <?php if (!empty($announcement['url'])): ?>
                            </a>
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($announcement['title']) ?></h5>
                                <p class="card-text"><?= htmlspecialchars($announcement['content']) ?></p>
                                <?php if (!empty($announcement['url'])): ?>
                                <a href="<?= htmlspecialchars($announcement['url']) ?>" class="btn" style="background-color: #7F7F7F; color: white;" target="_blank">Read More</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
          // Fix getCurrentType function
          function getCurrentType() {
              const path = window.location.pathname;
              return path.includes('tournaments.php') ? 'tournament' : 'news';
          }

          // Image upload preview
          const imageUpload = document.getElementById('imageUpload');
          if (imageUpload) {
              imageUpload.addEventListener('change', function(e) {
                  const file = e.target.files[0];
                  const preview = document.getElementById('imagePreview');
                  
                  if (file) {
                      const reader = new FileReader();
                      reader.onload = function(e) {
                          preview.src = e.target.result;
                          preview.style.display = 'block';
                      }
                      reader.readAsDataURL(file);
                  } else {
                      preview.src = '';
                      preview.style.display = 'none';
                  }
              });
          }

          // Post button handler
          const postButton = document.getElementById('postButton');
          if (postButton) {
              postButton.addEventListener('click', function() {
                  const title = document.getElementById('postTitle').value;
                  const content = document.getElementById('postContent').value;
                  const image = document.getElementById('imageUpload').files[0];
                  const publishCheck = document.getElementById('publishCheck');
                  const url = document.getElementById('capsuleText').value;

                  if (!title || !content || !image) {
                      Swal.fire({
                          icon: 'error',
                          title: 'Oops...',
                          text: 'Please fill in all required fields and select an image!',
                          confirmButtonColor: '#000'
                      });
                      return;
                  }

                  const formData = new FormData();
                  formData.append('title', title);
                  formData.append('content', content);
                  formData.append('image', image);
                  formData.append('type', getCurrentType());
                  formData.append('publishCheck', publishCheck.checked);
                  if (publishCheck.checked) {
                      formData.append('url', url);
                  }

                  fetch('ajax/add_announcement.php', {
                      method: 'POST',
                      body: formData
                  })
                  .then(response => response.json())
                  .then(data => {
                      if (data.success) {
                          Swal.fire({
                              title: 'Posted!',
                              text: 'Your announcement has been posted successfully.',
                              icon: 'success',
                              confirmButtonColor: '#000'
                          }).then(() => {
                              location.reload();
                          });
                      } else {
                          throw new Error(data.message || 'Failed to post announcement');
                      }
                  })
                  .catch(error => {
                      console.error('Error:', error);
                      Swal.fire({
                          title: 'Error',
                          text: error.message,
                          icon: 'error',
                          confirmButtonColor: '#000'
                      });
                  });
              });
          }

          // Radio button functionality
          const radioButtons = document.querySelectorAll('input[name="announcementRadio"]');
          if (radioButtons.length > 0) {
              radioButtons.forEach(radio => {
                  radio.addEventListener('click', function(e) {
                      if (this.dataset.lastState === 'checked') {
                          this.checked = false;
                          this.dataset.lastState = '';
                      } else {
                          radioButtons.forEach(r => r.dataset.lastState = '');
                          this.dataset.lastState = 'checked';
                      }
                  });
              });
          }

          // Edit button functionality
          const editButton = document.getElementById('editButton');
          if (editButton) {
              radioButtons.forEach(radio => {
                  radio.addEventListener('change', function() {
                      editButton.disabled = !document.querySelector('input[name="announcementRadio"]:checked');
                  });
              });

              editButton.addEventListener('click', function() {
                  const selectedRadio = document.querySelector('input[name="announcementRadio"]:checked');
                  if (!selectedRadio) return;

                  const announcementId = selectedRadio.value;
                  const card = selectedRadio.closest('.col').querySelector('.card');
                  
                  // Populate edit modal with current values
                  document.getElementById('editPostId').value = announcementId;
                  document.getElementById('editPostTitle').value = card.querySelector('.card-title').textContent;
                  document.getElementById('editPostContent').value = card.querySelector('.card-text').textContent;
                  document.getElementById('editImagePreview').src = card.querySelector('img').src;
                  
                  const readMoreBtn = card.querySelector('.btn');
                  if (readMoreBtn) {
                      document.getElementById('editPublishCheck').checked = true;
                      document.getElementById('editCapsuleText').value = readMoreBtn.href;
                  } else {
                      document.getElementById('editPublishCheck').checked = false;
                      document.getElementById('editCapsuleText').value = '';
                  }

                  // Show edit modal
                  new bootstrap.Modal(document.getElementById('editPostModal')).show();
              });
          }

          // Delete button functionality
          const deleteButton = document.querySelector('button[style*="background-color: #8C0402"]');
          if (deleteButton) {
              deleteButton.addEventListener('click', function() {
                  const selectedAnnouncement = document.querySelector('input[name="announcementRadio"]:checked');
                  
                  if (!selectedAnnouncement) {
                      Swal.fire({
                          title: 'No Announcement Selected',
                          text: 'Please select an announcement to delete first.',
                          icon: 'warning',
                          confirmButtonColor: '#000',
                      });
                      return;
                  }

                  Swal.fire({
                      title: 'Delete Announcement?',
                      text: 'Are you sure you want to delete this announcement? This cannot be undone.',
                      icon: 'warning',
                      showCancelButton: true,
                      iconColor:'#8C0402',
                      confirmButtonColor: '#000',
                      cancelButtonColor: '#d33',
                      confirmButtonText: 'Yes, delete it!'
                  }).then((result) => {
                      if (result.isConfirmed) {
                          const formData = new FormData();
                          formData.append('id', selectedAnnouncement.value);

                          fetch('ajax/delete_announcement.php', {
                              method: 'POST',
                              body: formData
                          })
                          .then(response => response.json())
                          .then(data => {
                              if (data.success) {
                                  selectedAnnouncement.closest('.col').remove();
                                  Swal.fire({
                                      title: 'Deleted!',
                                      text: 'The announcement has been removed.',
                                      icon: 'success',
                                      confirmButtonColor: '#000'
                                  }).then(() => {
                                      location.reload();
                                  });
                              } else {
                                  throw new Error(data.message || 'Failed to delete announcement');
                              }
                          })
                          .catch(error => {
                              console.error('Error:', error);
                              Swal.fire({
                                  title: 'Error',
                                  text: error.message,
                                  icon: 'error',
                                  confirmButtonColor: '#000'
                              });
                          });
                      }
                  });
              });
          }
      });
    </script>
  </body>
</html>