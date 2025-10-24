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

// Fetch games from database
$games_query = "SELECT * FROM games ORDER BY created_at DESC";
$games_result = mysqli_query($con, $games_query);
$games = mysqli_fetch_all($games_result, MYSQLI_ASSOC);

// Fetch videos for each game
$videos_query = "SELECT * FROM videos ORDER BY game_id, created_at DESC";
$videos_result = mysqli_query($con, $videos_query);
$videosByGame = [];
while ($video = mysqli_fetch_assoc($videos_result)) {
    if (!isset($videosByGame[$video['game_id']])) {
        $videosByGame[$video['game_id']] = [];
    }
    $videosByGame[$video['game_id']][] = $video;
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
  <link href="img/logo/logo.png" rel="icon">
  <title>Webtek Admin</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../img/K.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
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
      transition: transform 0.2s ease-in-out;
      border-radius: 15px;
      overflow: hidden;
      margin: 0 auto;
    }

    .card:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    .card a {
      color: black;
    }
    .card a:hover {
      color: #7F7F7F;
    }

    .card-body {
      padding: 1.5rem;
      height: 100%;
    }

    .overlay {
      display: flex;
      background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.8));
    }

    /* Responsive adjustments */
    @media (max-width: 992px) {
      .card {
        width: 100% !important;
        height: auto !important;
        aspect-ratio: 1/1;
      }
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

    .tournament-container {
      width: 100%;
      max-width: 300px;
    }

    .tournament-text {
      white-space: normal;
      overflow-wrap: break-word;
    }

    .dropdown {
    width: 100%;
    max-width: 600px;  /* Increased to fit longer text */
}

.dropdown-toggle {
    width: 100%;
    white-space: nowrap !important;  /* Prevent word break on larger screens */
    text-align: left;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-right: 20px;  /* Space for dropdown arrow */
}

.dropdown-menu {
    width: 100%;
    min-width: 100%;
}

.dropdown-item {
    white-space: nowrap !important;  /* Prevent word break on larger screens */
}

.dropdown-item-admin {
    white-space: nowrap !important;  /* Prevent word break on larger screens */
    color: black !important;  /* Force black text color */
}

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

    .dropdown-item-admin {
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
    }
}

.delete-overlay {
    position: absolute;
    top: 10px;
    left: 10px;
    width: 30px;
    height: 30px;
    background-color: #dc3545;
    color: white;
    border-radius: 50%;
    display: none;
    justify-content: center;
    align-items: center;
    font-weight: bold;
    cursor: pointer;
    z-index: 1000;
    transition: background-color 0.3s;
}

.delete-overlay:hover {
    background-color: #c82333;
}

.show-delete .delete-overlay {
    display: flex;
}

.video-container-wrapper {
    position: relative;
}

.video-container-wrapper.show-delete {
    opacity: 0.8;
}

.video-container-wrapper.show-delete:hover {
    opacity: 1;
}

@media (forced-colors: active) {
    /* Add your high contrast styles here */
    .btn-close-white {
        filter: invert(1);
    }
}

/* Ensure proper focus visibility */
:focus-visible {
    outline: 2px solid #fff;
    outline-offset: 2px;
}

/* Improve modal accessibility */
.modal-dialog {
    outline: none;
}

.modal-content {
    border: 2px solid #fff;
}

/* Ensure proper contrast */
.btn-close-white {
    opacity: 1;
}

.btn-group .btn {
    padding: 10px 20px;
    font-size: 1rem;
}

.btn-group .btn.active {
    background-color: white;
    color: black;
}

.btn-outline-light:hover {
    background-color: rgba(255, 255, 255, 0.1);
}

.btn-outline-light.active:hover {
    background-color: white;
    color: black;
}
  </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <!-- Sidebar -->
        <?php include 'components/sidebar.php'; ?>
        
        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">
            <?php include 'components/header.php'; ?>

            <!-- Main Content -->
            <div class="container-fluid">
                <!-- Main Section (Game Cards) -->
                <div id="mainSection" class="my-5">
                    <!-- Game Cards Grid -->
                    <div class="row" id="gamesSection">
                        <?php foreach ($games as $game): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card game-card" 
                                 data-section-id="<?= strtolower(str_replace(' ', '', $game['title'])) ?>Section"
                                 style="width: 430px; height: 430px; background-color: #000000; border: none; cursor: pointer;">
                                <div class="card-body p-0 position-relative">
                                    <!-- Game Image -->
                                    <img src="../<?= htmlspecialchars($game['icon_path']) ?>" 
                                         alt="<?= htmlspecialchars($game['title']) ?>" 
                                         style="width: 100%; height: 100%; object-fit: cover;">
                                    
                                    <!-- Dark Overlay -->
                                    <div class="overlay"></div>
                                    
                                    <!-- Game Title -->
                                    <div class="game-title">
                                        <h4 class="m-0"><?= htmlspecialchars(strtoupper($game['title'])) ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Game-specific Video Sections -->
                <div class="game-sections-container">
                    <?php foreach ($games as $game): ?>
                    <div class="game-section" style="display: none;" id="<?= strtolower(str_replace(' ', '', $game['title'])) ?>Section">
                        <!-- Back Button -->
                        <button class="btn btn-dark px-4 py-2 mb-4" onclick="showGamesSection()" 
                                style="display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-chevron-left"></i>
                            <span>Back to Games</span>
                        </button>

                        <!-- Action Buttons - Moved inside each game section -->
                        <div class="d-flex justify-content-end mb-4">
                            <button class="btn btn-warning px-4 py-2" onclick="showAddVideoModal(<?= $game['id'] ?>)" 
                                    style="font-size: 1.2rem; border-radius: 5px; background-color: #000000; color: white;">
                                Add
                            </button>
                            <button class="btn btn-danger ms-3 me-5 px-4 py-2 delete-toggle-btn" 
                                    style="font-size: 1.2rem; background-color: #8C0402;">
                                Delete
                            </button>
                        </div>

                        <!-- Videos Grid -->
                        <div class="row">
                            <?php if (isset($videosByGame[$game['id']])): ?>
                                <?php foreach ($videosByGame[$game['id']] as $video): ?>
                                <div class="col-lg-6 mb-4">
                                    <div class="video-container-wrapper" data-video-id="<?= $video['id'] ?>">
                                        <div class="delete-overlay">X</div>
                                        <div class="ratio ratio-16x9">
                                            <?php 
                                            $videoUrl = htmlspecialchars($video['video_url']);
                                            // Check if it's a YouTube URL
                                            if (strpos($videoUrl, 'youtube.com/watch?v=') !== false) {
                                                $videoUrl = str_replace('watch?v=', 'embed/', $videoUrl);
                                                echo '<iframe src="' . $videoUrl . '" frameborder="0" allowfullscreen></iframe>';
                                            } 
                                            // Check if it's a youtu.be URL
                                            elseif (strpos($videoUrl, 'youtu.be/') !== false) {
                                                $videoUrl = str_replace('youtu.be/', 'youtube.com/embed/', $videoUrl);
                                                echo '<iframe src="' . $videoUrl . '" frameborder="0" allowfullscreen></iframe>';
                                            }
                                            // Check if it's a Facebook video
                                            elseif (strpos($videoUrl, 'facebook.com') !== false || strpos($videoUrl, 'fb.watch') !== false) {
                                                echo '<iframe src="https://www.facebook.com/plugins/video.php?href=' . urlencode($videoUrl) . '&show_text=false" 
                                                        frameborder="0" allowfullscreen></iframe>';
                                            }
                                            // For all other URLs, display in an iframe
                                            elseif (filter_var($videoUrl, FILTER_VALIDATE_URL)) {
                                                echo '<iframe src="' . $videoUrl . '" frameborder="0" allowfullscreen></iframe>';
                                            }
                                            // For local videos
                                            else {
                                                $videoPath = strpos($videoUrl, 'uploads/') === 0 ? '../' . $videoUrl : $videoUrl;
                                                echo '<video controls width="100%" height="100%">
                                                        <source src="' . htmlspecialchars($videoPath) . '" type="video/mp4">
                                                        Your browser does not support the video tag.
                                                      </video>';
                                            }
                                            ?>
                                        </div>
                                        <h5 class="mt-2"><?= htmlspecialchars($video['title']) ?></h5>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12 text-center">
                                    <p>No highlight videos added yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Update the Add Video Modal -->
    <div class="modal fade" id="addVideoModal" tabindex="-1" role="dialog" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="background-color: #000000; color: white;">
                <div class="modal-header border-0">
                    <h5 class="modal-title w-100 text-center" id="addVideoModalLabel" style="font-size: 24px;">
                        ADD HIGHLIGHT</br>CLIPS
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" onclick="closeAddVideoModal()"></button>
                </div>
                <div class="modal-body">
                    <form id="addVideoForm" method="POST" enctype="multipart/form-data">
                        <input type="hidden" id="gameId" name="gameId">
                        
                        <!-- Video Title -->
                        <div class="mb-3">
                            <label for="videoTitle" class="form-label">Stage name</label>
                            <input type="text" class="form-control" id="videoTitle" name="videoTitle" required
                                   style="background: transparent; border: 1px solid white; color: white;">
                        </div>

                        <!-- Upload Type Selection Buttons -->
                        <div class="mb-3 text-center">
                            <div class="btn-group" role="group" aria-label="Upload type selection">
                                <button type="button" class="btn btn-outline-light" id="externalLinkBtn">External Link</button>
                                <button type="button" class="btn btn-outline-light" id="internalFileBtn">Internal File</button>
                            </div>
                        </div>

                        <!-- Video URL Section -->
                        <div id="urlSection" class="mb-3" style="display: none;">
                            <label for="videoUrl" class="form-label">Video URL</label>
                            <input type="url" class="form-control" id="videoUrl" name="videoUrl"
                                   style="background: transparent; border: 1px solid white; color: white;"
                                   placeholder="https://www.youtube.com/watch?v=...">
                        </div>

                        <!-- Video File Upload Section -->
                        <div id="fileSection" class="mb-3" style="display: none;">
                            <label for="videoUpload" class="form-label">Upload video</label>
                            <div class="upload-box" style="width: 100%; height: 180px; border: 1px solid white; position: relative; overflow: hidden;">
                                <input type="file" id="videoUpload" name="videoFile" 
                                       class="position-absolute top-0 start-0 w-100 h-100 opacity-0 z-3"
                                       accept="video/*">
                                <div id="uploadPrompt" class="d-flex flex-column align-items-center justify-content-center position-absolute top-0 start-0 w-100 h-100">
                                    <img src="../IMG2/Add.png" alt="Upload" style="width: 50px; height: 40px;">
                                </div>
                                <video id="videoPreview" class="position-absolute top-0 start-0 w-100 h-100 object-fit-contain"
                                       style="display: none;"
                                       controls>
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-center">
                            <button type="submit" class="btn btn-light px-4">
                                Post
                            </button>
                        </div>
                    </form>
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

    <!-- Move your custom JavaScript after all other scripts -->
    <script>
        // Global function for closing the modal
        function closeAddVideoModal() {
            const modalElement = document.getElementById('addVideoModal');
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) {
                modal.hide();
                // Reset form
                const addVideoForm = document.getElementById('addVideoForm');
                if (addVideoForm) {
                    addVideoForm.reset();
                    document.getElementById('videoTitle').value = '';
                    document.getElementById('videoUrl').value = '';
                    document.getElementById('videoUpload').value = '';
                    document.getElementById('videoPreview').style.display = 'none';
                    document.getElementById('uploadPrompt').style.display = 'flex';
                    document.getElementById('urlSection').style.display = 'none';
                    document.getElementById('fileSection').style.display = 'none';
                    document.getElementById('externalLinkBtn').classList.remove('active');
                    document.getElementById('internalFileBtn').classList.remove('active');
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Show/Hide Game Sections with localStorage
            function showGameSection(sectionId) {
                document.getElementById('mainSection').style.display = 'none';
                const sections = document.getElementsByClassName('game-section');
                for (let section of sections) {
                    section.style.display = 'none';
                }
                document.getElementById(sectionId).style.display = 'block';
                // Save current section to localStorage
                localStorage.setItem('currentGameSection', sectionId);
            }

            function showGamesSection() {
                document.getElementById('mainSection').style.display = 'block';
                const sections = document.getElementsByClassName('game-section');
                for (let section of sections) {
                    section.style.display = 'none';
                }
                // Clear the stored section
                localStorage.removeItem('currentGameSection');
            }

            // Check if there was a previously active section
            const lastActiveSection = localStorage.getItem('currentGameSection');
            if (lastActiveSection) {
                showGameSection(lastActiveSection);
            }

            // Make functions globally available
            window.showGameSection = showGameSection;
            window.showGamesSection = showGamesSection;

            // Add click handlers for game cards
            const gameCards = document.querySelectorAll('.game-card');
            gameCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    const sectionId = e.currentTarget.getAttribute('data-section-id');
                    if (sectionId) {
                        showGameSection(sectionId);
                    }
                });
            });

            // Delete Mode Toggle for each game section
            const deleteToggleBtns = document.querySelectorAll('.delete-toggle-btn');
            deleteToggleBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Find the closest game section and toggle delete mode only for its videos
                    const gameSection = this.closest('.game-section');
                    const wrappers = gameSection.querySelectorAll('.video-container-wrapper');
                    wrappers.forEach(wrapper => {
                        wrapper.classList.toggle('show-delete');
                    });
                    
                    // Update button text
                    if (this.textContent.trim() === 'Delete') {
                        this.textContent = 'Cancel';
                        this.style.backgroundColor = '#6c757d'; // Grey color for cancel
                    } else {
                        this.textContent = 'Delete';
                        this.style.backgroundColor = '#8C0402'; // Original red color
                    }
                });
            });

            // Video Upload Preview
            const videoUpload = document.getElementById('videoUpload');
            if (videoUpload) {
                videoUpload.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const videoPreview = document.getElementById('videoPreview');
                        const uploadPrompt = document.getElementById('uploadPrompt');
                        
                        // Clear URL input if file is selected
                        document.getElementById('videoUrl').value = '';
                        
                        // Create object URL for preview
                        const objectUrl = URL.createObjectURL(file);
                        videoPreview.src = objectUrl;
                        videoPreview.style.display = 'block';
                        uploadPrompt.style.display = 'none';

                        // Load metadata and show first frame
                        videoPreview.addEventListener('loadedmetadata', function() {
                            // Set current time to 0 to show first frame
                            videoPreview.currentTime = 0;
                        });
                        
                        // Add event listener to clean up object URL when done
                        videoPreview.addEventListener('loadeddata', function() {
                            URL.revokeObjectURL(objectUrl);
                        });

                        // Enable video controls
                        videoPreview.controls = true;
                    }
                });
            }

            // Handle form submission
            const addVideoForm = document.getElementById('addVideoForm');
            if (addVideoForm) {
                addVideoForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const videoUrl = formData.get('videoUrl');
                    const videoFile = formData.get('videoFile');
                    const gameId = formData.get('gameId');
                    
                    // Check if either URL or file is provided
                    if (!videoUrl && (!videoFile || videoFile.size === 0)) {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Please provide either a video URL or upload a video file',
                            icon: 'error',
                            confirmButtonColor: '#000'
                        });
                        return;
                    }
                    
                    // Close modal first
                    const modalElement = document.getElementById('addVideoModal');
                    const modal = new bootstrap.Modal(modalElement);
                    modal.hide();
                    
                    // Show loading state with a timeout
                    let loadingTimeout = setTimeout(() => {
                        Swal.close();
                        Swal.fire({
                            title: 'Error!',
                            text: 'Request timed out. Please try again.',
                            icon: 'error',
                            confirmButtonColor: '#000'
                        });
                    }, 30000);

                    Swal.fire({
                        title: 'Uploading...',
                        text: 'Please wait while we process your video',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Send to server
                    fetch('admin-modules/add_video.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        clearTimeout(loadingTimeout);
                        if (data.success) {
                            // Create new video element
                            const videoContainer = document.createElement('div');
                            videoContainer.className = 'col-lg-6 mb-4';
                            
                            let videoHtml = `
                                <div class="video-container-wrapper" data-video-id="${data.id}">
                                    <div class="delete-overlay">X</div>
                                    <div class="ratio ratio-16x9">`;
                            
                            let finalVideoPath = '';
                            
                            if (videoFile && videoFile.size > 0) {
                                // For internal video files
                                finalVideoPath = data.video_path ? '../' + data.video_path : data.videoPath;
                                
                                // Create a copy of the file for immediate playback
                                const fileBlob = new Blob([videoFile], { type: videoFile.type || 'video/mp4' });
                                const blobUrl = URL.createObjectURL(fileBlob);
                                
                                videoHtml += `
                                    <video controls width="100%" height="100%" preload="auto" playsinline autoplay>
                                        <source src="${blobUrl}" type="${videoFile.type || 'video/mp4'}">
                                        <source src="${finalVideoPath}" type="${videoFile.type || 'video/mp4'}">
                                        Your browser does not support the video tag.
                                    </video>`;

                                // Clean up blob URL after video loads
                                const cleanupBlobUrl = () => {
                                    const video = videoContainer.querySelector('video');
                                    if (video) {
                                        URL.revokeObjectURL(blobUrl);
                                        video.removeEventListener('loadeddata', cleanupBlobUrl);
                                    }
                                };

                                // Add cleanup listener after container is added to DOM
                                setTimeout(() => {
                                    const video = videoContainer.querySelector('video');
                                    if (video) {
                                        video.addEventListener('loadeddata', cleanupBlobUrl);
                                    }
                                }, 0);
                            } else if (videoUrl) {
                                // For external URLs
                                let embedUrl = videoUrl;
                                if (videoUrl.includes('youtube.com/watch?v=')) {
                                    embedUrl = videoUrl.replace('watch?v=', 'embed/');
                                } else if (videoUrl.includes('youtu.be/')) {
                                    embedUrl = videoUrl.replace('youtu.be/', 'youtube.com/embed/');
                                } else if (videoUrl.includes('facebook.com') || videoUrl.includes('fb.watch')) {
                                    embedUrl = `https://www.facebook.com/plugins/video.php?href=${encodeURIComponent(videoUrl)}&show_text=false`;
                                }
                                
                                videoHtml += `<iframe src="${embedUrl}" 
                                                    frameborder="0" 
                                                    allowfullscreen 
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                    style="width: 100%; height: 100%;">
                                            </iframe>`;
                            }
                            
                            videoHtml += `
                                    </div>
                                    <h5 class="mt-2">${data.title || formData.get('videoTitle')}</h5>
                                </div>`;
                            
                            videoContainer.innerHTML = videoHtml;

                            // Find the current game section and add the new video
                            const gameSection = document.querySelector(`.game-section[style*="display: block"]`);
                            const videosGrid = gameSection.querySelector('.row');
                            
                            // Remove "No videos" message if it exists
                            const noVideosMessage = videosGrid.querySelector('p');
                            if (noVideosMessage && noVideosMessage.textContent.includes('No highlight videos')) {
                                noVideosMessage.parentElement.remove();
                            }
                            
                            // Add the new video at the start of the grid
                            videosGrid.insertBefore(videoContainer, videosGrid.firstChild);

                            // For internal videos, ensure proper loading
                            if (videoFile && videoFile.size > 0 && finalVideoPath) {
                                const newVideo = videoContainer.querySelector('video');
                                if (newVideo) {
                                    // Force immediate playback
                                    newVideo.preload = 'auto';
                                    
                                    // Show first frame immediately
                                    newVideo.addEventListener('loadeddata', function onLoad() {
                                        newVideo.currentTime = 0;
                                        newVideo.play().then(() => {
                                            setTimeout(() => {
                                                newVideo.pause();
                                            }, 100);
                                        }).catch(console.error);
                                        newVideo.removeEventListener('loadeddata', onLoad);
                                    });
                                    
                                    // Show success message
                                    Swal.fire({
                                        title: 'Success!',
                                        text: 'Video uploaded successfully!',
                                        icon: 'success',
                                        confirmButtonColor: '#000'
                                    }).then(() => {
                                        videoContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                    });

                                    // Handle any loading errors
                                    newVideo.addEventListener('error', function(e) {
                                        console.error('Video loading error:', e);
                                        const timestamp = new Date().getTime();
                                        newVideo.src = `${finalVideoPath}?t=${timestamp}`;
                                        newVideo.load();
                                    });
                                }
                            } else {
                                // For external videos, show success immediately
                                Swal.fire({
                                    title: 'Success!',
                                    text: data.message || 'Video has been added successfully',
                                    icon: 'success',
                                    confirmButtonColor: '#000'
                                });
                            }

                            // Clear form
                            addVideoForm.reset();
                            document.getElementById('videoTitle').value = '';
                            document.getElementById('videoUrl').value = '';
                            document.getElementById('videoUpload').value = '';
                            document.getElementById('videoPreview').style.display = 'none';
                            document.getElementById('uploadPrompt').style.display = 'flex';
                            document.getElementById('urlSection').style.display = 'none';
                            document.getElementById('fileSection').style.display = 'none';
                            document.getElementById('externalLinkBtn').classList.remove('active');
                            document.getElementById('internalFileBtn').classList.remove('active');
                        } else {
                            throw new Error(data.message || 'Failed to add video');
                        }
                    })
                    .catch(error => {
                        clearTimeout(loadingTimeout);
                        console.error('Upload error:', error);
                        Swal.fire({
                            title: 'Error!',
                            text: error.message || 'Something went wrong while uploading the video',
                            icon: 'error',
                            confirmButtonColor: '#000'
                        });
                    });
                });

                // Reset form when modal is hidden
                const modalElement = document.getElementById('addVideoModal');
                modalElement.addEventListener('hidden.bs.modal', function () {
                    addVideoForm.reset();
                    document.getElementById('videoPreview').style.display = 'none';
                    document.getElementById('uploadPrompt').style.display = 'flex';
                    urlSection.style.display = 'none';
                    fileSection.style.display = 'none';
                    externalLinkBtn.classList.remove('active');
                    internalFileBtn.classList.remove('active');
                });
            }

            // Delete Video Functionality
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('delete-overlay')) {
                    const videoContainer = e.target.closest('.video-container-wrapper');
                    if (!videoContainer) return;
                    
                    const videoId = videoContainer.getAttribute('data-video-id');
                    if (!videoId) {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Could not identify video to delete',
                            icon: 'error',
                            confirmButtonColor: '#000'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Delete Video?',
                        text: 'Are you sure you want to delete this video? This cannot be undone.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#000',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, delete it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Show loading state
                            Swal.fire({
                                title: 'Deleting...',
                                text: 'Please wait while we delete the video',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            // Create FormData object
                            const formData = new FormData();
                            formData.append('videoId', videoId);

                            // Send delete request to server
                            fetch('admin-modules/delete_video.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.json())
                            .then(result => {
                                if (result.success) {
                                    // Remove the video container from the UI with animation
                                    videoContainer.style.opacity = '0';
                                    videoContainer.style.transition = 'opacity 0.3s ease';
                                    
                                    setTimeout(() => {
                                        const parentCol = videoContainer.closest('.col-lg-6');
                                        if (parentCol) {
                                            parentCol.remove();
                                            
                                            // Check if there are no more videos
                                            const parentRow = document.querySelector('.game-section[style*="display: block"] .row');
                                            if (parentRow && !parentRow.querySelector('.video-container-wrapper')) {
                                                parentRow.innerHTML = '<div class="col-12 text-center"><p>No highlight videos added yet.</p></div>';
                                            }
                                        }
                                        
                                        Swal.fire({
                                            title: 'Deleted!',
                                            text: 'The video has been removed successfully.',
                                            icon: 'success',
                                            confirmButtonColor: '#000'
                                        });
                                    }, 300);
                                } else {
                                    throw new Error(result.message || 'Failed to delete video');
                                }
                            })
                            .catch(error => {
                                console.error('Delete error:', error);
                                Swal.fire({
                                    title: 'Error!',
                                    text: error.message || 'Something went wrong while deleting the video. Please try again.',
                                    icon: 'error',
                                    confirmButtonColor: '#000'
                                });
                            });
                        }
                    });
                }
            });

            // Update modal initialization
            window.showAddVideoModal = function(gameId) {
                document.getElementById('gameId').value = gameId;
                const modalElement = document.getElementById('addVideoModal');
                const modal = new bootstrap.Modal(modalElement);
                modal.show();

                // Add click event for close button
                const closeButton = modalElement.querySelector('.btn-close');
                if (closeButton) {
                    closeButton.addEventListener('click', function() {
                        modal.hide();
                        // Reset form
                        const addVideoForm = document.getElementById('addVideoForm');
                        if (addVideoForm) {
                            addVideoForm.reset();
                            document.getElementById('videoTitle').value = '';
                            document.getElementById('videoUrl').value = '';
                            document.getElementById('videoUpload').value = '';
                            document.getElementById('videoPreview').style.display = 'none';
                            document.getElementById('uploadPrompt').style.display = 'flex';
                            document.getElementById('urlSection').style.display = 'none';
                            document.getElementById('fileSection').style.display = 'none';
                            document.getElementById('externalLinkBtn').classList.remove('active');
                            document.getElementById('internalFileBtn').classList.remove('active');
                        }
                    });
                }
            };

            // Add global close modal function
            function closeAddVideoModal() {
                const modalElement = document.getElementById('addVideoModal');
                const modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) {
                    modal.hide();
                    // Reset form
                    const addVideoForm = document.getElementById('addVideoForm');
                    if (addVideoForm) {
                        addVideoForm.reset();
                        document.getElementById('videoTitle').value = '';
                        document.getElementById('videoUrl').value = '';
                        document.getElementById('videoUpload').value = '';
                        document.getElementById('videoPreview').style.display = 'none';
                        document.getElementById('uploadPrompt').style.display = 'flex';
                        document.getElementById('urlSection').style.display = 'none';
                        document.getElementById('fileSection').style.display = 'none';
                        document.getElementById('externalLinkBtn').classList.remove('active');
                        document.getElementById('internalFileBtn').classList.remove('active');
                    }
                }
            }

            // Add event listener for ESC key
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeAddVideoModal();
                }
            });

            // Add event listener for clicking outside the modal
            const addVideoModal = document.getElementById('addVideoModal');
            if (addVideoModal) {
                addVideoModal.addEventListener('click', function(event) {
                    if (event.target === this) {
                        closeAddVideoModal();
                    }
                });
            }

            const externalLinkBtn = document.getElementById('externalLinkBtn');
            const internalFileBtn = document.getElementById('internalFileBtn');
            const urlSection = document.getElementById('urlSection');
            const fileSection = document.getElementById('fileSection');

            externalLinkBtn.addEventListener('click', function() {
                urlSection.style.display = 'block';
                fileSection.style.display = 'none';
                externalLinkBtn.classList.add('active');
                internalFileBtn.classList.remove('active');
                // Clear file input
                document.getElementById('videoUpload').value = '';
                document.getElementById('videoPreview').style.display = 'none';
                document.getElementById('uploadPrompt').style.display = 'flex';
            });

            internalFileBtn.addEventListener('click', function() {
                urlSection.style.display = 'none';
                fileSection.style.display = 'block';
                internalFileBtn.classList.add('active');
                externalLinkBtn.classList.remove('active');
                // Clear URL input
                document.getElementById('videoUrl').value = '';
            });

            // Add event listener for the close button
            const closeBtn = document.querySelector('#addVideoModal .btn-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', closeAddVideoModal);
            }

            // Add event listener for ESC key
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeAddVideoModal();
                }
            });
        });
    </script>

    <!-- Add this script to ensure jQuery is loaded -->
    <script>
        if (typeof jQuery === 'undefined') {
            document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>');
        }
    </script>
</body>
</html>