<?php
/**
 * STUDYKE - Database Connection
 * Establishes MySQLi connection with error handling
 */

require_once 'config.php';

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

/**
 * Execute prepared statement with error handling
 * @param mysqli $conn Database connection
 * @param string $sql SQL query with placeholders
 * @param string $types Parameter types (e.g., "ssi" for string, string, int)
 * @param array $params Parameters to bind
 * @return mysqli_stmt|false Statement object or false on failure
 */
function execute_query($conn, $sql, $types = "", $params = []) {
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        return false;
    }
    
    return $stmt;
}

/**
 * Fetch single row from query
 * @param mysqli $conn Database connection
 * @param string $sql SQL query
 * @param string $types Parameter types
 * @param array $params Parameters
 * @return array|null Associative array or null
 */
function fetch_single($conn, $sql, $types = "", $params = []) {
    $stmt = execute_query($conn, $sql, $types, $params);
    
    if (!$stmt) {
        return null;
    }
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row;
}

/**
 * Fetch all rows from query
 * @param mysqli $conn Database connection
 * @param string $sql SQL query
 * @param string $types Parameter types
 * @param array $params Parameters
 * @return array Array of associative arrays
 */
function fetch_all($conn, $sql, $types = "", $params = []) {
    $stmt = execute_query($conn, $sql, $types, $params);
    
    if (!$stmt) {
        return [];
    }
    
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $rows;
}
?>
