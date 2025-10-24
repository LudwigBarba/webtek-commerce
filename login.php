<?php
// Deprecated: Login is handled within page controllers (e.g., homepage.php, logouts/*-logout.php)
// This file is intentionally left minimal to avoid confusion and does not perform any operations.
http_response_code(410); // Gone
header('Content-Type: text/plain');
echo "This endpoint is deprecated. Please use the login endpoints embedded in pages (homepage.php, NEWS/MERCH/TEAMS/TOURNAMENTS logout pages).";
exit();
?>