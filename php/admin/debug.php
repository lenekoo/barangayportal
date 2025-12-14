<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug Information</h2>";

// Check if files exist
echo "<h3>1. Checking Required Files:</h3>";
$files_to_check = ['../config.php', '../auth.php'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✓ $file exists<br>";
    } else {
        echo "✗ $file NOT FOUND<br>";
    }
}

// Check session
echo "<h3>2. Session Information:</h3>";
session_start();
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . "<br>";
echo "Session Variables: <pre>";
print_r($_SESSION);
echo "</pre>";

// Check database connection
echo "<h3>3. Database Connection:</h3>";
try {
    require_once '../config.php';
    $conn = getDBConnection();
    echo "✓ Database connected successfully<br>";
    
    // Check if tables exist
    $tables = ['users', 'feedback'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            echo "✓ Table '$table' exists<br>";
        } else {
            echo "✗ Table '$table' does NOT exist<br>";
        }
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

// Check current URL
echo "<h3>4. Server Information:</h3>";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "Current File: " . __FILE__ . "<br>";

// Check if user can access admin panel
echo "<h3>5. Auth Check:</h3>";
if (file_exists('../auth.php')) {
    require_once '../auth.php';
    $auth = new Auth();
    echo "Auth class loaded<br>";
    echo "Is Logged In: " . ($auth->isLoggedIn() ? 'Yes' : 'No') . "<br>";
    echo "Is Admin: " . ($auth->isAdmin() ? 'Yes' : 'No') . "<br>";
} else {
    echo "Auth.php not found<br>";
}
?>      