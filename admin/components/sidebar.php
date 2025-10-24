<style>
.sidebar{
  height: 100%;
}
</style>



<div class="sidebar-container">
    <ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php" style="background-color: black;">
            <div class="sidebar-brand-icon">
                <img src="../IMG2/WEBTEKlogo.jpg    ">
            </div>
            <div class="sidebar-brand-text mx-3">ADMIN</div>
            <div class="d-md-none" style="position: absolute; right: 1rem;">
                <span id="sidebarToggle" style="color: white; cursor: pointer; font-size: 20px; background: none;"></span>
            </div>
        </a>
        <hr class="sidebar-divider my-0">
        
        <?php
        $menu_items = [
            ['url' => 'index.php', 'icon' => 'admin.png', 'text' => 'Webtek Admin'],
            ['url' => 'users.php', 'icon' => 'users.png', 'text' => 'Users'],
            ['url' => 'merch.php', 'icon' => 'merchi.png', 'text' => 'Products'],
            ['url' => 'orders.php', 'icon' => 'admin.png', 'text' => 'Orders'],
            ['url' => 'feedback.php', 'icon' => 'admin.png', 'text' => 'Feedback'],
            ['url' => 'chatbot.php', 'icon' => 'admin.png', 'text' => 'Chatbot Management']
            // ['url' => 'restricted_users.php', 'icon' => 'admin.png', 'text' => 'Restricted Users'],
            // ['url' => 'activity_logs.php', 'icon' => 'admin.png', 'text' => 'Activity Logs']
        ];

        $current_page = basename($_SERVER['PHP_SELF']);

        foreach ($menu_items as $item): ?>
            <li class="nav-item <?php echo ($current_page === $item['url']) ? 'active' : ''; ?>">
                <a class="nav-link" href="<?php echo $item['url']; ?>">
                    <img src="../IMG2/<?php echo $item['icon']; ?>" alt="" srcset="" style="height: 40px;">
                    <span style="color: black"><?php echo $item['text']; ?></span>
                </a>
            </li>
        <?php endforeach; ?>
        
        <hr class="sidebar-divider">
    </ul>
</div>

<script>
    $(document).ready(function() {
        $("#sidebarToggle").on('click', function(e) {
            e.preventDefault();
            $(".sidebar-container").toggleClass('toggled');
        });
    });
</script> 
