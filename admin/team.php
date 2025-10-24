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

$baseUrl = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https://" : "http://";
$baseUrl .= $_SERVER['HTTP_HOST'];
$baseUrl .= dirname($_SERVER['PHP_SELF']);

// Update these queries to use $con instead of $conn
$query = "SELECT * FROM games ORDER BY created_at DESC";
$result = mysqli_query($con, $query);
$games = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Fetch players for each game
$query = "SELECT * FROM players ORDER BY game_id, id";
$result = mysqli_query($con, $query);
$allPlayers = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Group players by game
$playersByGame = [];
foreach ($allPlayers as $player) {
    if (!isset($playersByGame[$player['game_id']])) {
        $playersByGame[$player['game_id']] = [];
    }
    $playersByGame[$player['game_id']][] = $player;
}

function getCurrentType() {
    $path = $_SERVER['PHP_SELF'];
    if (strpos($path, 'tournaments.php') !== false) {
        return 'tournament';
    }
    return 'news';
}

// Fetch all users
$query = "SELECT id, username, email, password, DisplayName as display_name 
          FROM users 
          ORDER BY id";
$result = mysqli_query($con, $query);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Add this after your other PHP code at the top
$currentSection = isset($_GET['section']) ? $_GET['section'] : '';
if ($currentSection) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            showGameSection('$currentSection');
        });
    </script>";
}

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
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../IMG2/K.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

    /* Dropdown styles */
    .dropdown {
      width: 100%;
      max-width: 600px; /* Increased to fit longer text */
    }

    .dropdown-toggle {
      width: 100%;
      white-space: nowrap !important; /* Prevent word break on larger screens */
      text-align: left;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding-right: 20px; /* Space for dropdown arrow */
    }

    .dropdown-menu {
      width: 100%;
      min-width: 100%;
    }

    .dropdown-item {
      white-space: nowrap !important; /* Prevent word break on larger screens */
    }

    /* Add media query for small screens */
    @media (max-width: 767.98px) {
      .dropdown-toggle {
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
      }

      .dropdown-item {
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
      }
    }

    /* Radio button styles */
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
      display: inline-block;
      margin-right: 10px;
      vertical-align: middle;
    }

    .team-member-container {
      position: relative;
      cursor: pointer;
    }

    .name-container {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
    }

    .team-member-container h1 {
      padding-right: 40px; /* Make space for the radio button */
    }

    .team-member-container h1,
    .team-member-container h3 {
      position: relative;
      z-index: 1;
    }

    .team-member-container:hover {
      background-color: rgba(0, 0, 0, 0.05);
    }

    /* Add these styles to your existing style section */
    .card {
        transition: transform 0.2s ease-in-out;
    }
    
    .card:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    .card-body {
        padding: 1.5rem;
    }

    .game-section {
        animation: fadeIn 0.3s ease-in-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    /* Add these styles to ensure proper visibility control */
    .game-sections-container {
        width: 100%;
    }

    .game-section {
        width: 100%;
    }

    .main-section-only {
        display: flex;
    }

    .image-preview-container {
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .image-preview-container:hover {
        background: #e9ecef;
    }

    #uploadPrompt {
        color: #6c757d;
    }

    #uploadPrompt i {
        display: block;
        margin-bottom: 10px;
    }

    .modal-content {
        border: 2px solid #000;
        border-radius: 10px;
    }

    .modal-header {
        border-bottom: 2px solid #000;
    }

    .modal-title {
        font-weight: bold;
        color: #000;
    }

    .game-card {
        transition: transform 0.2s ease-in-out;
        margin: 0 auto; /* Center the card in its column */
    }

    .game-card:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    .card-body {
        padding: 1.5rem;
        height: 100%;
    }

    /* Responsive adjustments */
    @media (max-width: 992px) {
        .game-card {
            width: 100% !important;
            height: auto !important;
            aspect-ratio: 1/1;
        }
    }

    .game-card {
        transition: transform 0.3s ease;
        border-radius: 15px;
        overflow: hidden;
        margin: 0 auto;
    }

    .game-card:hover {
        transform: scale(1.05);
    }

    .overlay {

        display: flex;
        background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.8));
    }

    .game-title {
        position: absolute;
        bottom: 20px;
        left: 20px;
        right: 20px;
        color: white;
        z-index: 2;
    }

    .game-title h4 {
        font-size: 24px;
        font-weight: bold;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
    }

    /* Responsive adjustments */
    @media (max-width: 992px) {
        .game-card {
            width: 100% !important;
            height: auto !important;
            aspect-ratio: 1/1;
        }
    }

    .game-card {
        position: relative;
    }

    .delete-btn {
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 3;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(220, 53, 69, 0.9);
        border: none;
    }

    .game-card:hover .delete-btn {
        opacity: 1;
    }

    .delete-btn:hover {
        background-color: #dc3545 !important;
        transform: scale(1.1);
    }

    /* Update the action buttons styles */
    .action-buttons {
        display: flex;
        gap: 5px;
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 3;
    }

    .game-card:hover .action-buttons {
        opacity: 1;
    }

    .edit-btn, .delete-btn {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease;
        background-color: rgba(0, 0, 0, 0.7);
        border: none;
    }

    .edit-btn:hover, .delete-btn:hover {
        transform: scale(1.1);
    }

    .edit-btn {
        background-color: rgba(0, 86, 179, 0.9) !important;
    }

    .delete-btn {
        background-color: rgba(220, 53, 69, 0.9) !important;
    }
  </style>
</head>

<body id="page-top">
  <div id="wrapper" class="d-flex">
    <!-- Sidebar -->
    <?php include 'components/sidebar.php'; ?>
    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">
      
    <?php include 'components/header.php'; ?>



      <div class="container-fluid ms-md-5 my-5">
          <!-- Game Cards Section -->
          <div id="mainSection">
              <!-- Add New Esports Button - Only in main section -->
              <div class="d-flex justify-content-end mb-4" id="addEsportsButton">
                  <button class="btn btn-warning px-4 py-2" data-bs-toggle="modal" data-bs-target="#addGameModal" 
                          style="font-size: 1.2rem; border-radius: 5px; background-color: #000000; color: white;">
                      Add New Esports
                  </button>
              </div>

              <!-- Game Cards Grid -->
              <div class="row" id="gamesSection">
                  <?php foreach ($games as $game): ?>
                  <div class="col-lg-4 col-md-6 mb-4">
                      <div class="card game-card" 
                           data-game-id="<?= $game['id'] ?>"
                           style="width: 430px; height: 430px; background-color: #000000; border: none; cursor: pointer;">
                          <div class="card-body p-0 position-relative">
                              <!-- Game Image -->
                              <img src="../<?= htmlspecialchars($game['icon_path']) ?>" 
                                   alt="<?= htmlspecialchars($game['title']) ?>" 
                                   style="width: 100%; height: 100%; object-fit: cover;"
                                   onclick="showGameSection('<?= strtolower(str_replace(' ', '', $game['title'])) ?>Section')">
                              
                              <!-- Dark Overlay -->
                              <div class="overlay"></div>
                              
                              <!-- Game Title -->
                              <div class="game-title">
                                  <h4 class="m-0"><?= htmlspecialchars(strtoupper($game['title'])) ?></h4>
                                    <!-- Action Buttons -->
                              <div class="action-buttons">
                                  <button class="btn btn-primary edit-btn" 
                                          onclick="editGame(event, <?= $game['id'] ?>, '<?= htmlspecialchars($game['title']) ?>')">
                                      <i class="fas fa-edit"></i>
                                  </button>
                                  <button class="btn btn-danger delete-btn" 
                                          onclick="deleteGame(event, <?= $game['id'] ?>)">
                                      <i class="fas fa-trash"></i>
                                  </button>
                              </div>
                              </div>

                            
                          </div>
                      </div>
                  </div>
                  <?php endforeach; ?>
              </div>
          </div>

          <!-- Game Sections Container - Separate from main section -->
          <div class="game-sections-container">
              <?php foreach ($games as $game): ?>
                  <!-- Game Section -->
                  <div class="game-section" style="display: none;" id="<?= strtolower(str_replace(' ', '', $game['title'])) ?>Section">
                      <button class="btn btn-dark px-4 py-2 mb-4" onclick="showGamesSection()" style="display: flex; align-items: center; gap: 10px;">
                          <i class="fas fa-chevron-left"></i>
                          <span>Back to Games</span>
                      </button>
                      
                      <div class="d-flex justify-content-end mb-4">
                          <button class="btn btn-warning mx-2" onclick="showAddPlayerModal(<?= $game['id'] ?>)">Add Player</button>
                          <button class="btn btn-dark mx-2" onclick="showEditPlayerModal()" disabled id="editBtn_<?= $game['id'] ?>">Edit</button>
                          <button class="btn btn-danger mx-2" onclick="deleteSelectedPlayer()" disabled id="deleteBtn_<?= $game['id'] ?>">Delete</button>
                      </div>

                      <!-- Players Grid -->
                      <div class="row">
                          <?php if (isset($playersByGame[$game['id']])): ?>
                              <?php foreach ($playersByGame[$game['id']] as $player): ?>
                                  <div class="col-lg-3 col-md-6 mb-4">
                                      <div class="team-member-container p-2">
                                          <div class="name-container">
                                              <div class="form-check">
                                                  <input class="form-check-input player-select" 
                                                         type="radio" 
                                                         name="playerRadio_<?= $game['id'] ?>" 
                                                         value="<?= $player['id'] ?>"
                                                         data-name="<?= htmlspecialchars($player['name']) ?>"
                                                         data-role="<?= htmlspecialchars($player['role']) ?>"
                                                         data-image="<?= htmlspecialchars($player['image_path']) ?>"
                                                         onchange="handlePlayerSelection(this, <?= $game['id'] ?>)">
                                              </div>
                                          </div>
                                          <h1 style="color: black; margin: 0;"><?= htmlspecialchars($player['name']) ?></h1>
                                          <h3 style="color: black;"><?= htmlspecialchars($player['role']) ?></h3>
                                          <img src="../<?= htmlspecialchars($player['image_path']) ?>" 
                                               alt="<?= htmlspecialchars($player['name']) ?>" 
                                               class="img-fluid" 
                                               style="max-height: 350px; width: auto;">
                                      </div>
                                  </div>
                              <?php endforeach; ?>
                          <?php else: ?>
                              <div class="col-12 text-center">
                                  <p>No players added yet.</p>
                              </div>
                          <?php endif; ?>
                      </div>
                  </div>
              <?php endforeach; ?>
          </div>
      </div>

      <!-- Add the necessary JavaScript -->
      <script>
      function showGameSection(sectionId) {
          // Store the current section ID
          document.getElementById('currentSection').value = sectionId;
          
          // Hide the entire main section
          document.getElementById('mainSection').style.display = 'none';
          
          // Show the selected game section
          const selectedSection = document.getElementById(sectionId);
          selectedSection.style.display = 'block';
      }

      function showGamesSection() {
          // Hide all game sections
          const gameSections = document.getElementsByClassName('game-section');
          for(let section of gameSections) {
              section.style.display = 'none';
          }
          
          // Show the main section (which includes both the button and games grid)
          document.getElementById('mainSection').style.display = 'block';
      }

      function deletePlayer(game) {
          const radioName = game + 'TeamMemberRadio';
          const selectedPlayer = document.querySelector(`input[name="${radioName}"]:checked`);
          
          if (!selectedPlayer) {
              Swal.fire({
                  title: 'No Player Selected',
                  text: 'Please select a player to delete.',
                  icon: 'warning',
                  confirmButtonColor: '#000'
              });
              return;
          }

          Swal.fire({
              title: 'Delete Player?',
              text: 'Are you sure you want to delete this player?',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonColor: '#000',
              cancelButtonColor: '#d33',
              confirmButtonText: 'Yes, delete!'
          }).then((result) => {
              if (result.isConfirmed) {
                  // Add delete logic here
                  Swal.fire('Deleted!', 'Player has been deleted.', 'success');
              }
          });
      }
      </script>

      <!-- Update the modal HTML -->
      <div class="modal fade" id="addGameModal" tabindex="-1" aria-labelledby="addGameModalLabel" aria-hidden="true" data-bs-backdrop="static">
          <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content" style="background-color: #000000; color: white;">
                  <div class="modal-header border-0">
                      <h5 class="modal-title w-100 text-center" id="addGameModalLabel" style="font-size: 24px;">
                          ADD NEW ESPORTS
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" onclick="resetAddGameForm()"></button>
                  </div>
                  <div class="modal-body">
                      <form id="addGameForm" action="<?php echo $baseUrl; ?>/process_add_game.php" method="POST" enctype="multipart/form-data">
                          <!-- Image Upload -->
                          <div class="mb-4">
                              <div class="upload-box" style="width: 430px; height: 430px; border: 2px dashed white; position: relative; margin: 0 auto;">
                                  <input type="file" id="gameImage" name="gameImage" class="position-absolute top-0 start-0 w-100 h-100 opacity-0" required accept="image/*">
                                  <div id="uploadPrompt" class="text-center position-absolute top-50 start-50 translate-middle">
                                      <img src="../IMG2/Add.png" alt="Upload" style="width: 50px; height: 50px;">
                                      <p class="mt-2">Upload photo</p>
                                  </div>
                                  <img id="imagePreview" src="#" alt="Preview" style="display: none; width: 100%; height: 100%; object-fit: contain;">
                              </div>
                          </div>

                          <!-- Esports Name Input -->
                          <div class="mb-4">
                              <label for="gameTitle" class="form-label">Esports Name</label>
                              <input type="text" class="form-control" id="gameTitle" name="gameTitle" required
                                     style="background: transparent; border: 1px solid white; color: white;">
                          </div>

                          <!-- Submit Button -->
                          <div class="text-center">
                              <button type="submit" class="btn btn-light px-4 py-2" style="width: 150px;">
                                  Post
                              </button>
                          </div>
                      </form>
                  </div>
              </div>
          </div>
      </div>

      <!-- Add this script for image preview -->
      <script>
      document.getElementById('gameImage').addEventListener('change', function(e) {
          const file = e.target.files[0];
          if (file) {
              const reader = new FileReader();
              reader.onload = function(e) {
                  const preview = document.getElementById('imagePreview');
                  const uploadPrompt = document.getElementById('uploadPrompt');
                  preview.src = e.target.result;
                  preview.style.display = 'block';
                  uploadPrompt.style.display = 'none';
              }
              reader.readAsDataURL(file);
          }
      });
      </script>

      <!-- Add these scripts right before closing body tag -->
      <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
      
      <!-- Update the Add New Esports button to properly trigger the modal -->
      <script>
      document.addEventListener('DOMContentLoaded', function() {
          const addGameModal = new bootstrap.Modal(document.getElementById('addGameModal'), {
              backdrop: 'static',
              keyboard: false
          });

          // Handle modal close event
          document.getElementById('addGameModal').addEventListener('hidden.bs.modal', function () {
              resetAddGameForm();
          });

          // Add click handler for the Add New Esports button
          document.querySelector('[data-bs-target="#addGameModal"]').addEventListener('click', function() {
              addGameModal.show();
          });
      });
      </script>

      <!-- Update the form submission handling -->
      <script>
      document.getElementById('addGameForm').addEventListener('submit', function(e) {
          e.preventDefault();
          
          const formData = new FormData(this);
          
          // Show loading state
          Swal.fire({
              title: 'Uploading...',
              text: 'Please wait',
              allowOutsideClick: false,
              didOpen: () => {
                  Swal.showLoading();
              }
          });

          fetch('process_add_game.php', {
              method: 'POST',
              body: formData
          })
          .then(async response => {
              const text = await response.text();
              try {
                  return JSON.parse(text);
              } catch (e) {
                  throw new Error('Server response was not valid JSON: ' + text);
              }
          })
          .then(data => {
              if (data.success) {
                  // Close the modal
                  const modal = bootstrap.Modal.getInstance(document.getElementById('addGameModal'));
                  modal.hide();
                  
                  // Show success message
                  Swal.fire({
                      title: 'Success!',
                      text: 'New esports game added successfully',
                      icon: 'success',
                      confirmButtonColor: '#000'
                  }).then(() => {
                      location.reload();
                  });
              } else {
                  throw new Error(data.message || 'Failed to add new esports game');
              }
          })
          .catch(error => {
              console.error('Error:', error);
              Swal.fire({
                  title: 'Error!',
                  text: error.message || 'Something went wrong',
                  icon: 'error',
                  confirmButtonColor: '#000'
              });
          });
      });
      </script>

      <!-- Add this JavaScript function -->
      <script>
      function deleteGame(event, gameId) {
          // Prevent the card click event from triggering
          event.stopPropagation();
          
          Swal.fire({
              title: 'Delete Esports Game?',
              text: 'Are you sure you want to delete this game? This action cannot be undone.',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonColor: '#dc3545',
              cancelButtonColor: '#6c757d',
              confirmButtonText: 'Yes, delete it!',
              cancelButtonText: 'Cancel'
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

                  // Send delete request to server
                  fetch('admin-modules/delete_game.php', {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json',
                      },
                      body: JSON.stringify({ id: gameId })
                  })
                  .then(response => response.json())
                  .then(data => {
                      if (data.success) {
                          Swal.fire({
                              title: 'Deleted!',
                              text: 'The game has been deleted.',
                              icon: 'success',
                              confirmButtonColor: '#000'
                          }).then(() => {
                              location.reload();
                          });
                      } else {
                          throw new Error(data.message || 'Failed to delete game');
                      }
                  })
                  .catch(error => {
                      Swal.fire({
                          title: 'Error!',
                          text: error.message || 'Failed to delete game',
                          icon: 'error',
                          confirmButtonColor: '#000'
                      });
                  });
              }
          });
      }
      </script>

      <!-- Add Player Modal -->
      <div class="modal fade" id="addPlayerModal" tabindex="-1" aria-labelledby="addPlayerModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content" style="background-color: #000000; color: white;">
                  <div class="modal-header border-0">
                      <h5 class="modal-title w-100 text-center" id="addPlayerModalLabel" style="font-size: 24px;">
                          ADD OTHER MEMBER FOR TEAM
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                      <form id="addPlayerForm" method="POST" enctype="multipart/form-data">
                          <input type="hidden" id="gameId" name="gameId">
                          
                          <!-- Stage Name Input -->
                          <div class="mb-3">
                              <label for="playerName" class="form-label">Stage name</label>
                              <input type="text" class="form-control" id="playerName" name="playerName" required
                                     style="background: transparent; border: 1px solid white; color: white;">
                          </div>

                          <!-- Role Selection -->
                          <div class="mb-3">
                              <label for="playerRole" class="form-label">Role</label>
                              <select class="form-select" id="playerRole" name="playerRole" required
                                      style="background: transparent; border: 1px solid white; color: white;">
                                  <option value="" disabled selected>Select Role</option>
                                  <option value="Top Lane">Top Lane</option>
                                  <option value="Mid Lane">Mid Lane</option>
                                  <option value="Jungle">Jungle</option>
                                  <option value="Bottom Lane">Bottom Lane</option>
                                  <option value="Support">Support</option>
                              </select>
                          </div>

                          <!-- Image Upload -->
                          <div class="mb-3">
                              <div class="upload-box" style="width: 100%; height: 200px; border: 2px dashed white; position: relative; margin-bottom: 10px;">
                                  <input type="file" id="playerImage" name="playerImage" class="position-absolute top-0 start-0 w-100 h-100 opacity-0" required>
                                  <div id="playerImagePrompt" class="text-center position-absolute top-50 start-50 translate-middle">
                                      <img src="../IMG2/Add.png" alt="Upload" style="width: 50px; height: 50px;">
                                      <p class="mt-2">Upload photo</p>
                                  </div>
                                  <img id="playerImagePreview" src="#" alt="Preview" style="display: none; width: 100%; height: 100%; object-fit: contain;">
                              </div>
                          </div>

                          <!-- Submit Button -->
                          <div class="text-center">
                              <button type="submit" class="btn btn-light px-4 py-2">
                                  Post
                              </button>
                          </div>
                      </form>
                  </div>
              </div>
          </div>
      </div>

      <!-- Edit Player Modal -->
      <div class="modal fade" id="editPlayerModal" tabindex="-1" aria-labelledby="editPlayerModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content" style="background-color: #000000; color: white;">
                  <div class="modal-header border-0">
                      <h5 class="modal-title w-100 text-center" id="editPlayerModalLabel" style="font-size: 24px;">
                          EDIT TEAM MEMBER
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                      <form id="editPlayerForm" method="POST" enctype="multipart/form-data">
                          <input type="hidden" id="editPlayerId" name="playerId">
                          
                          <!-- Stage Name Input -->
                          <div class="mb-3">
                              <label for="editPlayerName" class="form-label">Stage name</label>
                              <input type="text" class="form-control" id="editPlayerName" name="playerName" required
                                     style="background: transparent; border: 1px solid white; color: white;">
                          </div>

                          <!-- Role Selection -->
                          <div class="mb-3">
                              <label for="editPlayerRole" class="form-label">Role</label>
                              <select class="form-select" id="editPlayerRole" name="playerRole" required
                                      style="background: transparent; border: 1px solid white; color: white;">
                                  <option value="" disabled>Select Role</option>
                                  <option value="Top Lane">Top Lane</option>
                                  <option value="Mid Lane">Mid Lane</option>
                                  <option value="Jungle">Jungle</option>
                                  <option value="Bottom Lane">Bottom Lane</option>
                                  <option value="Support">Support</option>
                              </select>
                          </div>

                          <!-- Image Upload -->
                          <div class="mb-3">
                              <div class="upload-box" style="width: 100%; height: 200px; border: 2px dashed white; position: relative; margin-bottom: 10px;">
                                  <input type="file" id="editPlayerImage" name="playerImage" class="position-absolute top-0 start-0 w-100 h-100 opacity-0">
                                  <div id="editPlayerImagePrompt" class="text-center position-absolute top-50 start-50 translate-middle">
                                      <img src="../IMG2/Add.png" alt="Upload" style="width: 50px; height: 50px;">
                                      <p class="mt-2">Upload new photo</p>
                                  </div>
                                  <img id="editPlayerImagePreview" src="#" alt="Preview" style="display: none; width: 100%; height: 100%; object-fit: contain;">
                              </div>
                          </div>

                          <!-- Submit Button -->
                          <div class="text-center">
                              <button type="submit" class="btn btn-light px-4 py-2">
                                  Save Changes
                              </button>
                          </div>
                      </form>
                  </div>
              </div>
          </div>
      </div>

      <!-- Add Player functionality -->
      <script>
      function showAddPlayerModal(gameId) {
          document.getElementById('gameId').value = gameId;
          const modal = new bootstrap.Modal(document.getElementById('addPlayerModal'));
          modal.show();
      }

      // Preview image for Add Player
      document.getElementById('playerImage').addEventListener('change', function(e) {
          const file = e.target.files[0];
          if (file) {
              const reader = new FileReader();
              reader.onload = function(e) {
                  const preview = document.getElementById('playerImagePreview');
                  const prompt = document.getElementById('playerImagePrompt');
                  preview.src = e.target.result;
                  preview.style.display = 'block';
                  prompt.style.display = 'none';
              }
              reader.readAsDataURL(file);
          }
      });

      // Handle Add Player form submission
      document.getElementById('addPlayerForm').addEventListener('submit', function(e) {
          e.preventDefault();
          
          const formData = new FormData(this);
          
          fetch('admin-modules/add_player.php', {
              method: 'POST',
              body: formData
          })
          .then(response => response.json())
          .then(data => {
              if (data.success) {
                  bootstrap.Modal.getInstance(document.getElementById('addPlayerModal')).hide();
                  Swal.fire({
                      title: 'Success!',
                      text: 'Player added successfully',
                      icon: 'success',
                      confirmButtonColor: '#000'
                  }).then(() => {
                      location.href = location.pathname + '?section=' + document.getElementById('currentSection').value;
                  });
              } else {
                  throw new Error(data.message);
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
      });

      // Edit Player functionality
      function showEditPlayerModal() {
          if (!window.selectedPlayer) {
              Swal.fire({
                  title: 'No Player Selected',
                  text: 'Please select a player to edit.',
                  icon: 'warning',
                  confirmButtonColor: '#000'
              });
              return;
          }
          
          // Fill the edit form with selected player data
          document.getElementById('editPlayerId').value = window.selectedPlayer.id;
          document.getElementById('editPlayerName').value = window.selectedPlayer.name;
          document.getElementById('editPlayerRole').value = window.selectedPlayer.role;
          
          const preview = document.getElementById('editPlayerImagePreview');
          const prompt = document.getElementById('editPlayerImagePrompt');
          if (window.selectedPlayer.imagePath) {
              preview.src = '../' + window.selectedPlayer.imagePath;
              preview.style.display = 'block';
              prompt.style.display = 'none';
          }
          
          const modal = new bootstrap.Modal(document.getElementById('editPlayerModal'));
          modal.show();
      }

      // Delete Player functionality
      function deleteSelectedPlayer() {
          if (!window.selectedPlayer) {
              Swal.fire({
                  title: 'No Player Selected',
                  text: 'Please select a player to delete.',
                  icon: 'warning',
                  confirmButtonColor: '#000'
              });
              return;
          }

          Swal.fire({
              title: 'Delete Player?',
              text: 'Are you sure you want to delete this player?',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonColor: '#dc3545',
              cancelButtonColor: '#6c757d',
              confirmButtonText: 'Yes, delete!'
          }).then((result) => {
              if (result.isConfirmed) {
                  fetch('admin-modules/delete_player.php', {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json',
                      },
                      body: JSON.stringify({ id: window.selectedPlayer.id })
                  })
                  .then(response => response.json())
                  .then(data => {
                      if (data.success) {
                          Swal.fire({
                              title: 'Deleted!',
                              text: 'Player has been deleted.',
                              icon: 'success',
                              confirmButtonColor: '#000'
                          }).then(() => {
                              location.href = location.pathname + '?section=' + document.getElementById('currentSection').value;
                          });
                      } else {
                          throw new Error(data.message);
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
      }

      // Add this function to handle player selection
      function handlePlayerSelection(radio, gameId) {
          // Enable/disable edit and delete buttons
          document.getElementById(`editBtn_${gameId}`).disabled = !radio.checked;
          document.getElementById(`deleteBtn_${gameId}`).disabled = !radio.checked;
          
          if (radio.checked) {
              // Store selected player data
              window.selectedPlayer = {
                  id: radio.value,
                  name: radio.dataset.name,
                  role: radio.dataset.role,
                  imagePath: radio.dataset.image
              };
          }
      }
      </script>

      <!-- Handle Edit Player form submission -->
      <script>
      document.getElementById('editPlayerForm').addEventListener('submit', function(e) {
          e.preventDefault();
          
          const formData = new FormData(this);
          
          // Show loading state
          Swal.fire({
              title: 'Updating...',
              text: 'Please wait',
              allowOutsideClick: false,
              didOpen: () => {
                  Swal.showLoading();
              }
          });

          fetch('admin-modules/edit_player.php', {
              method: 'POST',
              body: formData
          })
          .then(response => response.json())
          .then(data => {
              if (data.success) {
                  // Close the modal
                  bootstrap.Modal.getInstance(document.getElementById('editPlayerModal')).hide();
                  
                  // Show success message
                  Swal.fire({
                      title: 'Success!',
                      text: 'Player updated successfully',
                      icon: 'success',
                      confirmButtonColor: '#000'
                  }).then(() => {
                      location.href = location.pathname + '?section=' + document.getElementById('currentSection').value;
                  });
              } else {
                  throw new Error(data.message || 'Failed to update player');
              }
          })
          .catch(error => {
              console.error('Error:', error);
              Swal.fire({
                  title: 'Error!',
                  text: error.message || 'Something went wrong',
                  icon: 'error',
                  confirmButtonColor: '#000'
              });
          });
      });

      // Add image preview for edit form
      document.getElementById('editPlayerImage').addEventListener('change', function(e) {
          const file = e.target.files[0];
          if (file) {
              const reader = new FileReader();
              reader.onload = function(e) {
                  const preview = document.getElementById('editPlayerImagePreview');
                  const prompt = document.getElementById('editPlayerImagePrompt');
                  preview.src = e.target.result;
                  preview.style.display = 'block';
                  prompt.style.display = 'none';
              }
              reader.readAsDataURL(file);
          }
      });
      </script>

      <!-- Add this JavaScript function -->
      <script>
      function resetAddGameForm() {
          // Reset the form
          document.getElementById('addGameForm').reset();
          
          // Reset the image preview
          const preview = document.getElementById('imagePreview');
          const uploadPrompt = document.getElementById('uploadPrompt');
          preview.src = '#';
          preview.style.display = 'none';
          uploadPrompt.style.display = 'block';
      }
      </script>

      <!-- Add game form submission -->
      <script>
      document.getElementById('addGameForm').addEventListener('submit', function(e) {
          e.preventDefault();
          
          const formData = new FormData(this);
          const gameTitle = formData.get('gameTitle');
          const gameImage = formData.get('gameImage');

          if (!gameTitle || !gameImage) {
              Swal.fire({
                  title: 'Error!',
                  text: 'Please fill in all required fields and select an image',
                  icon: 'error',
                  confirmButtonColor: '#000'
              });
              return;
          }

          fetch('admin-modules/process_add_game.php', {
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
              if (data.success) {
                  // Close the modal
                  const modal = bootstrap.Modal.getInstance(document.getElementById('addGameModal'));
                  modal.hide();
                  
                  // Show success message
                  Swal.fire({
                      title: 'Success!',
                      text: 'New esports game added successfully',
                      icon: 'success',
                      confirmButtonColor: '#000'
                  }).then(() => {
                      location.reload();
                  });
              } else {
                  throw new Error(data.message || 'Failed to add new esports game');
              }
          })
          .catch(error => {
              console.error('Error:', error);
              Swal.fire({
                  title: 'Error!',
                  text: error.message || 'Something went wrong',
                  icon: 'error',
                  confirmButtonColor: '#000'
              });
          });
      });
      </script>

      <!-- Edit Game Modal -->
      <div class="modal fade" id="editGameModal" tabindex="-1" aria-labelledby="editGameModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content" style="background-color: black; color: white;">
                  <div class="modal-header border-0">
                      <h5 class="modal-title" id="editGameModalLabel">Edit Esports Game</h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                      <form id="editGameForm">
                          <input type="hidden" id="editGameId" name="gameId">
                          
                          <div class="mb-3">
                              <label for="editGameTitle" class="form-label">Game Title</label>
                              <input type="text" class="form-control" id="editGameTitle" name="gameTitle" required
                                     style="background: transparent; border: 1px solid white; color: white;">
                          </div>

                          <div class="mb-3">
                              <label for="editGameImage" class="form-label">Game Image (Optional)</label>
                              <input type="file" class="form-control" id="editGameImage" name="gameImage" accept="image/*"
                                     style="background: transparent; border: 1px solid white; color: white;">
                              <div class="mt-2">
                                  <img id="editImagePreview" src="" alt="" style="max-width: 100%; display: none;">
                              </div>
                          </div>

                          <div class="text-end">
                              <button type="submit" class="btn btn-light">Save Changes</button>
                          </div>
                      </form>
                  </div>
              </div>
          </div>
      </div>

      <!-- Edit Game functionality -->
      <script>
      function editGame(event, gameId, gameTitle) {
          event.stopPropagation(); // Prevent card click event

          // Populate the edit form
          document.getElementById('editGameId').value = gameId;
          document.getElementById('editGameTitle').value = gameTitle;

          // Show the modal
          const modal = new bootstrap.Modal(document.getElementById('editGameModal'));
          modal.show();
      }

      // Handle edit form submission
      document.getElementById('editGameForm').addEventListener('submit', async function(e) {
          e.preventDefault();
          
          try {
              const formData = new FormData(this);
              const gameId = formData.get('gameId');
              
              // Show loading state
              Swal.fire({
                  title: 'Updating...',
                  text: 'Please wait',
                  allowOutsideClick: false,
                  showConfirmButton: false,
                  willOpen: () => {
                      Swal.showLoading();
                  }
              });

              const response = await fetch('admin-modules/edit_game.php', {
                  method: 'POST',
                  body: formData
              });

              const responseText = await response.text();
              let data;
              
              try {
                  data = JSON.parse(responseText);
              } catch (error) {
                  console.error('Server response:', responseText);
                  throw new Error('Server returned invalid response');
              }

              if (data.success) {
                  // Close the modal first
                  const modal = bootstrap.Modal.getInstance(document.getElementById('editGameModal'));
                  modal.hide();

                  // Update the game card in real-time
                  const gameCard = document.querySelector(`[data-game-id="${gameId}"]`);
                  if (gameCard) {
                      const titleElement = gameCard.querySelector('.game-title h4');
                      const imageElement = gameCard.querySelector('img[alt]');
                      const sectionId = `${formData.get('gameTitle').toLowerCase().replace(/\s+/g, '')}Section`;
                      
                      // Update title
                      titleElement.textContent = formData.get('gameTitle').toUpperCase();
                      imageElement.alt = formData.get('gameTitle');
                      
                      // Update onclick handler with new section ID
                      imageElement.onclick = () => showGameSection(sectionId);

                      // Update image if provided in response
                      if (data.data && data.data.icon_path) {
                          const newImagePath = '../' + data.data.icon_path;
                          imageElement.src = newImagePath;
                      }

                      // Update section ID if title changed
                      const gameSection = document.getElementById(sectionId);
                      if (gameSection) {
                          gameSection.id = sectionId;
                      }
                  }

                  // Show success message
                  Swal.fire({
                      title: 'Success!',
                      text: 'Game updated successfully',
                      icon: 'success',
                      confirmButtonColor: '#000'
                  });
              } else {
                  throw new Error(data.message || 'Failed to update game');
              }
          } catch (error) {
              console.error('Error:', error);
              Swal.fire({
                  title: 'Error!',
                  text: error.message,
                  icon: 'error',
                  confirmButtonColor: '#000'
              });
          }
      });

      // Add image preview for edit form
      document.getElementById('editGameImage').addEventListener('change', function(e) {
          const file = e.target.files[0];
          if (file) {
              const reader = new FileReader();
              reader.onload = function(e) {
                  const preview = document.getElementById('editImagePreview');
                  preview.src = e.target.result;
                  preview.style.display = 'block';
              }
              reader.readAsDataURL(file);
          }
      });
      </script>
    </div>
  </div>
  <!-- Add this hidden input right after the body tag -->
  <input type="hidden" id="currentSection" value="">
</body>
</html>