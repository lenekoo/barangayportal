<?php
require_once 'config.php';

$conn = getDBConnection();
$projects = $conn->query("SELECT * FROM projects ORDER BY created_at DESC");
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Projects - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand" href="../index.html">
                <i class="fas fa-landmark me-2"></i>Barangay Portal
            </a>
        </div>
    </nav>

    <div class="container mt-4">
        <a href="../index.html#projects" class="btn btn-outline-primary mb-4">
            <i class="fas fa-arrow-left me-2"></i>Back to Home
        </a>

        <h2 class="mb-4">All Barangay Projects</h2>

        <div class="row">
            <?php while($project = $projects->fetch_assoc()): ?>
            <div class="col-md-6 mb-4">
                <div class="card project-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge bg-<?php 
                                switch($project['status']) {
                                    case 'completed': echo 'success'; break;
                                    case 'ongoing': echo 'primary'; break;
                                    case 'planned': echo 'warning'; break;
                                    default: echo 'secondary';
                                }
                            ?>"><?php echo ucfirst($project['status']); ?></span>
                            <small class="text-muted">
                                <?php echo $project['end_date'] ? 'Due: ' . date('M Y', strtotime($project['end_date'])) : 'No deadline'; ?>
                            </small>
                        </div>
                        <h5 class="card-title"><?php echo htmlspecialchars($project['title']); ?></h5>
                        <p class="card-text text-muted"><?php echo htmlspecialchars($project['description']); ?></p>
                        <div class="mb-3">
                            <small class="text-muted">Budget: ₱<?php echo number_format($project['budget'], 2); ?></small>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $project['progress']; ?>%;"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted"><?php echo ucfirst($project['category']); ?></small>
                            <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <?php if ($projects->num_rows == 0): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox display-1 text-muted mb-3"></i>
                <h4 class="text-muted">No projects found</h4>
                <p class="text-muted">There are no projects to display at the moment.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>