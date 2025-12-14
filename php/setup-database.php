<?php
require_once 'config.php';

echo "<h3>Setting up Database</h3>";

try {
    $conn = getDBConnection();
    
    if (!$conn) {
        die("Database connection failed");
    }
    
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        full_name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) {
        echo "<p style='color: green;'>✓ Users table created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating table: " . $conn->error . "</p>";
    }
    
    // Create default admin user
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT IGNORE INTO users (username, email, password, role, full_name) 
            VALUES ('admin', 'admin@barangay.gov.ph', '$password', 'admin', 'System Administrator')";
    
    if ($conn->query($sql)) {
        if ($conn->affected_rows > 0) {
            echo "<p style='color: green;'>✓ Default admin user created</p>";
            echo "<p><strong>Default Admin Credentials:</strong><br>";
            echo "Username: admin<br>";
            echo "Password: admin123</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Admin user already exists</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Error creating admin user: " . $conn->error . "</p>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='login.php'>Go to Login</a> | <a href='debug-login.php'>Debug Login</a>";
?>