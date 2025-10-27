<?php
/**
 * STUDYKE - Session Management
 * Handles user session validation and security
 */

require_once 'config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Require user to be logged in, redirect to login if not
 * @param string $redirect_to URL to redirect after login
 */
function require_login($redirect_to = '') {
    if (!is_logged_in()) {
        if (!empty($redirect_to)) {
            $_SESSION['redirect_after_login'] = $redirect_to;
        }
        header('Location: login.php');
        exit();
    }
}

/**
 * Require user to be admin
 */
function require_admin() {
    require_login();
    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
        header('Location: dashboard.php');
        exit();
    }
}

/**
 * Get current user ID
 * @return int|null User ID or null if not logged in
 */
function get_current_user_id() {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get current user data
 * @return array|null User data array or null
 */
function get_current_user() {
    if (!is_logged_in()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'user_type' => $_SESSION['user_type'] ?? '',
        'profile_image' => $_SESSION['profile_image'] ?? 'default.png',
        'is_admin' => $_SESSION['is_admin'] ?? 0
    ];
}

/**
 * Set user session data after login
 * @param array $user User data from database
 */
function set_user_session($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['profile_image'] = $user['profile_image'];
    $_SESSION['is_admin'] = $user['is_admin'] ?? 0;
    
    // Regenerate session ID for security
    session_regenerate_id(true);
}

/**
 * Destroy user session (logout)
 */
function destroy_user_session() {
    $_SESSION = [];
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generate_csrf_token() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool True if valid, false otherwise
 */
function verify_csrf_token($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Check if user is banned
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return bool True if banned, false otherwise
 */
function is_user_banned($conn, $user_id) {
    $sql = "SELECT is_banned FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user && $user['is_banned'] == 1;
}
?>
