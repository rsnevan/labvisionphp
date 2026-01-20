<?php
require_once 'config.php';

/**
 * Authenticate user credentials
 */
function authenticateUser($username, $password) {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Update last login
            $stmt = $db->prepare("UPDATE users SET last_login = ? WHERE id = ?");
            $stmt->execute([date('Y-m-d H:i:s'), $user['id']]);
            
            // Log activity
            logActivity($user['id'], 'login', 'User logged in');
            
            return $user;
        }
        
        return false;
    } catch (PDOException $e) {
        logError("Authentication error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Require login to access page
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Require admin access
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

/**
 * Log user activity
 */
function logActivity($userId, $action, $details = '') {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->prepare("INSERT INTO activity_log (user_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $action, $details]);
    } catch (PDOException $e) {
        logError("Activity log error: " . $e->getMessage());
    }
}

/**
 * Get all users (admin only)
 */
function getAllUsers() {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->query("SELECT id, username, full_name, email, role, created_at, last_login FROM users ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logError("Get users error: " . $e->getMessage());
        return [];
    }
}

/**
 * Create new user
 */
function createUser($username, $password, $fullName, $email, $role = 'user') {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$username, $hashedPassword, $fullName, $email, $role]);
        
        logActivity($_SESSION['user_id'] ?? 0, 'create_user', "Created user: $username");
        return true;
    } catch (PDOException $e) {
        logError("Create user error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete user
 */
function deleteUser($userId) {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        logActivity($_SESSION['user_id'] ?? 0, 'delete_user', "Deleted user ID: $userId");
        return true;
    } catch (PDOException $e) {
        logError("Delete user error: " . $e->getMessage());
        return false;
    }
}
?>