<?php
require_once 'config.php';
require_once 'auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Redirect residents to public site
if (!$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$conn = getDBConnection();

// Get statistics
$totalProjects = $conn->query("SELECT COUNT(*) as total FROM projects")->fetch_assoc()['total'];
$ongoingProjects = $conn->query("SELECT COUNT(*) as ongoing FROM projects WHERE status = 'ongoing'")->fetch_assoc()['ongoing'];
$pendingFeedback = $conn->query("SELECT COUNT(*) as pending FROM feedback WHERE status = 'pending'")->fetch_assoc()['pending'];
$totalDocuments = $conn->query("SELECT COUNT(*) as total FROM documents")->fetch_assoc()['total'];
?>

<!-- Add your admin dashboard HTML here -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 bg-primary text-white min-vh-100">
                <div class="p-4">
                    <h4>Admin Panel</h4>
                    <p>Welcome, <?php echo $_SESSION['full_name']; ?></p>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link text-white" href="dashboard.php">Dashboard</a>
                    <a class="nav-link text-white" href="admin/manage-projects.php">Manage Projects</a>
                    <a class="nav-link text-white" href="auth.php?logout=true">Logout</a>
                </nav>
            </div>
            <div class="col-md-9 p-4">
                <h2>Admin Dashboard</h2>
                
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5>Total Projects</h5>
                                <h3><?php echo $totalProjects; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5>Ongoing Projects</h5>
                                <h3><?php echo $ongoingProjects; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h5>Pending Feedback</h5>
                                <h3><?php echo $pendingFeedback; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h5>Total Documents</h5>
                                <h3><?php echo $totalDocuments; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <a href="../index.html" class="btn btn-outline-primary">View Public Site</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>