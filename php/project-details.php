<?php
require_once 'config.php';

// Sample projects data in case database is empty
$sample_projects = [
    1 => [
        'title' => 'Barangay Health Center Renovation',
        'description' => 'Upgrading facilities and equipment at the local health center to improve healthcare services for all residents.',
        'category' => 'infrastructure',
        'budget' => 850000.00,
        'start_date' => '2025-01-15',
        'end_date' => '2025-12-15',
        'status' => 'ongoing',
        'progress' => 65
    ],
    2 => [
        'title' => 'Computer Literacy Program',
        'description' => 'Providing basic computer skills training to out-of-school youth and senior citizens to bridge the digital divide.',
        'category' => 'education', 
        'budget' => 320000.00,
        'start_date' => '2025-03-01',
        'end_date' => '2025-08-01',
        'status' => 'completed',
        'progress' => 100
    ],
    3 => [
        'title' => 'Nutrition Supplement Program',
        'description' => 'Providing nutritional supplements to malnourished children in the barangay to improve health outcomes.',
        'category' => 'health',
        'budget' => 280000.00,
        'start_date' => '2025-06-01', 
        'end_date' => '2025-11-30',
        'status' => 'ongoing',
        'progress' => 40
    ]
];

// Get project ID from URL
$project_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Try to get project from database first
if ($project_id > 0) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();
    $conn->close();
}

// If not found in database, use sample data
if (!$project && isset($sample_projects[$project_id])) {
    $project = $sample_projects[$project_id];
}

if (!$project) {
    die("Project not found. Available IDs: 1, 2, 3");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['title']); ?> - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .project-header {
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand" href="../index.html">
                <i class="fas fa-landmark me-2"></i>Barangay Portal
            </a>
        </div>
    </nav>

    <div class="project-header">
        <div class="container">
            <a href="../index.html#projects" class="btn btn-light mb-3">
                <i class="fas fa-arrow-left me-2"></i>Back to Projects
            </a>
            <h1><?php echo htmlspecialchars($project['title']); ?></h1>
            <div class="d-flex align-items-center gap-3 mt-2">
                <span class="badge bg-<?php 
                    switch($project['status']) {
                        case 'completed': echo 'success'; break;
                        case 'ongoing': echo 'primary'; break;
                        case 'planned': echo 'warning'; break;
                        default: echo 'secondary';
                    }
                ?> fs-6"><?php echo ucfirst($project['status']); ?></span>
                <span class="text-white-50">
                    <i class="fas fa-tag me-1"></i><?php echo ucfirst($project['category']); ?>
                </span>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h4>Project Description</h4>
                    </div>
                    <div class="card-body">
                        <p class="lead"><?php echo htmlspecialchars($project['description']); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4>Project Details</h4>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tr>
                                <td><strong>Budget:</strong></td>
                                <td>₱<?php echo number_format($project['budget'], 2); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Start Date:</strong></td>
                                <td><?php echo date('M d, Y', strtotime($project['start_date'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>End Date:</strong></td>
                                <td><?php echo date('M d, Y', strtotime($project['end_date'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Progress:</strong></td>
                                <td>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar" style="width: <?php echo $project['progress']; ?>%"></div>
                                    </div>
                                    <small><?php echo $project['progress']; ?>% complete</small>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>