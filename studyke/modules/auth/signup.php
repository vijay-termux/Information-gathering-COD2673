<?php
/**
 * STUDYKE - Signup Handler
 * Processes user registration
 */

require_once '../../includes/config.php';
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method');
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    json_response(false, 'Invalid CSRF token');
}

// Get and sanitize input
$username = sanitize_input($_POST['username'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$full_name = sanitize_input($_POST['full_name'] ?? '');
$user_type = sanitize_input($_POST['user_type'] ?? '');
$education = sanitize_input($_POST['education'] ?? '');
$location = sanitize_input($_POST['location'] ?? '');

// Validation
$errors = [];

if (empty($username)) {
    $errors[] = 'Username is required';
} elseif (strlen($username) < 3 || strlen($username) > 50) {
    $errors[] = 'Username must be between 3 and 50 characters';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $errors[] = 'Username can only contain letters, numbers, and underscores';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!validate_email($email)) {
    $errors[] = 'Invalid email format';
}

if (empty($password)) {
    $errors[] = 'Password is required';
} else {
    $password_validation = validate_password($password);
    if (!$password_validation['valid']) {
        $errors[] = $password_validation['message'];
    }
}

if ($password !== $confirm_password) {
    $errors[] = 'Passwords do not match';
}

if (empty($full_name)) {
    $errors[] = 'Full name is required';
}

if (empty($user_type) || !in_array($user_type, [USER_TYPE_STUDENT, USER_TYPE_MENTOR, USER_TYPE_FOUNDER])) {
    $errors[] = 'Invalid user type';
}

// Check if username already exists
$sql = "SELECT id FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $errors[] = 'Username already exists';
}
$stmt->close();

// Check if email already exists
$sql = "SELECT id FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $errors[] = 'Email already exists';
}
$stmt->close();

// Return errors if any
if (!empty($errors)) {
    json_response(false, implode(', ', $errors));
}

// Handle profile image upload
$profile_image = 'default.png';
if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
    $upload_result = upload_file(
        $_FILES['profile_image'],
        PROFILE_PATH,
        ALLOWED_IMAGE_TYPES,
        MAX_FILE_SIZE
    );
    
    if ($upload_result['success']) {
        $profile_image = $upload_result['filename'];
    }
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert user into database
$sql = "INSERT INTO users (username, email, password, full_name, user_type, profile_image, education, location) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssss", $username, $email, $hashed_password, $full_name, $user_type, $profile_image, $education, $location);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    $stmt->close();
    
    // Set session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['full_name'] = $full_name;
    $_SESSION['email'] = $email;
    $_SESSION['user_type'] = $user_type;
    $_SESSION['profile_image'] = $profile_image;
    $_SESSION['is_admin'] = 0;
    
    json_response(true, 'Registration successful', ['redirect' => '../dashboard.php']);
} else {
    json_response(false, 'Registration failed. Please try again.');
}
?>
