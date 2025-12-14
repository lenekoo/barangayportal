<?php
require_once 'auth.php';

$auth = new Auth();

// Try to create default admin if doesn't exist
$auth->createDefaultAdmin();

if ($auth->isLoggedIn()) {
    if ($auth->isAdmin()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

// Handle Remember Me functionality
$rememberUsername = '';
if (isset($_COOKIE['remember_username'])) {
    $rememberUsername = $_COOKIE['remember_username'];
}

// Handle messages
$error = '';
$success = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_credentials':
            $error = 'Invalid username or password! Please try again.';
            break;
        default:
            $error = 'An error occurred. Please try again.';
    }
}

if (isset($_GET['message'])) {
    if ($_GET['message'] === 'logged_out') {
        $success = 'You have been successfully logged out!';
    }
}

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'registered') {
        $success = 'Registration successful! Please login with your credentials.';
    }
}

// Check if login form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    // Validate credentials
    if ($auth->login($username, $password)) {
        // Set remember me cookie if checked
        if ($remember) {
            setcookie('remember_username', $username, time() + (30 * 24 * 60 * 60), '/'); // 30 days
        } else {
            // Clear the cookie if not checked
            setcookie('remember_username', '', time() - 3600, '/');
        }
        
        // Redirect based on user role
        if ($auth->isAdmin()) {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: dashboard.php");
        }
        exit();
    } else {
        header("Location: login.php?error=invalid_credentials");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .login-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
        }
        .login-header {
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .login-body {
            padding: 30px;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .btn-portal {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            color: white;
        }
        .btn-portal:hover {
            background: linear-gradient(135deg, #059669, #047857);
            color: white;
        }
        .password-wrapper {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            z-index: 10;
        }
        .password-toggle:hover {
            color: #2563eb;
        }
        .form-check-input:checked {
            background-color: #2563eb;
            border-color: #2563eb;
        }
        .form-check-label {
            user-select: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h4><i class="fas fa-landmark me-2"></i>Barangay Portal</h4>
                <p class="mb-0">Sign in to your account</p>
            </div>
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label">
                            <i class="fas fa-user me-1"></i>Username or Email
                        </label>
                        <input type="text" class="form-control" id="username" name="username" 
                               placeholder="Enter your username or email" 
                               value="<?php echo htmlspecialchars($rememberUsername); ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock me-1"></i>Password
                        </label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Enter your password" required>
                            <button type="button" class="password-toggle" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember" 
                               <?php echo $rememberUsername ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    
                    <button type="submit" name="login" class="btn btn-primary w-100 mb-3 py-2">
                        <i class="fas fa-sign-in-alt me-2"></i>Sign In
                    </button>
                </form>
                
                <!-- Added Back to Portal button -->
                <a href="../index.html" class="btn btn-portal w-100 mb-3 py-2">
                    <i class="fas fa-external-link-alt me-2"></i>Back to Portal
                </a>
                
                <div class="text-center mt-3">
                    <p class="mb-2">
                        <a href="setup-database.php" class="text-decoration-none">Setup Database</a> | 
                        <a href="debug-login.php" class="text-decoration-none">Debug Login</a>
                    </p>
                    <p class="mb-2">Don't have an account? 
                        <a href="register.php" class="text-decoration-none">Sign up here</a>
                    </p>
                </div>
                
                <hr class="my-4">
                
                <div class="text-center">
                    <small class="text-muted">
                        <strong>Demo Admin Account:</strong><br>
                        <code>admin</code> / <code>admin123</code>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            
            togglePassword.addEventListener('click', function() {
                // Toggle the type attribute
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle the eye icon
                const eyeIcon = this.querySelector('i');
                if (type === 'password') {
                    eyeIcon.className = 'fas fa-eye';
                } else {
                    eyeIcon.className = 'fas fa-eye-slash';
                }
            });
            
            // Auto-focus on password field if username is filled
            const usernameInput = document.getElementById('username');
            if (usernameInput.value.trim() !== '') {
                passwordInput.focus();
            }
            
            // Handle form submission with enter key
            document.querySelector('form').addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && e.target.type !== 'textarea') {
                    e.preventDefault();
                    if (e.target.id === 'username') {
                        passwordInput.focus();
                    } else if (e.target.id === 'password') {
                        document.querySelector('button[name="login"]').click();
                    }
                }
            });
        });
    </script>
</body>
</html>