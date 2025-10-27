<?php
/**
 * STUDYKE - Login Handler
 * Processes user authentication
 */

require_once '../../includes/config.php';
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';
require_once '../../includes/session_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method');
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    json_response(false, 'Invalid CSRF token');
}

// Get and sanitize input
$username_or_email = sanitize_input($_POST['username_or_email'] ?? '');
$password = $_POST['password'] ?? '';
$remember_me = isset($_POST['remember_me']);

// Validation
if (empty($username_or_email)) {
    json_response(false, 'Username or email is required');
}

if (empty($password)) {
    json_response(false, 'Password is required');
}

// Check if input is email or username
$is_email = validate_email($username_or_email);

if ($is_email) {
    $sql = "SELECT * FROM users WHERE email = ?";
} else {
    $sql = "SELECT * FROM users WHERE username = ?";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username_or_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    json_response(false, 'Invalid credentials');
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify password
if (!password_verify($password, $user['password'])) {
    json_response(false, 'Invalid credentials');
}

// Check if user is banned
if ($user['is_banned'] == 1) {
    json_response(false, 'Your account has been suspended. Please contact support.');
}

// Set session
set_user_session($user);

// Handle remember me
if ($remember_me) {
    setcookie('remember_user', $user['id'], time() + (86400 * 30), '/'); // 30 days
}

// Check for redirect
$redirect = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : '../dashboard.php';
unset($_SESSION['redirect_after_login']);

json_response(true, 'Login successful', ['redirect' => $redirect]);
?>
