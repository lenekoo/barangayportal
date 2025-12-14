<?php
session_start();
require_once 'config.php';
require_once 'auth.php';

echo "<h3>Login Debug Information</h3>";

// Check database connection
$conn = getDBConnection();
if ($conn) {
    echo "✓ Database connection successful<br>";
    
    // Check users table
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows > 0) {
        echo "✓ 'users' table exists<br>";
        
        // Check users in table
        $users = $conn->query("SELECT id, username, email, role FROM users");
        echo "✓ Found " . $users->num_rows . " users:<br>";
        echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
        while ($user = $users->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . $user['username'] . "</td>";
            echo "<td>" . $user['email'] . "</td>";
            echo "<td>" . $user['role'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check for admin user specifically
        $admin = $conn->query("SELECT * FROM users WHERE username = 'admin' OR role = 'admin'");
        if ($admin->num_rows > 0) {
            echo "✓ Admin user found<br>";
            $admin_data = $admin->fetch_assoc();
            echo "Admin password hash: " . $admin_data['password'] . "<br>";
        } else {
            echo "✗ No admin user found<br>";
        }
    } else {
        echo "✗ 'users' table does not exist<br>";
    }
    
    $conn->close();
} else {
    echo "✗ Database connection failed<br>";
}

echo "<hr>";

// Test the Auth class
$auth = new Auth();
echo "<h4>Testing Auth Class:</h4>";

// Test createDefaultAdmin
echo "Testing createDefaultAdmin... ";
$result = $auth->createDefaultAdmin();
echo $result ? "Executed<br>" : "Failed or already exists<br>";

// Test direct login
echo "<h4>Test Login:</h4>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    echo "Trying to login with: username='$username', password='$password'<br>";
    
    if ($auth->login($username, $password)) {
        echo "✓ Login successful!<br>";
        echo "User role: " . $_SESSION['user_role'] . "<br>";
        echo "Redirecting...<br>";
        echo "<script>setTimeout(() => window.location.href = 'index.php', 2000);</script>";
    } else {
        echo "✗ Login failed<br>";
    }
}

// Show form for testing
echo "<h4>Test Login Form:</h4>";
echo "<form method='POST'>";
echo "Username: <input type='text' name='username' value='admin'><br>";
echo "Password: <input type='password' name='password' value='admin123'><br>";
echo "<input type='submit' value='Test Login'>";
echo "</form>";

echo "<hr><a href='index.php'>Back to Login Page</a>";
?>