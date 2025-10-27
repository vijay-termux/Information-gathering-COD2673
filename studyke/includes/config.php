<?php
/**
 * STUDYKE - Configuration File
 * Contains all application settings and constants
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'studyke_db');

// Application Settings
define('SITE_NAME', 'STUDYKE');
define('SITE_URL', 'http://localhost/studyke');
define('SITE_EMAIL', 'admin@studyke.com');

// File Upload Settings
define('MAX_FILE_SIZE', 10485760); // 10MB in bytes
define('MAX_VIDEO_SIZE', 52428800); // 50MB in bytes
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/ogg']);

// Upload Paths
define('UPLOAD_PATH', __DIR__ . '/../assets/images/uploads/');
define('PROFILE_PATH', __DIR__ . '/../assets/images/profile/');
define('RIPPLES_PATH', __DIR__ . '/../assets/images/ripples/');

// Session Settings
define('SESSION_LIFETIME', 86400); // 24 hours
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
session_set_cookie_params(SESSION_LIFETIME);

// Security Settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 8);

// Pagination Settings
define('POSTS_PER_PAGE', 10);
define('RIPPLES_PER_PAGE', 12);
define('REVIEWS_PER_PAGE', 15);

// User Types
define('USER_TYPE_STUDENT', 'student');
define('USER_TYPE_MENTOR', 'mentor');
define('USER_TYPE_FOUNDER', 'founder');

// LinkUp Status
define('LINKUP_PENDING', 'pending');
define('LINKUP_ACCEPTED', 'accepted');
define('LINKUP_REJECTED', 'rejected');

// Content Status
define('STATUS_PENDING', 'pending');
define('STATUS_APPROVED', 'approved');
define('STATUS_REJECTED', 'rejected');

// Strike System
define('MAX_STRIKES', 3);

// Profanity Filter Words
define('PROFANITY_WORDS', [
    'badword1', 'badword2', 'badword3', // Add actual words as needed
]);

// Timezone
date_default_timezone_set('UTC');

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
