<?php
require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../login.php");
    exit();
}

// Get statistics for dashboard
$conn = getDBConnection();

// Total projects
$result = $conn->query("SELECT COUNT(*) as total FROM projects");
$totalProjects = $result->fetch_assoc()['total'];

// Ongoing projects
$result = $conn->query("SELECT COUNT(*) as ongoing FROM projects WHERE status = 'ongoing'");
$ongoingProjects = $result->fetch_assoc()['ongoing'];

// Pending feedback
$result = $conn->query("SELECT COUNT(*) as pending FROM feedback WHERE status = 'pending'");
$pendingFeedback = $result->fetch_assoc()['pending'];

// Total documents
$result = $conn->query("SELECT COUNT(*) as total FROM documents");
$totalDocuments = $result->fetch_assoc()['total'];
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-4">
                    <h4 class="text-white">Admin Panel</h4>
                    <p class="text-white-50 small mb-0">Welcome, <?php echo $_SESSION['full_name']; ?></p>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="index.php">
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
                    <a class="nav-link" href="feedback.php">
                        <i class="fas fa-comments me-2"></i> Feedback Management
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
                    <div class="btn-group">
                        <a href="../index.html" class="btn btn-outline-primary">
                            <i class="fas fa-external-link-alt me-1"></i> View Public Site
                        </a>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-5">
                    <div class="col-md-3">
                        <div class="card stat-card border-left-primary p-4">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Total Projects</h5>
                                    <h3><?php echo $totalProjects; ?></h3>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-tasks text-primary fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card border-left-success p-4">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Ongoing Projects</h5>
                                    <h3><?php echo $ongoingProjects; ?></h3>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-hard-hat text-success fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card border-left-warning p-4">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Pending Feedback</h5>
                                    <h3><?php echo $pendingFeedback; ?></h3>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-comments text-warning fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card border-left-info p-4">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-muted">Total Documents</h5>
                                    <h3><?php echo $totalDocuments; ?></h3>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-file-alt text-info fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Projects</h5>
                                <a href="manage-projects.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php
                                $recentProjects = $conn->query("SELECT * FROM projects ORDER BY created_at DESC LIMIT 5");
                                if ($recentProjects->num_rows > 0):
                                    while ($project = $recentProjects->fetch_assoc()):
                                ?>
                                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($project['title']); ?></h6>
                                        <small class="text-muted">Budget: ₱<?php echo number_format($project['budget'], 2); ?></small>
                                    </div>
                                    <span class="badge bg-<?php 
                                        switch($project['status']) {
                                            case 'completed': echo 'success'; break;
                                            case 'ongoing': echo 'primary'; break;
                                            case 'planned': echo 'warning'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>"><?php echo ucfirst($project['status']); ?></span>
                                </div>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <p class="text-muted text-center">No projects found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Feedback</h5>
                                <a href="feedback.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php
                                $recentFeedback = $conn->query("SELECT f.*, u.username FROM feedback f LEFT JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC LIMIT 5");
                                if ($recentFeedback->num_rows > 0):
                                    while ($feedback = $recentFeedback->fetch_assoc()):
                                ?>
                                <div class="border-bottom py-2">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($feedback['subject']); ?></h6>
                                    <small class="text-muted">By: <?php echo $feedback['is_anonymous'] ? 'Anonymous' : ($feedback['username'] ?? 'Unknown'); ?></small>
                                    <div class="mt-1">
                                        <span class="badge bg-<?php 
                                            switch($feedback['status']) {
                                                case 'resolved': echo 'success'; break;
                                                case 'reviewed': echo 'primary'; break;
                                                default: echo 'warning';
                                            }
                                        ?>"><?php echo ucfirst($feedback['status']); ?></span>
                                    </div>
                                </div>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <p class="text-muted text-center">No feedback found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>