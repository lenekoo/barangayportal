<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();

// Debug session
error_log("Dashboard - Session check:");
error_log("isLoggedIn: " . ($auth->isLoggedIn() ? 'true' : 'false'));
error_log("isAdmin: " . ($auth->isAdmin() ? 'true' : 'false'));

// Fix: Check if user is logged in AND is admin
if (!$auth->isLoggedIn()) {
    header("Location: ../index.php?message=login_required");
    exit();
}

// If not admin, redirect to user dashboard
if (!$auth->isAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

// Use correct function name from config.php
$conn = getDBConnection();

// Initialize variables with default values
$totalProjects = 0;
$ongoingProjects = 0;
$pendingFeedback = 0;
$totalDocuments = 0;
$totalPhotos = 0;
$totalBudget = 0;
$totalSpent = 0;
$remainingBudget = 0;
$setupRequired = false;

// Get statistics with error handling
if ($conn) {
    try {
        // Check if tables exist
        $tables = ['projects', 'feedback', 'documents', 'location_photos', 'budget_categories'];
        foreach ($tables as $table) {
            $check = $conn->query("SHOW TABLES LIKE '$table'");
            if (!$check || $check->num_rows == 0) {
                $setupRequired = true;
                break;
            }
        }
        
        if (!$setupRequired) {
            // Total Projects
            $result = $conn->query("SELECT COUNT(*) as total FROM projects");
            if ($result) {
                $row = $result->fetch_assoc();
                $totalProjects = $row['total'] ?? 0;
            }
            
            // Ongoing Projects
            $result = $conn->query("SELECT COUNT(*) as ongoing FROM projects WHERE status = 'ongoing'");
            if ($result) {
                $row = $result->fetch_assoc();
                $ongoingProjects = $row['ongoing'] ?? 0;
            }
            
            // Pending Feedback
            $result = $conn->query("SELECT COUNT(*) as pending FROM feedback WHERE status = 'pending'");
            if ($result) {
                $row = $result->fetch_assoc();
                $pendingFeedback = $row['pending'] ?? 0;
            }
            
            // Total Documents
            $result = $conn->query("SELECT COUNT(*) as total FROM documents");
            if ($result) {
                $row = $result->fetch_assoc();
                $totalDocuments = $row['total'] ?? 0;
            }
            
            // Location Photos
            $result = $conn->query("SELECT COUNT(*) as total FROM location_photos");
            if ($result) {
                $row = $result->fetch_assoc();
                $totalPhotos = $row['total'] ?? 0;
            }
            
            // Budget statistics
            $result = $conn->query("SELECT SUM(allocated_amount) as total_budget, SUM(spent_amount) as total_spent FROM budget_categories WHERE fiscal_year = YEAR(CURDATE())");
            if ($result) {
                $budgetData = $result->fetch_assoc();
                $totalBudget = $budgetData['total_budget'] ?? 0;
                $totalSpent = $budgetData['total_spent'] ?? 0;
                $remainingBudget = $totalBudget - $totalSpent;
            }
        }
        
    } catch (Exception $e) {
        $setupRequired = true;
        error_log("Database error: " . $e->getMessage());
    }
} else {
    $setupRequired = true;
    error_log("Database connection failed");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            color: white;
            min-height: 100vh;
        }
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .border-left-primary { border-left-color: #2563eb !important; }
        .border-left-success { border-left-color: #198754 !important; }
        .border-left-warning { border-left-color: #ffc107 !important; }
        .border-left-info { border-left-color: #0dcaf0 !important; }
        .border-left-danger { border-left-color: #dc3545 !important; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-4">
                    <h4 class="text-white">Admin Panel</h4>
                    <p class="text-white-50 mb-0 small">Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></p>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="manage-budget.php">
                        <i class="fas fa-chart-pie me-2"></i> Budget Management
                    </a>
                    <a class="nav-link" href="manage-projects.php">
                        <i class="fas fa-tasks me-2"></i> Project Management
                    </a>
                    <a class="nav-link" href="manage-documents.php">
                        <i class="fas fa-file-alt me-2"></i> Document Management
                    </a>
                    <a class="nav-link" href="manage-photos.php">
                        <i class="fas fa-camera me-2"></i> Photo Management
                    </a>
                    <a class="nav-link" href="feedback.php">
                        <i class="fas fa-comments me-2"></i> Feedback
                    </a>
                    <a class="nav-link" href="../index.php">
                        <i class="fas fa-external-link-alt me-2"></i> Back to Portal
                    </a>
                    <a class="nav-link" href="../auth.php?logout=true">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Admin Dashboard</h2>
                    <div class="d-flex align-items-center gap-3">
                        <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin'); ?>!</span>
                        <a href="../index.php" class="btn btn-success">
                            <i class="fas fa-external-link-alt me-2"></i> Back to Portal
                        </a>
                    </div>
                </div>

                <?php if ($setupRequired): ?>
                <div class="alert alert-warning">
                    <h4><i class="fas fa-exclamation-triangle me-2"></i>Database Setup Required</h4>
                    <p>It looks like the database tables haven't been set up yet. Please run the setup script to create the necessary tables and sample data.</p>
                    <a href="../index.php?setup=1" class="btn btn-primary">Run Setup</a>
                </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-5">
                    <div class="col-md-3">
                        <div class="card stat-card border-left-primary p-4 h-100">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Total Budget</h5>
                                    <h3>₱<?php echo number_format($totalBudget, 2); ?></h3>
                                    <small class="text-muted">Remaining: ₱<?php echo number_format($remainingBudget, 2); ?></small>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-wallet text-primary fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card border-left-success p-4 h-100">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Total Projects</h5>
                                    <h3><?php echo $totalProjects; ?></h3>
                                    <small class="text-muted">Ongoing: <?php echo $ongoingProjects; ?></small>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-tasks text-success fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card border-left-warning p-4 h-100">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Pending Feedback</h5>
                                    <h3><?php echo $pendingFeedback; ?></h3>
                                    <small class="text-muted">Needs attention</small>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-comments text-warning fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card border-left-info p-4 h-100">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Location Photos</h5>
                                    <h3><?php echo $totalPhotos; ?></h3>
                                    <small class="text-muted">Documents: <?php echo $totalDocuments; ?></small>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-camera text-info fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="row">
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Projects</h5>
                                <a href="manage-projects.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (!$setupRequired && $conn): 
                                    $recentProjects = $conn->query("SELECT * FROM projects ORDER BY created_at DESC LIMIT 5");
                                    if ($recentProjects && $recentProjects->num_rows > 0):
                                        while ($project = $recentProjects->fetch_assoc()):
                                ?>
                                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                    <div class="flex-grow-1 me-3">
                                        <h6 class="mb-1 text-truncate"><?php echo htmlspecialchars($project['title']); ?></h6>
                                        <small class="text-muted"><?php echo date('M d, Y', strtotime($project['created_at'])); ?></small>
                                    </div>
                                    <span class="badge bg-<?php 
                                        switch($project['status']) {
                                            case 'completed': echo 'success'; break;
                                            case 'ongoing': echo 'primary'; break;
                                            case 'pending': echo 'warning'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>"><?php echo ucfirst($project['status'] ?? 'unknown'); ?></span>
                                </div>
                                <?php 
                                        endwhile;
                                    else:
                                ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-tasks fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">No projects found</p>
                                    <a href="manage-projects.php" class="btn btn-sm btn-primary">Add First Project</a>
                                </div>
                                <?php 
                                    endif;
                                else:
                                ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-database fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">Database not set up</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Feedback</h5>
                                <a href="feedback.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (!$setupRequired && $conn): 
                                    $recentFeedback = $conn->query("SELECT f.*, u.username FROM feedback f LEFT JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC LIMIT 5");
                                    if ($recentFeedback && $recentFeedback->num_rows > 0):
                                        while ($feedback = $recentFeedback->fetch_assoc()):
                                ?>
                                <div class="border-bottom py-2">
                                    <h6 class="mb-1 text-truncate"><?php echo htmlspecialchars($feedback['subject']); ?></h6>
                                    <small class="text-muted">
                                        By: <?php echo $feedback['is_anonymous'] ? 'Anonymous' : ($feedback['username'] ?? 'Unknown'); ?> | 
                                        <?php echo date('M d', strtotime($feedback['created_at'])); ?>
                                    </small>
                                    <div class="mt-1">
                                        <span class="badge bg-<?php 
                                            switch($feedback['status']) {
                                                case 'resolved': echo 'success'; break;
                                                case 'reviewed': echo 'primary'; break;
                                                case 'pending': echo 'warning'; break;
                                                default: echo 'secondary';
                                            }
                                        ?>"><?php echo ucfirst($feedback['status'] ?? 'pending'); ?></span>
                                    </div>
                                </div>
                                <?php 
                                        endwhile;
                                    else:
                                ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-comments fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">No feedback yet</p>
                                </div>
                                <?php 
                                    endif;
                                else:
                                ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-database fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">Database not set up</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <a href="manage-projects.php?action=add" class="btn btn-outline-primary w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                    <i class="fas fa-plus-circle fa-2x mb-2"></i>
                                    <span>Add Project</span>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="feedback.php" class="btn btn-outline-warning w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                    <i class="fas fa-comment-dots fa-2x mb-2"></i>
                                    <span>Review Feedback</span>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="manage-budget.php" class="btn btn-outline-success w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                    <i class="fas fa-chart-line fa-2x mb-2"></i>
                                    <span>Manage Budget</span>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="manage-documents.php" class="btn btn-outline-info w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                    <i class="fas fa-file-upload fa-2x mb-2"></i>
                                    <span>Upload Document</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
            
            // Add tooltips
            const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            tooltips.forEach(function(tooltip) {
                new bootstrap.Tooltip(tooltip);
            });
        });
    </script>
</body>
</html>
<?php
if (isset($conn) && $conn) {
    $conn->close();
}
?>