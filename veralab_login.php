<?php
// ===== veralab_login.php =====
session_start();
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['veralab_username'] ?? '';
    $password = $_POST['veralab_password'] ?? '';
    
    if (login($username, $password)) {
        $_SESSION['veralab_username'] = $username;
        $_SESSION['veralab_password'] = $password;
        logActivity($_SESSION['user_id'], 'veralab_connect', 'Connected to VeraLab');
        header('Location: index.php');
    } else {
        header('Location: index.php?error=veralab_login_failed');
    }
    exit;
}
?>