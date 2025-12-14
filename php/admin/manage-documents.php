<?php
session_start();
require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$conn = getDBConnection();
if (!$conn) {
    die("❌ Cannot connect to database.");
}

// Ensure documents table has correct structure
fixDocumentsTable($conn);

$upload_message = '';
$upload_status = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if it's a file upload
    if (isset($_FILES['document_file'])) {
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $category = $_POST['category'] ?? 'other';
        $uploaded_by = $_SESSION['user_id'] ?? 1;
        
        // Validate inputs
        if (empty($title)) {
            $upload_message = 'Title is required';
            $upload_status = 'error';
        } elseif ($_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
            $upload_message = 'File upload error: ' . $_FILES['document_file']['error'];
            $upload_status = 'error';
        } else {
            // Validate file type
            $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
            $file_name = $_FILES['document_file']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if (!in_array($file_ext, $allowed_extensions)) {
                $upload_message = 'Invalid file type. Allowed: ' . implode(', ', $allowed_extensions);
                $upload_status = 'error';
            } else {
                // Set up upload directory
                $upload_dir = '../uploads/documents/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $unique_name = time() . '_' . uniqid() . '.' . $file_ext;
                $file_path = $upload_dir . $unique_name;
                $file_size = $_FILES['document_file']['size'];
                $file_type = $_FILES['document_file']['type'];
                
                // Validate file size (10MB max)
                $max_size = 10 * 1024 * 1024;
                if ($file_size > $max_size) {
                    $upload_message = 'File too large. Maximum size is 10MB';
                    $upload_status = 'error';
                } elseif (move_uploaded_file($_FILES['document_file']['tmp_name'], $file_path)) {
                    // Store relative path
                    $relative_path = 'uploads/documents/' . $unique_name;
                    
                    // Insert into database
                    $stmt = $conn->prepare("INSERT INTO documents (title, description, file_path, file_size, file_type, category, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                    
                    if ($stmt) {
                        $stmt->bind_param("sssissi", $title, $description, $relative_path, $file_size, $file_type, $category, $uploaded_by);
                        
                        if ($stmt->execute()) {
                            $upload_message = '✅ Document uploaded successfully!';
                            $upload_status = 'success';
                            header("Location: manage-documents.php?success=1");
                            exit();
                        } else {
                            $upload_message = '❌ Database error: ' . $stmt->error;
                            $upload_status = 'error';
                            if (file_exists($file_path)) {
                                unlink($file_path);
                            }
                        }
                        $stmt->close();
                    } else {
                        $upload_message = '❌ Database preparation error: ' . $conn->error;
                        $upload_status = 'error';
                    }
                } else {
                    $upload_message = '❌ Failed to move uploaded file. Check directory permissions.';
                    $upload_status = 'error';
                }
            }
        }
    }
    
    // Handle document deletion
    if (isset($_POST['delete_document'])) {
        $doc_id = $_POST['doc_id'] ?? 0;
        
        if ($doc_id > 0) {
            // Get file path first
            $stmt = $conn->prepare("SELECT file_path FROM documents WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $doc_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($document = $result->fetch_assoc()) {
                    // Delete file from server
                    $full_path = '../' . $document['file_path'];
                    if (file_exists($full_path)) {
                        unlink($full_path);
                    }
                }
                $stmt->close();
            }
            
            // Delete from database
            $stmt = $conn->prepare("DELETE FROM documents WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $doc_id);
                $stmt->execute();
                $stmt->close();
                header("Location: manage-documents.php?deleted=1");
                exit();
            }
        }
    }
}

// Check for success messages
if (isset($_GET['success'])) {
    $upload_message = '✅ Document uploaded successfully!';
    $upload_status = 'success';
}

if (isset($_GET['deleted'])) {
    $upload_message = '✅ Document deleted successfully!';
    $upload_status = 'success';
}

// Get documents with user info
$documents = [];
$result = $conn->query("
    SELECT d.*, u.username 
    FROM documents d 
    LEFT JOIN users u ON d.uploaded_by = u.id 
    ORDER BY d.id DESC
");

if ($result) {
    $documents = $result->fetch_all(MYSQLI_ASSOC);
} else {
    // If query fails, try simpler query
    $result = $conn->query("SELECT * FROM documents ORDER BY id DESC");
    if ($result) {
        $documents = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $upload_message = '❌ Error loading documents: ' . $conn->error;
        $upload_status = 'error';
    }
}

$conn->close();

// Function to fix documents table structure
function fixDocumentsTable($conn) {
    // Check if table exists
    $result = $conn->query("SHOW TABLES LIKE 'documents'");
    if ($result->num_rows == 0) {
        // Create table with all required columns
        $sql = "CREATE TABLE documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            file_path VARCHAR(500) NOT NULL,
            file_size INT NOT NULL,
            file_type VARCHAR(100) NOT NULL,
            category ENUM('financial', 'reports', 'forms', 'resolutions', 'other') DEFAULT 'other',
            uploaded_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        if (!$conn->query($sql)) {
            die("Error creating documents table: " . $conn->error);
        }
        return;
    }
    
    // Check if created_at column exists
    $result = $conn->query("SHOW COLUMNS FROM documents LIKE 'created_at'");
    if ($result->num_rows == 0) {
        // Add created_at column
        $conn->query("ALTER TABLE documents ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }
    
    // Check if file_type column exists
    $result = $conn->query("SHOW COLUMNS FROM documents LIKE 'file_type'");
    if ($result->num_rows == 0) {
        // Add file_type column
        $conn->query("ALTER TABLE documents ADD COLUMN file_type VARCHAR(100) NOT NULL AFTER file_size");
    }
    
    // Check if file_size column exists
    $result = $conn->query("SHOW COLUMNS FROM documents LIKE 'file_size'");
    if ($result->num_rows == 0) {
        // Add file_size column
        $conn->query("ALTER TABLE documents ADD COLUMN file_size INT NOT NULL AFTER file_path");
    }
    
    // Check if category column exists
    $result = $conn->query("SHOW COLUMNS FROM documents LIKE 'category'");
    if ($result->num_rows == 0) {
        // Add category column
        $conn->query("ALTER TABLE documents ADD COLUMN category ENUM('financial', 'reports', 'forms', 'resolutions', 'other') DEFAULT 'other' AFTER file_type");
    }
}

// Function to format file size
function formatSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Management - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; }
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
        .alert-fixed {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
        }
        .file-icon {
            font-size: 24px;
            margin-right: 10px;
        }
        .pdf { color: #dc3545; }
        .doc { color: #0d6efd; }
        .xls { color: #198754; }
        .img { color: #ffc107; }
        .file { color: #6c757d; }
        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }
        .debug-info {
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 10px;
            margin: 10px 0;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <?php if ($upload_message): ?>
    <div class="alert alert-<?php echo $upload_status === 'success' ? 'success' : 'danger'; ?> alert-fixed alert-dismissible fade show" role="alert">
        <div class="d-flex align-items-center">
            <?php if ($upload_status === 'success'): ?>
                <i class="fas fa-check-circle me-2"></i>
            <?php else: ?>
                <i class="fas fa-exclamation-circle me-2"></i>
            <?php endif; ?>
            <div><?php echo $upload_message; ?></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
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
                    <a class="nav-link" href="manage-projects.php">
                        <i class="fas fa-tasks me-2"></i> Project Management
                    </a>
                    <a class="nav-link active" href="manage-documents.php">
                        <i class="fas fa-file-alt me-2"></i> Document Management
                    </a>
                    <a class="nav-link" href="manage-photos.php">
                        <i class="fas fa-camera me-2"></i> Photo Management
                    </a>
                    <a class="nav-link" href="feedback.php">
                        <i class="fas fa-comments me-2"></i> Feedback
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Document Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocumentModal">
                        <i class="fas fa-upload me-2"></i> Upload Document
                    </button>
                </div>

                <!-- Documents List -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">All Documents</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($documents)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-file-alt fa-4x mb-4 text-muted"></i>
                                    <h4 class="text-muted">No documents found</h4>
                                    <p class="text-muted mb-4">Upload your first document to get started</p>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocumentModal">
                                        <i class="fas fa-plus me-2"></i> Upload First Document
                                    </button>
                                </div>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Document</th>
                                                <th>Category</th>
                                                <th>Type</th>
                                                <th>Size</th>
                                                <th>Uploaded By</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($documents as $doc): 
                                                $file_ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                                                $icon_class = 'file';
                                                $icon_color = 'file';
                                                
                                                if ($file_ext === 'pdf') {
                                                    $icon_class = 'file-pdf';
                                                    $icon_color = 'pdf';
                                                } elseif (in_array($file_ext, ['doc', 'docx'])) {
                                                    $icon_class = 'file-word';
                                                    $icon_color = 'doc';
                                                } elseif (in_array($file_ext, ['xls', 'xlsx'])) {
                                                    $icon_class = 'file-excel';
                                                    $icon_color = 'xls';
                                                } elseif (in_array($file_ext, ['jpg', 'jpeg', 'png'])) {
                                                    $icon_class = 'file-image';
                                                    $icon_color = 'img';
                                                }
                                                
                                                // Handle missing created_at
                                                $date = isset($doc['created_at']) ? $doc['created_at'] : date('Y-m-d H:i:s');
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-<?php echo $icon_class; ?> file-icon <?php echo $icon_color; ?>"></i>
                                                        <div>
                                                            <strong class="d-block"><?php echo htmlspecialchars($doc['title']); ?></strong>
                                                            <?php if (!empty($doc['description'])): ?>
                                                            <small class="text-muted d-block mt-1"><?php echo htmlspecialchars($doc['description']); ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if (isset($doc['category'])): ?>
                                                    <span class="badge rounded-pill bg-<?php 
                                                        switch($doc['category']) {
                                                            case 'financial': echo 'primary'; break;
                                                            case 'reports': echo 'success'; break;
                                                            case 'forms': echo 'warning'; break;
                                                            case 'resolutions': echo 'info'; break;
                                                            default: echo 'secondary';
                                                        }
                                                    ?>"><?php echo ucfirst($doc['category']); ?></span>
                                                    <?php else: ?>
                                                    <span class="badge rounded-pill bg-secondary">Other</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-dark rounded-pill"><?php echo strtoupper($file_ext); ?></span>
                                                </td>
                                                <td>
                                                    <span class="text-muted">
                                                    <?php echo isset($doc['file_size']) ? formatSize($doc['file_size']) : 'N/A'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="text-muted"><?php echo htmlspecialchars($doc['username'] ?? 'System'); ?></span>
                                                </td>
                                                <td>
                                                    <span class="text-muted">
                                                        <?php echo date('M d, Y', strtotime($date)); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <?php if (isset($doc['file_path']) && !empty($doc['file_path'])): ?>
                                                        <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                                           class="btn btn-sm btn-outline-primary" 
                                                           target="_blank" 
                                                           title="View">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                                           class="btn btn-sm btn-outline-success" 
                                                           download 
                                                           title="Download">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="doc_id" value="<?php echo $doc['id']; ?>">
                                                            <button type="submit" 
                                                                    name="delete_document" 
                                                                    class="btn btn-sm btn-outline-danger" 
                                                                    onclick="return confirm('Are you sure you want to delete this document?')" 
                                                                    title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Upload Document Modal -->
    <div class="modal fade" id="uploadDocumentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Upload Document</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="title" class="form-label">Document Title *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="2" placeholder="Optional description"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label">Category *</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="" disabled selected>Select category</option>
                                <option value="financial">Financial</option>
                                <option value="reports">Reports</option>
                                <option value="forms">Forms</option>
                                <option value="resolutions">Resolutions</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="document_file" class="form-label">Select File *</label>
                            <input type="file" class="form-control" id="document_file" name="document_file" 
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" required>
                            <div class="form-text">Maximum file size: 10MB</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="uploadBtn">
                            <i class="fas fa-upload me-2"></i> Upload Document
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                new bootstrap.Alert(alert).close();
            });
        }, 5000);
        
        // File size validation
        document.getElementById('document_file').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const maxSize = 10 * 1024 * 1024; // 10MB
            
            if (file && file.size > maxSize) {
                alert('❌ File size exceeds 10MB limit. Please select a smaller file.');
                this.value = '';
            }
        });
        
        // Show loading state on form submit
        document.getElementById('uploadForm').addEventListener('submit', function() {
            const btn = document.getElementById('uploadBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Uploading...';
        });
        
        // Reset form when modal closes
        document.getElementById('uploadDocumentModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('uploadForm').reset();
            const btn = document.getElementById('uploadBtn');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-upload me-2"></i> Upload Document';
        });
    </script>
</body>
</html>