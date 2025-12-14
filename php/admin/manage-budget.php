<?php
require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$conn = getDBConnection();
$current_year = date('Y');
$success = $error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $category_name = trim($_POST['category_name']);
        $allocated_amount = floatval($_POST['allocated_amount']);
        $fiscal_year = intval($_POST['fiscal_year']);
        
        if (!empty($category_name) && $allocated_amount > 0) {
            try {
                // Check if category exists
                $check_stmt = $conn->prepare("SELECT id FROM budget_categories WHERE name = ?");
                $check_stmt->bind_param("s", $category_name);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $category = $result->fetch_assoc();
                    $category_id = $category['id'];
                } else {
                    // Create new category
                    $insert_stmt = $conn->prepare("INSERT INTO budget_categories (name) VALUES (?)");
                    $insert_stmt->bind_param("s", $category_name);
                    $insert_stmt->execute();
                    $category_id = $conn->insert_id;
                    $insert_stmt->close();
                }
                $check_stmt->close();
                
                // Insert budget
                $stmt = $conn->prepare("INSERT INTO budgets (category_id, year, allocated_amount) VALUES (?, ?, ?)");
                $stmt->bind_param("iid", $category_id, $fiscal_year, $allocated_amount);
                
                if ($stmt->execute()) {
                    $success = "Budget category added successfully!";
                } else {
                    $error = "Error adding budget: " . $stmt->error;
                }
                $stmt->close();
                
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Please fill all fields correctly!";
        }
    }
    
    if (isset($_POST['update_spent'])) {
        $budget_id = intval($_POST['budget_id']);
        $utilized_amount = floatval($_POST['utilized_amount']);
        
        if ($utilized_amount >= 0) {
            try {
                $stmt = $conn->prepare("UPDATE budgets SET utilized_amount = ? WHERE id = ?");
                $stmt->bind_param("di", $utilized_amount, $budget_id);
                
                if ($stmt->execute()) {
                    $success = "Utilized amount updated successfully!";
                } else {
                    $error = "Error updating amount: " . $stmt->error;
                }
                $stmt->close();
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Utilized amount cannot be negative!";
        }
    }
}

// Get budget data
try {
    $budget_query = "
        SELECT 
            b.id as budget_id,
            b.year as fiscal_year,
            b.allocated_amount,
            b.utilized_amount,
            bc.name as category_name,
            bc.description
        FROM budgets b
        JOIN budget_categories bc ON b.category_id = bc.id
        ORDER BY b.year DESC, bc.name
    ";
    $budget_categories = $conn->query($budget_query);
    
    // Get summary
    $summary = $conn->query("
        SELECT 
            SUM(allocated_amount) as total_allocated,
            SUM(utilized_amount) as total_utilized 
        FROM budgets 
        WHERE year = $current_year
    ");
    
    if ($summary) {
        $data = $summary->fetch_assoc();
        $total_allocated = $data['total_allocated'] ?? 0;
        $total_utilized = $data['total_utilized'] ?? 0;
        $remaining = $total_allocated - $total_utilized;
        $percentage = $total_allocated > 0 ? ($total_utilized / $total_allocated) * 100 : 0;
    } else {
        $total_allocated = $total_utilized = $remaining = $percentage = 0;
    }
    
} catch (Exception $e) {
    $error = "Error loading budget data: " . $e->getMessage();
    $budget_categories = false;
    $total_allocated = $total_utilized = $remaining = $percentage = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Management - Admin Panel</title>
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
        .progress {
            height: 8px;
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
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                    <a class="nav-link active" href="manage-budget.php">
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
                    <a class="nav-link" href="../auth.php?logout=true">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <!-- Success/Error Messages -->
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Budget Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="fas fa-plus me-2"></i>Add Budget
                    </button>
                </div>

                <!-- Budget Summary -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Budget Summary - <?php echo $current_year; ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-4">
                                        <h3 class="text-primary">₱<?php echo number_format($total_allocated, 2); ?></h3>
                                        <p class="text-muted">Total Allocated</p>
                                    </div>
                                    <div class="col-md-4">
                                        <h3 class="text-warning">₱<?php echo number_format($total_utilized, 2); ?></h3>
                                        <p class="text-muted">Total Utilized</p>
                                    </div>
                                    <div class="col-md-4">
                                        <h3 class="text-success">₱<?php echo number_format($remaining, 2); ?></h3>
                                        <p class="text-muted">Remaining</p>
                                    </div>
                                </div>
                                <div class="progress mt-3">
                                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $percentage; ?>%">
                                        <?php echo round($percentage, 1); ?>%
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Budget Categories -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Budget Categories</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($budget_categories && $budget_categories->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Category</th>
                                                <th>Year</th>
                                                <th>Allocated</th>
                                                <th>Utilized</th>
                                                <th>Remaining</th>
                                                <th>Usage</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($budget = $budget_categories->fetch_assoc()): 
                                                $remaining = $budget['allocated_amount'] - $budget['utilized_amount'];
                                                $usage_percentage = $budget['allocated_amount'] > 0 ? ($budget['utilized_amount'] / $budget['allocated_amount']) * 100 : 0;
                                            ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($budget['category_name']); ?></strong>
                                                    <?php if ($budget['description']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($budget['description']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $budget['fiscal_year']; ?></td>
                                                <td>₱<?php echo number_format($budget['allocated_amount'], 2); ?></td>
                                                <td>₱<?php echo number_format($budget['utilized_amount'], 2); ?></td>
                                                <td>₱<?php echo number_format($remaining, 2); ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar <?php echo $usage_percentage > 80 ? 'bg-danger' : ($usage_percentage > 50 ? 'bg-warning' : 'bg-success'); ?>" 
                                                             style="width: <?php echo $usage_percentage; ?>%">
                                                            <?php echo round($usage_percentage, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#updateSpentModal"
                                                            data-id="<?php echo $budget['budget_id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($budget['category_name']); ?>"
                                                            data-utilized="<?php echo $budget['utilized_amount']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle fa-3x mb-3"></i>
                                    <h4>No Budget Data Found</h4>
                                    <p>Add your first budget using the button above.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Budget</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Category Name</label>
                            <input type="text" class="form-control" name="category_name" required 
                                   placeholder="e.g., Infrastructure, Health Services">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Allocated Amount (₱)</label>
                            <input type="number" step="0.01" class="form-control" name="allocated_amount" required 
                                   placeholder="0.00" min="0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fiscal Year</label>
                            <input type="number" class="form-control" name="fiscal_year" value="<?php echo $current_year; ?>" required 
                                   min="2020" max="2030">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_category" class="btn btn-primary">Add Budget</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Spent Modal -->
    <div class="modal fade" id="updateSpentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Update Utilized Amount</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="budget_id" id="update_budget_id">
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <p class="form-control-plaintext fw-bold" id="update_category_name"></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Utilized Amount (₱)</label>
                            <input type="number" step="0.01" class="form-control" name="utilized_amount" required 
                                   id="update_utilized_amount" min="0">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_spent" class="btn btn-primary">Update Amount</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const updateSpentModal = document.getElementById('updateSpentModal');
            if (updateSpentModal) {
                updateSpentModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    document.getElementById('update_budget_id').value = button.getAttribute('data-id');
                    document.getElementById('update_category_name').textContent = button.getAttribute('data-name');
                    document.getElementById('update_utilized_amount').value = button.getAttribute('data-utilized');
                });
            }
            
            // Auto-close alerts after 5 seconds
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });
    </script>
</body>
</html>