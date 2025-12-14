<?php
require_once 'config.php';

echo "<h2>Testing Database Connection</h2>";

// Test 1: Check if config constants exist
echo "<h3>Test 1: Configuration Constants</h3>";
echo "DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NOT DEFINED') . "<br>";
echo "DB_USER: " . (defined('DB_USER') ? DB_USER : 'NOT DEFINED') . "<br>";
echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NOT DEFINED') . "<br>";

// Test 2: Direct connection test
echo "<h3>Test 2: Direct Connection Test</h3>";
$conn = mysqli_connect(
    defined('DB_HOST') ? DB_HOST : 'localhost',
    defined('DB_USER') ? DB_USER : 'root',
    defined('DB_PASS') ? DB_PASS : '',
    defined('DB_NAME') ? DB_NAME : 'test'
);

if ($conn) {
    echo "✓ Connection successful<br>";
    echo "Server version: " . mysqli_get_server_info($conn) . "<br>";
    
    // Test 3: Check if tables exist
    echo "<h3>Test 3: Table Check</h3>";
    $result = mysqli_query($conn, "SHOW TABLES LIKE 'feedback'");
    echo "Feedback table exists: " . ($result && mysqli_num_rows($result) > 0 ? 'YES' : 'NO') . "<br>";
    
    if ($result && mysqli_num_rows($result) > 0) {
        $columns = mysqli_query($conn, "DESCRIBE feedback");
        echo "Columns in feedback table:<br>";
        while ($col = mysqli_fetch_assoc($columns)) {
            echo "- " . $col['Field'] . " (" . $col['Type'] . ")<br>";
        }
    }
    
    mysqli_close($conn);
} else {
    echo "✗ Connection failed: " . mysqli_connect_error() . "<br>";
}
?>