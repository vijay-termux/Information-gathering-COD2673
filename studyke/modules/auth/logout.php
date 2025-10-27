<?php
/**
 * STUDYKE - Logout Handler
 * Destroys user session
 */

require_once '../../includes/config.php';
require_once '../../includes/session_check.php';

// Destroy session
destroy_user_session();

// Redirect to login page
header('Location: ../../login.php');
exit();
?>
