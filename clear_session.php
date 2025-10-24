<?php
session_start();
unset($_SESSION['reset_link_sent']);
unset($_SESSION['reset_link_time']);
unset($_SESSION['override_cooldown']);
echo "success";
?> 