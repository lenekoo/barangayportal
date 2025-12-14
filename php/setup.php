<?php
// setup.php - Run this ONCE
require_once 'config.php';

echo "<h1>Barangay Portal Setup</h1>";

// Initialize database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($conn->connect_error) {
    die("MySQL server connection failed: " . $conn->connect_error);
}

// Create database
$conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
echo "✅ Database checked/created<br>";

$conn->close();

// Initialize tables
initializeDatabaseTables();
echo "✅ Tables created<br>";

// Verify setup
$conn = getDBConnection();

// Check users table
$result = $conn->query("SELECT * FROM users");
echo "✅ Users table: " . $result->num_rows . " rows<br>";

// Check documents table
$result = $conn->query("SELECT * FROM documents");
echo "✅ Documents table: " . $result->num_rows . " rows<br>";

echo "<hr>";
echo "<h3>✅ Setup Complete!</h3>";
echo "<p>Admin Login:</p>";
echo "<ul>";
echo "<li>Username: <strong>admin</strong></li>";
echo "<li>Password: <strong>admin123</strong></li>";
echo "</ul>";
echo "<p><a href='index.html'>Go to Website</a> | <a href='admin/login.php'>Admin Login</a></p>";

$conn->close();
?>