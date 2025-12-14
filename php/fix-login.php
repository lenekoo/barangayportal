<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>COMPLETE LOGIN FIX SCRIPT</h2>";

// Include config
require_once 'config.php';

// Force database setup
echo "<h3>1. Setting up database...</h3>";
setupDatabase();
echo "✓ Database setup completed<br>";

// Connect to database
$conn = getDBConnection();
if (!$conn) {
    die("✗ Database connection failed");
}
echo "✓ Database connected<br>";

// 2. Reset admin user completely
echo "<h3>2. Resetting admin user...</h3>";

// First, delete existing admin if exists
$conn->query("DELETE FROM users WHERE username = 'admin'");

// Create fresh admin user
$username = 'admin';
$email = 'admin@barangay.com';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'admin';
$full_name = 'System Administrator';

$sql = "INSERT INTO users (username, email, password, role, full_name) 
        VALUES ('$username', '$email', '$hash', '$role', '$full_name')";

if ($conn->query($sql)) {
    echo "✓ Admin user created successfully<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
    echo "Password Hash: $hash<br>";
} else {
    echo "✗ Failed to create admin: " . $conn->error . "<br>";
}

// 3. Verify the password works
echo "<h3>3. Testing password verification...</h3>";

$result = $conn->query("SELECT password FROM users WHERE username = 'admin'");
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $stored_hash = $user['password'];
    
    if (password_verify('admin123', $stored_hash)) {
        echo "✓ Password verification SUCCESS!<br>";
        echo "Hash from DB: $stored_hash<br>";
    } else {
        echo "✗ Password verification FAILED!<br>";
        echo "Hash in DB: $stored_hash<br>";
        echo "Hash for 'admin123': " . password_hash('admin123', PASSWORD_DEFAULT) . "<br>";
    }
}

// 4. Test direct login simulation
echo "<h3>4. Testing direct login...</h3>";

session_start();
$_SESSION = array(); // Clear session

$test_username = 'admin';
$test_password = 'admin123';

$stmt = $conn->prepare("SELECT id, username, password, role, full_name FROM users WHERE username = ?");
$stmt->bind_param("s", $test_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    if (password_verify($test_password, $user['password'])) {
        echo "✓ Direct login test SUCCESS!<br>";
        echo "User ID: " . $user['id'] . "<br>";
        echo "Username: " . $user['username'] . "<br>";
        echo "Role: " . $user['role'] . "<br>";
        
        // Set session manually
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['logged_in'] = true;
        
        echo "✓ Session variables set<br>";
        echo "<pre>Session data: ";
        print_r($_SESSION);
        echo "</pre>";
        
        echo "<h3 style='color: green;'>✓ LOGIN FIXED!</h3>";
        echo "<a href='admin/dashboard.php' style='font-size: 18px; color: white; background: green; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>GO TO ADMIN DASHBOARD</a><br>";
    } else {
        echo "✗ Direct login test FAILED - password mismatch<br>";
    }
} else {
    echo "✗ Direct login test FAILED - user not found<br>";
}

// 5. Show all users in database
echo "<h3>5. All users in database:</h3>";
$users = $conn->query("SELECT id, username, email, role FROM users");
if ($users->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
    while ($row = $users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No users found in database<br>";
}

$conn->close();

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "1. <a href='index.php'>Go to Login Page</a><br>";
echo "2. Login with: admin / admin123<br>";
echo "3. <a href='debug-login.php'>Debug Login Page</a><br>";
?>