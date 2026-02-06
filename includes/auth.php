<?php
/**
 * Authentication and Authorization Functions
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../config/config.php';

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Require authentication
 */
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireAuth();
    if (!hasRole($role)) {
        http_response_code(403);
        die("Access denied. Insufficient permissions.");
    }
}

/**
 * Login user
 */
function login($email, $password) {
    $db = db();
    
    // Get user by email
    $user = $db->fetchOne(
        "SELECT id, email, password_hash, first_name, last_name, role, is_active 
         FROM users 
         WHERE email = ?",
        [$email]
    );
    
    // Verify user exists and is active
    if (!$user) {
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    if (!$user['is_active']) {
        return ['success' => false, 'message' => 'Account is inactive'];
    }
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        logAudit(null, 'login_failed', 'user', $user['id'], "Failed login attempt for {$email}");
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    
    // Update last login
    $db->query(
        "UPDATE users SET last_login = NOW() WHERE id = ?",
        [$user['id']]
    );
    
    // Log successful login
    logAudit($user['id'], 'login_success', 'user', $user['id'], "User logged in");
    
    return ['success' => true, 'role' => $user['role']];
}

/**
 * Logout user
 */
function logout() {
    if (isset($_SESSION['user_id'])) {
        logAudit($_SESSION['user_id'], 'logout', 'user', $_SESSION['user_id'], "User logged out");
    }
    
    // Clear session
    $_SESSION = [];
    session_destroy();
    
    // Redirect to login
    header('Location: /login.php');
    exit;
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Get current user name
 */
function getCurrentUserName() {
    return $_SESSION['user_name'] ?? 'User';
}

/**
 * Check session timeout
 */
function checkSessionTimeout() {
    if (isset($_SESSION['last_activity'])) {
        $elapsed = time() - $_SESSION['last_activity'];
        if ($elapsed > SESSION_LIFETIME) {
            logout();
        }
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Log audit trail
 */
function logAudit($userId, $action, $entityType = null, $entityId = null, $details = null) {
    $db = db();
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    
    $db->query(
        "INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) 
         VALUES (?, ?, ?, ?, ?, ?)",
        [$userId, $action, $entityType, $entityId, $details, $ipAddress]
    );
}
