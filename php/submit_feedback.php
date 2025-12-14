<?php
// submit_feedback.php
require_once 'config.php';
require_once 'auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Include mail helper
require_once 'mail.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $category = $_POST['category'];
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    
    // Validation
    if (empty($subject) || empty($message)) {
        $_SESSION['error'] = 'Subject and message are required.';
        header("Location: feedback_form.php");
        exit();
    }
    
    // Connect to database
    $conn = getDBConnection();
    
    // Insert feedback
    $stmt = $conn->prepare("INSERT INTO feedback (user_id, subject, message, category, is_anonymous) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isssi", $user_id, $subject, $message, $category, $is_anonymous);
    
    if ($stmt->execute()) {
        $feedbackId = $stmt->insert_id;
        
        // Get user info for email
        $userStmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
        $userStmt->bind_param("i", $user_id);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $user = $userResult->fetch_assoc();
        
        // Send email notification to admin
        $mailer = new Mailer();
        $emailSent = $mailer->sendFeedbackNotification(
            $feedbackId,
            $subject,
            $message,
            $is_anonymous ? '' : $user['username'],
            $is_anonymous ? '' : $user['email'],
            $category
        );
        
        $_SESSION['success'] = 'Thank you for your feedback!' . ($emailSent ? ' An email has been sent to our admin team.' : '');
    } else {
        $_SESSION['error'] = 'Failed to submit feedback. Please try again.';
    }
    
    header("Location: feedback_form.php");
    exit();
}
?>