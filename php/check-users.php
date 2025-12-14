

<?php
require_once 'config.php';

$conn = getDBConnection();
$result = $conn->query("SELECT * FROM users");

echo "<h3>Users in Database:</h3>";
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']} - Username: {$row['username']} - Role: {$row['role']}<br>";
    }
} else {
    echo "❌ NO USERS FOUND - Creating admin user...<br>";
    
    // Create admin user
    $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (username, email, password, full_name, role) 
            VALUES ('admin', 'admin@barangay.gov.ph', '$hashed_password', 'Administrator', 'admin')";
    
    if ($conn->query($sql)) {
        echo "✅ Admin user created!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
    } else {
        echo "❌ Error creating admin: " . $conn->error;
    }
}

$conn->close();
?>