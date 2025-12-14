<?php
require_once 'config.php';

// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    public function login($username, $password) {
        // Debug output
        error_log("Login attempt for username: " . $username);
        
        if (!$this->conn) {
            error_log("Database connection failed");
            return false;
        }
        
        // First, let's see what's in the database
        $check_query = "SELECT * FROM users WHERE username = ? OR email = ?";
        $stmt = $this->conn->prepare($check_query);
        
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }
        
        $stmt->bind_param("ss", $username, $username);
        
        if (!$stmt->execute()) {
            error_log("Execute failed: " . $stmt->error);
            return false;
        }
        
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            error_log("User found: " . print_r($user, true));
            error_log("Input password: " . $password);
            error_log("Stored hash: " . $user['password']);
            
            // Check if password needs rehashing or use simple comparison for testing
            if (password_verify($password, $user['password'])) {
                error_log("Password verification SUCCESS");
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                return true;
            } else {
                error_log("Password verification FAILED");
                // Try direct comparison for debugging
                if ($password === $user['password']) {
                    error_log("Direct password match worked - password needs hashing");
                    // Rehash the password
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $update_stmt = $this->conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $newHash, $user['id']);
                    $update_stmt->execute();
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['full_name'] = $user['full_name'];
                    
                    return true;
                }
            }
        } else {
            error_log("No user found with username/email: " . $username);
            error_log("Number of rows found: " . $result->num_rows);
        }
        
        return false;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
    
    public function logout() {
        $_SESSION = array();
        session_destroy();
        header("Location: login.php?message=logged_out");
        exit();
    }
    
    // Helper function to create default admin user
    public function createDefaultAdmin() {
        if (!$this->conn) return false;
        
        // Check if admin already exists
        $check = $this->conn->query("SELECT id FROM users WHERE username = 'admin'");
        if ($check->num_rows > 0) {
            return true;
        }
        
        // Create default admin
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("INSERT INTO users (username, email, password, role, full_name) VALUES (?, ?, ?, ?, ?)");
        $username = 'admin';
        $email = 'admin@barangay.gov.ph';
        $role = 'admin';
        $full_name = 'System Administrator';
        
        $stmt->bind_param("sssss", $username, $email, $password, $role, $full_name);
        
        return $stmt->execute();
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $auth = new Auth();
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    error_log("=== LOGIN ATTEMPT ===");
    error_log("Username: " . $username);
    error_log("Password: " . $password);
    
    if ($auth->login($username, $password)) {
        error_log("Login SUCCESS - Redirecting");
        if ($auth->isAdmin()) {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: dashboard.php");
        }
        exit();
    } else {
        error_log("Login FAILED - Redirecting to login with error");
        header("Location: login.php?error=invalid_credentials");
        exit();
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    $auth = new Auth();
    $auth->logout();
}
?>