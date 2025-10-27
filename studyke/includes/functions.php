<?php
/**
 * STUDYKE - Utility Functions
 * Common functions used throughout the application
 */

require_once 'config.php';

/**
 * Sanitize input data
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password strength
 * @param string $password Password to validate
 * @return array ['valid' => bool, 'message' => string]
 */
function validate_password($password) {
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return ['valid' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one uppercase letter'];
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one lowercase letter'];
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one number'];
    }
    
    return ['valid' => true, 'message' => 'Password is valid'];
}

/**
 * Upload file with validation
 * @param array $file $_FILES array element
 * @param string $upload_dir Upload directory path
 * @param array $allowed_types Allowed MIME types
 * @param int $max_size Maximum file size in bytes
 * @return array ['success' => bool, 'filename' => string, 'message' => string]
 */
function upload_file($file, $upload_dir, $allowed_types, $max_size) {
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'filename' => '', 'message' => 'No file uploaded'];
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => '', 'message' => 'Upload error occurred'];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['success' => false, 'filename' => '', 'message' => 'File size exceeds limit'];
    }
    
    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'filename' => '', 'message' => 'Invalid file type'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'filename' => '', 'message' => 'Failed to move uploaded file'];
    }
    
    return ['success' => true, 'filename' => $filename, 'message' => 'File uploaded successfully'];
}

/**
 * Check for profanity in text
 * @param string $text Text to check
 * @return bool True if profanity found, false otherwise
 */
function contains_profanity($text) {
    $text_lower = strtolower($text);
    
    foreach (PROFANITY_WORDS as $word) {
        if (stripos($text_lower, $word) !== false) {
            return true;
        }
    }
    
    return false;
}

/**
 * Format time ago
 * @param string $datetime Datetime string
 * @return string Formatted time ago string
 */
function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $difference = time() - $timestamp;
    
    if ($difference < 60) {
        return 'Just now';
    } elseif ($difference < 3600) {
        $minutes = floor($difference / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 86400) {
        $hours = floor($difference / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 604800) {
        $days = floor($difference / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 2592000) {
        $weeks = floor($difference / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 31536000) {
        $months = floor($difference / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($difference / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}

/**
 * Generate random OTP
 * @param int $length OTP length
 * @return string OTP code
 */
function generate_otp($length = 6) {
    return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

/**
 * Send email (basic implementation)
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email message
 * @return bool True if sent, false otherwise
 */
function send_email($to, $subject, $message) {
    $headers = "From: " . SITE_EMAIL . "\r\n";
    $headers .= "Reply-To: " . SITE_EMAIL . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Truncate text to specified length
 * @param string $text Text to truncate
 * @param int $length Maximum length
 * @param string $suffix Suffix to add
 * @return string Truncated text
 */
function truncate_text($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Get user's LinkUp count
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return int LinkUp count
 */
function get_linkup_count($conn, $user_id) {
    $sql = "SELECT COUNT(*) as count FROM linkups 
            WHERE (sender_id = ? OR receiver_id = ?) AND status = ?";
    $stmt = $conn->prepare($sql);
    $status = LINKUP_ACCEPTED;
    $stmt->bind_param("iis", $user_id, $user_id, $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['count'] ?? 0;
}

/**
 * Check if two users are linked up
 * @param mysqli $conn Database connection
 * @param int $user1_id First user ID
 * @param int $user2_id Second user ID
 * @return bool True if linked, false otherwise
 */
function are_users_linked($conn, $user1_id, $user2_id) {
    $sql = "SELECT id FROM linkups 
            WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
            AND status = ?";
    $stmt = $conn->prepare($sql);
    $status = LINKUP_ACCEPTED;
    $stmt->bind_param("iiiis", $user1_id, $user2_id, $user2_id, $user1_id, $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    
    return $exists;
}

/**
 * Get notification count for user
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return int Notification count
 */
function get_notification_count($conn, $user_id) {
    $sql = "SELECT COUNT(*) as count FROM notifications 
            WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['count'] ?? 0;
}

/**
 * Create notification
 * @param mysqli $conn Database connection
 * @param int $user_id User to notify
 * @param string $type Notification type
 * @param string $message Notification message
 * @param int $related_id Related item ID
 * @return bool True if created, false otherwise
 */
function create_notification($conn, $user_id, $type, $message, $related_id = null) {
    $sql = "INSERT INTO notifications (user_id, type, message, related_id) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issi", $user_id, $type, $message, $related_id);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * JSON response helper
 * @param bool $success Success status
 * @param string $message Response message
 * @param array $data Additional data
 */
function json_response($success, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}
?>
