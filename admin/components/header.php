<div class="topbar-container">
    <nav class="navbar navbar-expand navbar-light bg-navbar topbar mb-4 static-top" style="background-color: black;">
        <button id="sidebarToggleTop" class="btn btn-link rounded-circle mr-3">
            <i class="d-md-none fa fa-bars"></i>
        </button>
    <ul class="navbar-nav ml-auto ms-auto d-flex align-items-center" style="gap: 12px; padding-right: 24px;">
            <!-- Logout Icon -->
            <li class="nav-item d-flex align-items-center">
                <!-- Profile comes first -->
                <a href="#" class="btn rounded-0 d-flex align-items-center p-0 me-3 mr-3">
                    <?php if (!empty($admin_info['profile_image'])): ?>
                        <img src="<?php echo $admin_info['profile_image']; ?>" 
                             alt="Profile" 
                             class="rounded-circle" 
                             style="width: 35px; height: 35px; object-fit: cover;">
                    <?php else: ?>
                        <img src="../IMG2/admin.png" 
                             alt="Default Profile" 
                             class="rounded-circle" 
                             style="width: 35px; height: 35px; object-fit: cover; filter: grayscale(100%);">
                    <?php endif; ?>
                </a>
                <!-- Then logout icon -->
                <a href="#" class="btn rounded-0 d-flex align-items-center p-0" id="logoutBtn" aria-label="Logout" title="Logout">
                    <img src="../IMG2/logout-icon.svg" alt="Logout" style="width: 26px; height: 26px; display: block;" />
                </a>
            </li>
        </ul>
    </nav>

    <!-- Add this script for logout functionality -->
    <script>
    document.getElementById('logoutBtn').addEventListener('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Are you sure you want to logout?',
            text: "You will be redirected to the login page",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#000000',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, logout!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to logout script
                window.location.href = 'logout.php';
            }
        });
    });
    </script>
</div> 