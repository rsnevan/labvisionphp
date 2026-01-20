<?php
// ===== google_callback.php =====
session_start();
require_once 'config.php';
require_once 'auth.php';
require_once 'google_sheets.php';

requireAdmin(); // Only admins can connect Google Sheets

if (isset($_GET['code'])) {
    if (handleGoogleCallback($_GET['code'])) {
        logActivity($_SESSION['user_id'], 'google_connect', 'Connected to Google Sheets');
        header('Location: admin.php?success=google_connected');
    } else {
        header('Location: admin.php?error=google_connection_failed');
    }
} else {
    header('Location: admin.php?error=no_auth_code');
}
exit;
?>