<?php
require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$conn = getDBConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_project'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $budget = floatval($_POST['budget']);
        $status = $_POST['status'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $progress = intval($_POST['progress']);
        
        if (!empty($title) && $budget > 0) {
            $stmt = $conn->prepare("INSERT INTO projects (title, description, category, budget, status, start_date, end_date, progress) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("sssdsssi", $title, $description, $category, $budget, $status, $start_date, $end_date, $progress);
                if ($stmt->execute()) {
                    $success = "Project added successfully!";
                } else {
                    $error = "Error adding project: " . $stmt->error;
                }
                $stmt->close();
            }
        } else {
            $error = "Please fill all required fields correctly!";
        }
    }
    
    if (isset($_POST['update_project'])) {
        $project_id = intval($_POST['project_id']);
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $budget = floatval($_POST['budget']);
        $status = $_POST['status'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $progress = intval($_POST['progress']);
        
        $stmt = $conn->prepare("UPDATE projects SET title=?, description=?, category=?, budget=?, status=?, start_date=?, end_date=?, progress=? WHERE id=?");
        if ($stmt) {
            $stmt->bind_param("sssdsssii", $title, $description, $category, $budget, $status, $start_date, $end_date, $progress, $project_id);
            if ($stmt->execute()) {
                $success = "Project updated successfully!";
            } else {
                $error = "Error updating project: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    
    if (isset($_POST['delete_project'])) {
        $project_id = intval($_POST['project_id']);
        $stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $project_id);
            if ($stmt->execute()) {
                $success = "Project deleted successfully!";
            } else {
                $error = "Error deleting project: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Get projects
$projects = $conn->query("SELECT * FROM projects ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management - Admin Panel</title>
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
        .project-card {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .project-card:hover {
            transform: translateY(-5px);
        }
        .status-planned { border-left-color: #6c757d; }
        .status-ongoing { border-left-color: #0d6efd; }
        .status-completed { border-left-color: #198754; }
        .status-cancelled { border-left-color: #dc3545; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-4">
                    <h4 class="text-white">Admin Panel</h4>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="manage-budget.php">
                        <i class="fas fa-chart-pie me-2"></i> Budget Management
                    </a>
                    <a class="nav-link active" href="manage-projects.php">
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
                    <a class="nav-link" href="../auth.php?logout=true">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <!-- Success/Error Messages -->
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Project Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                        <i class="fas fa-plus me-2"></i>Add Project
                    </button>
                </div>

                <!-- Projects Grid -->
                <div class="row g-4">
                    <?php 
                    if ($projects && $projects->num_rows > 0):
                        while ($project = $projects->fetch_assoc()): 
                            $budget = $project['budget'] ?? 0;
                            $progress = $project['progress'] ?? 0;
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card project-card status-<?php echo $project['status']; ?> h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <span class="badge bg-<?php 
                                        switch($project['status']) {
                                            case 'completed': echo 'success'; break;
                                            case 'ongoing': echo 'primary'; break;
                                            case 'cancelled': echo 'danger'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>"><?php echo ucfirst($project['status']); ?></span>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <button class="dropdown-item" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editProjectModal"
                                                        data-id="<?php echo $project['id']; ?>"
                                                        data-title="<?php echo htmlspecialchars($project['title']); ?>"
                                                        data-description="<?php echo htmlspecialchars($project['description']); ?>"
                                                        data-category="<?php echo $project['category']; ?>"
                                                        data-budget="<?php echo $budget; ?>"
                                                        data-status="<?php echo $project['status']; ?>"
                                                        data-start_date="<?php echo $project['start_date']; ?>"
                                                        data-end_date="<?php echo $project['end_date']; ?>"
                                                        data-progress="<?php echo $progress; ?>">
                                                    <i class="fas fa-edit me-2"></i>Edit
                                                </button>
                                            </li>
                                            <li>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                                    <button type="submit" name="delete_project" class="dropdown-item text-danger" onclick="return confirm('Are you sure you want to delete this project?')">
                                                        <i class="fas fa-trash me-2"></i>Delete
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <h5 class="card-title"><?php echo htmlspecialchars($project['title']); ?></h5>
                                <p class="card-text text-muted"><?php echo substr($project['description'], 0, 100); ?>...</p>
                                
                                <div class="mb-3">
                                    <small class="text-muted">Budget: ₱<?php echo number_format($budget, 2); ?></small>
                                    <div class="progress mt-1" style="height: 6px;">
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%;"></div>
                                    </div>
                                    <small class="text-muted">Progress: <?php echo $progress; ?>%</small>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-tag me-1"></i>
                                        <?php echo ucfirst($project['category']); ?>
                                    </small>
                                </div>
                                
                                <?php if ($project['start_date']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d, Y', strtotime($project['start_date'])); ?>
                                        <?php if ($project['end_date']): ?>
                                         - <?php echo date('M d, Y', strtotime($project['end_date'])); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <div class="col-12">
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-tasks fa-3x mb-3"></i>
                            <h4>No Projects Found</h4>
                            <p>Add your first project using the button above.</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Project Modal -->
    <div class="modal fade" id="addProjectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Project</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Project Title</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">Category</label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="infrastructure">Infrastructure</option>
                                        <option value="health">Health</option>
                                        <option value="education">Education</option>
                                        <option value="livelihood">Livelihood</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="budget" class="form-label">Budget (₱)</label>
                                    <input type="number" step="0.01" class="form-control" id="budget" name="budget" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="planned">Planned</option>
                                        <option value="ongoing">Ongoing</option>
                                        <option value="completed">Completed</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="progress" class="form-label">Progress (%)</label>
                                    <input type="number" class="form-control" id="progress" name="progress" min="0" max="100" value="0">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_project" class="btn btn-primary">Add Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Project Modal -->
    <div class="modal fade" id="editProjectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Project</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_project_id" name="project_id">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_title" class="form-label">Project Title</label>
                                    <input type="text" class="form-control" id="edit_title" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_category" class="form-label">Category</label>
                                    <select class="form-select" id="edit_category" name="category" required>
                                        <option value="infrastructure">Infrastructure</option>
                                        <option value="health">Health</option>
                                        <option value="education">Education</option>
                                        <option value="livelihood">Livelihood</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="edit_budget" class="form-label">Budget (₱)</label>
                                    <input type="number" step="0.01" class="form-control" id="edit_budget" name="budget" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="edit_status" class="form-label">Status</label>
                                    <select class="form-select" id="edit_status" name="status" required>
                                        <option value="planned">Planned</option>
                                        <option value="ongoing">Ongoing</option>
                                        <option value="completed">Completed</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="edit_progress" class="form-label">Progress (%)</label>
                                    <input type="number" class="form-control" id="edit_progress" name="progress" min="0" max="100">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="edit_start_date" name="start_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="edit_end_date" name="end_date">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_project" class="btn btn-primary">Update Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Edit project modal data
        document.addEventListener('DOMContentLoaded', function() {
            const editProjectModal = document.getElementById('editProjectModal');
            if (editProjectModal) {
                editProjectModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    document.getElementById('edit_project_id').value = button.getAttribute('data-id');
                    document.getElementById('edit_title').value = button.getAttribute('data-title');
                    document.getElementById('edit_description').value = button.getAttribute('data-description');
                    document.getElementById('edit_category').value = button.getAttribute('data-category');
                    document.getElementById('edit_budget').value = button.getAttribute('data-budget');
                    document.getElementById('edit_status').value = button.getAttribute('data-status');
                    document.getElementById('edit_start_date').value = button.getAttribute('data-start_date');
                    document.getElementById('edit_end_date').value = button.getAttribute('data-end_date');
                    document.getElementById('edit_progress').value = button.getAttribute('data-progress');
                });
            }
        });
    </script>
</body>
</html>