<?php
require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$conn = getDBConnection();

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Try to include mail helper
$mail_enabled = false;
if (file_exists('../mail.php')) {
    require_once '../mail.php';
    $mail_enabled = true;
} elseif (file_exists('mail.php')) {
    require_once 'mail.php';
    $mail_enabled = true;
}

// Debug: Check what columns exist in feedback table
$result = $conn->query("SHOW COLUMNS FROM feedback");
if (!$result) {
    die("Cannot check feedback table structure: " . $conn->error);
}

$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}

// Handle feedback updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_feedback'])) {
    $feedback_id = $_POST['feedback_id'];
    $status = $_POST['status'];
    $admin_notes = $_POST['admin_notes'];
    $send_email = isset($_POST['send_email']) && $_POST['send_email'] == '1';
    
    // Get user email before update (for sending notification)
    $user_email = '';
    $user_name = '';
    $feedback_subject = '';
    
    if ($send_email && $mail_enabled) {
        $userQuery = "SELECT u.email, u.username, f.subject 
                     FROM feedback f 
                     LEFT JOIN users u ON f.user_id = u.id 
                     WHERE f.id = ?";
        $userStmt = $conn->prepare($userQuery);
        $userStmt->bind_param("i", $feedback_id);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        if ($userData = $userResult->fetch_assoc()) {
            $user_email = $userData['email'];
            $user_name = $userData['username'];
            $feedback_subject = $userData['subject'];
        }
        $userStmt->close();
    }
    
    // Check if status column exists
    if (in_array('status', $columns)) {
        // Both status and admin_notes columns exist
        $sql = "UPDATE feedback SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?";
    } elseif (in_array('admin_notes', $columns)) {
        // Only admin_notes exists
        $sql = "UPDATE feedback SET admin_notes = ?, updated_at = NOW() WHERE id = ?";
        $status = null; // Don't use status
    } else {
        // No update columns exist
        die("No updateable columns found in feedback table. Columns: " . implode(', ', $columns));
    }
    
    // Prepare the statement
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Prepare failed for SQL: $sql. Error: " . $conn->error);
    }
    
    // Bind parameters based on which columns exist
    if (in_array('status', $columns) && in_array('admin_notes', $columns)) {
        $stmt->bind_param("ssi", $status, $admin_notes, $feedback_id);
    } elseif (in_array('admin_notes', $columns)) {
        $stmt->bind_param("si", $admin_notes, $feedback_id);
    }
    
    if ($stmt->execute()) {
        $email_sent = false;
        $email_message = '';
        
        // Send email notification if requested
        if ($send_email && $mail_enabled && !empty($user_email)) {
            try {
                if (function_exists('send_feedback_update')) {
                    $email_sent = send_feedback_update($user_email, $user_name, $feedback_subject, $status, $admin_notes);
                } else {
                    // Alternative: Use Mailer class directly
                    $mailer = new Mailer();
                    $email_sent = $mailer->sendFeedbackUpdate($user_email, $user_name, $feedback_subject, $status, $admin_notes);
                }
                
                if ($email_sent) {
                    $email_message = '&email=sent';
                    
                    // Update email notification status in database if column exists
                    if (in_array('user_notified', $columns)) {
                        $conn->query("UPDATE feedback SET user_notified = 1 WHERE id = $feedback_id");
                    }
                } else {
                    $email_message = '&email=failed';
                }
            } catch (Exception $e) {
                error_log("Email sending failed: " . $e->getMessage());
                $email_message = '&email=error';
            }
        } elseif ($send_email && (empty($user_email) || $user_email == 'Anonymous')) {
            $email_message = '&email=noemail';
        }
        
        // Success - redirect to avoid form resubmission
        header("Location: feedback.php?updated=1" . $email_message);
        exit();
    } else {
        die("Execute failed: " . $stmt->error);
    }
}

// Get feedback with status filter
$status_filter = isset($_GET['status']) && $_GET['status'] != 'all' ? $_GET['status'] : null;

// Build the query
$sql = "SELECT f.*, u.username, u.email FROM feedback f LEFT JOIN users u ON f.user_id = u.id";

if ($status_filter && in_array('status', $columns)) {
    $sql .= " WHERE f.status = ? ORDER BY f.created_at DESC";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $status_filter);
        $stmt->execute();
        $feedback = $stmt->get_result();
    } else {
        $feedback = $conn->query($sql . " ORDER BY f.created_at DESC");
    }
} else {
    $feedback = $conn->query($sql . " ORDER BY f.created_at DESC");
}

// If query failed, show error
if (!$feedback) {
    die("Query failed: " . $conn->error);
}

// Check for success message
$success = '';
if (isset($_GET['updated'])) {
    $success = "Feedback updated successfully!";
    
    if (isset($_GET['email'])) {
        switch ($_GET['email']) {
            case 'sent':
                $success .= " Email notification sent to user.";
                break;
            case 'failed':
                $success .= " Email notification failed to send.";
                break;
            case 'error':
                $success .= " Error sending email notification.";
                break;
            case 'noemail':
                $success .= " No email address available for notification.";
                break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Management - Admin Panel</title>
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
        .feedback-item {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .feedback-item:hover {
            transform: translateY(-2px);
        }
        .status-pending { border-left-color: #ffc107; }
        .status-reviewed { border-left-color: #0dcaf0; }
        .status-resolved { border-left-color: #198754; }
        .status-closed { border-left-color: #6c757d; }
        .badge-pending { background-color: #ffc107; }
        .badge-reviewed { background-color: #0dcaf0; }
        .badge-resolved { background-color: #198754; }
        .badge-closed { background-color: #6c757d; }
        .email-indicator {
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 8px;
        }
        .email-available { 
            background-color: #d1e7dd; 
            color: #0f5132;
        }
        .email-anonymous { 
            background-color: #f8d7da; 
            color: #842029;
        }
        .email-notification {
            margin-top: 10px;
            padding: 10px;
            border-radius: 5px;
            background-color: #f8f9fa;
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
                    <a class="nav-link active" href="feedback.php">
                        <i class="fas fa-comments me-2"></i> Feedback
                    </a>
                    <a class="nav-link" href="../auth.php?logout=true">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Email System Status -->
                <div class="alert <?php echo $mail_enabled ? 'alert-info' : 'alert-warning'; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-envelope me-2"></i>
                    <strong>Email System:</strong> 
                    <?php echo $mail_enabled ? 'Enabled (you can send notifications)' : 'Disabled (install mail.php to enable email notifications)'; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Feedback Management</h2>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                            Filter by Status
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?php echo !isset($_GET['status']) || $_GET['status'] == 'all' ? 'active' : ''; ?>" href="?status=all">All</a></li>
                            <?php if (in_array('status', $columns)): ?>
                            <li><a class="dropdown-item <?php echo isset($_GET['status']) && $_GET['status'] == 'pending' ? 'active' : ''; ?>" href="?status=pending">Pending</a></li>
                            <li><a class="dropdown-item <?php echo isset($_GET['status']) && $_GET['status'] == 'reviewed' ? 'active' : ''; ?>" href="?status=reviewed">Reviewed</a></li>
                            <li><a class="dropdown-item <?php echo isset($_GET['status']) && $_GET['status'] == 'resolved' ? 'active' : ''; ?>" href="?status=resolved">Resolved</a></li>
                            <li><a class="dropdown-item <?php echo isset($_GET['status']) && $_GET['status'] == 'closed' ? 'active' : ''; ?>" href="?status=closed">Closed</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Feedback List -->
                <div class="row">
                    <div class="col-12">
                        <?php if ($feedback->num_rows > 0): ?>
                            <?php while ($item = $feedback->fetch_assoc()): 
                                // Check if status exists, default to 'pending' if not
                                $status = isset($item['status']) ? $item['status'] : 'pending';
                                $admin_notes = isset($item['admin_notes']) ? $item['admin_notes'] : '';
                                $has_email = !empty($item['email']) && !$item['is_anonymous'];
                            ?>
                            <div class="card feedback-item status-<?php echo $status; ?> mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h5 class="card-title mb-1"><?php echo htmlspecialchars($item['subject']); ?></h5>
                                            <p class="text-muted mb-0">
                                                By: <?php echo $item['is_anonymous'] ? 'Anonymous' : (htmlspecialchars($item['username'] ?? 'Unknown')); ?>
                                                
                                                <!-- Email Availability Indicator -->
                                                <?php if (!$item['is_anonymous']): ?>
                                                    <?php if ($has_email): ?>
                                                        <span class="email-indicator email-available">
                                                            <i class="fas fa-envelope me-1"></i>Email available
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="email-indicator email-anonymous">
                                                            <i class="fas fa-user-secret me-1"></i>No email
                                                        </span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                
                                                | Category: <?php echo ucfirst(htmlspecialchars($item['category'])); ?>
                                                | <?php echo date('M d, Y g:i A', strtotime($item['created_at'])); ?>
                                            </p>
                                        </div>
                                        <div class="dropdown">
                                            <?php if (in_array('status', $columns) || in_array('admin_notes', $columns)): ?>
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                <span class="badge badge-<?php echo $status; ?>"><?php echo ucfirst($status); ?></span>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <button class="dropdown-item" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#updateFeedbackModal"
                                                            data-id="<?php echo $item['id']; ?>"
                                                            data-subject="<?php echo htmlspecialchars($item['subject']); ?>"
                                                            data-message="<?php echo htmlspecialchars($item['message']); ?>"
                                                            data-status="<?php echo $status; ?>"
                                                            data-notes="<?php echo htmlspecialchars($admin_notes); ?>"
                                                            data-email="<?php echo $has_email ? '1' : '0'; ?>"
                                                            data-username="<?php echo htmlspecialchars($item['username'] ?? 'User'); ?>"
                                                            data-useremail="<?php echo htmlspecialchars($item['email'] ?? ''); ?>">
                                                        <i class="fas fa-edit me-2"></i>Update & Notify
                                                    </button>
                                                </li>
                                            </ul>
                                            <?php else: ?>
                                            <span class="badge badge-secondary">Read-only</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <p class="card-text"><?php echo nl2br(htmlspecialchars($item['message'])); ?></p>
                                    </div>
                                    
                                    <?php if (!empty(trim($admin_notes))): ?>
                                    <div class="alert alert-info">
                                        <strong>Admin Response:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($admin_notes)); ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Email Notification Status -->
                                    <?php if (in_array('user_notified', $columns) && isset($item['user_notified']) && $item['user_notified']): ?>
                                    <div class="email-notification">
                                        <i class="fas fa-paper-plane me-1 text-success"></i>
                                        <small>User was notified via email on 
                                            <?php echo isset($item['updated_at']) ? date('M d, Y g:i A', strtotime($item['updated_at'])) : 'previous update'; ?>
                                        </small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No feedback found.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Feedback Modal -->
    <?php if (in_array('status', $columns) || in_array('admin_notes', $columns)): ?>
    <div class="modal fade" id="updateFeedbackModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Update Feedback & Notify User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="update_feedback_id" name="feedback_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <p class="form-control-plaintext" id="update_subject"></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">User Message</label>
                            <div class="border rounded p-3 bg-light">
                                <p id="update_message" class="mb-0"></p>
                            </div>
                        </div>
                        
                        <?php if (in_array('status', $columns)): ?>
                        <div class="mb-3">
                            <label for="update_status" class="form-label">Status Update</label>
                            <select class="form-select" id="update_status" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="reviewed">Reviewed</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('admin_notes', $columns)): ?>
                        <div class="mb-3">
                            <label for="update_notes" class="form-label">Your Response (will be sent to user)</label>
                            <textarea class="form-control" id="update_notes" name="admin_notes" rows="4" 
                                      placeholder="Type your response to the user here..."></textarea>
                            <small class="text-muted">This message will be included in the email notification to the user.</small>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Email Notification Option -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="send_email" name="send_email" value="1" checked>
                                <label class="form-check-label" for="send_email">
                                    <i class="fas fa-envelope me-1"></i> Send email notification to user
                                </label>
                            </div>
                            <div id="email_info" class="mt-2 small">
                                <!-- Dynamic email info will be inserted here -->
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_feedback" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i> Update & Send Notification
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update feedback modal data
        document.addEventListener('DOMContentLoaded', function() {
            const updateFeedbackModal = document.getElementById('updateFeedbackModal');
            if (updateFeedbackModal) {
                updateFeedbackModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    document.getElementById('update_feedback_id').value = button.getAttribute('data-id');
                    document.getElementById('update_subject').textContent = button.getAttribute('data-subject');
                    document.getElementById('update_message').textContent = button.getAttribute('data-message');
                    
                    // Only set status if status field exists
                    const statusField = document.getElementById('update_status');
                    if (statusField) {
                        statusField.value = button.getAttribute('data-status');
                    }
                    
                    // Only set notes if notes field exists
                    const notesField = document.getElementById('update_notes');
                    if (notesField) {
                        notesField.value = button.getAttribute('data-notes');
                    }
                    
                    // Handle email notification
                    const emailCheckbox = document.getElementById('send_email');
                    const emailInfo = document.getElementById('email_info');
                    const hasEmail = button.getAttribute('data-email') === '1';
                    const username = button.getAttribute('data-username');
                    const userEmail = button.getAttribute('data-useremail');
                    const isAnonymous = userEmail === '' || userEmail === 'Anonymous';
                    
                    if (emailCheckbox && emailInfo) {
                        if (hasEmail && !isAnonymous) {
                            emailCheckbox.checked = true;
                            emailCheckbox.disabled = false;
                            emailInfo.innerHTML = `
                                <div class="alert alert-success p-2 mb-0">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Email will be sent to: <strong>${username}</strong> (${userEmail})
                                </div>
                            `;
                        } else {
                            emailCheckbox.checked = false;
                            emailCheckbox.disabled = true;
                            emailInfo.innerHTML = `
                                <div class="alert alert-warning p-2 mb-0">
                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                    ${isAnonymous ? 'User is anonymous (no email available)' : 'No email address available for this user'}
                                </div>
                            `;
                        }
                    }
                });
            }
            
            // Auto-dismiss alerts after 5 seconds
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
            
            // Form validation for email
            const form = document.querySelector('form[method="POST"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const emailCheckbox = document.getElementById('send_email');
                    const notesField = document.getElementById('update_notes');
                    
                    if (emailCheckbox && emailCheckbox.checked && notesField) {
                        if (notesField.value.trim() === '') {
                            if (!confirm('You are sending an email notification but have not written a response. Continue without a message?')) {
                                e.preventDefault();
                                notesField.focus();
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>