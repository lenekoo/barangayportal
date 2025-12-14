<?php
// mail.php - Simple email helper for feedback notifications

class Mailer {
    private $config;
    private $lastError;

    public function __construct() {
        // Default configuration - update these!
        $this->config = [
            'enabled' => true,
            'from_email' => 'yourgmail@gmail.com',
            'from_name' => 'Barangay Portal',
            'admin_emails' => ['admin@yourbarangay.com'],
            'smtp_enabled' => true,  // Enable SMTP
            'smtp_host' => 'smtp.gmail.com',
            'smtp_username' => 'yourgmail@gmail.com',  // Replace with your Gmail
            'smtp_password' => 'yourapppassword',  // Replace with Gmail app password
            'smtp_secure' => 'tls',
            'smtp_port' => 587
        ];
        $this->lastError = '';
    }
    
    public function sendEmail($to, $subject, $body, $fromName = null, $fromEmail = null) {
        // Check if email is enabled
        if (!$this->config['enabled']) {
            $this->lastError = 'Email system is disabled';
            error_log("Email disabled - cannot send to: $to");
            return false;
        }
        
        // Validate email address
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->lastError = "Invalid email address: $to";
            error_log("Invalid email: $to");
            return false;
        }
        
        // Set from address
        $fromEmail = $fromEmail ?: $this->config['from_email'];
        $fromName = $fromName ?: $this->config['from_name'];
        
        // Headers for HTML email
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'Reply-To: ' . $fromEmail,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        if ($this->config['smtp_enabled']) {
            return $this->sendSMTPEmail($to, $subject, $body, $fromName, $fromEmail);
        } else {
            // Send email using PHP's mail() function
            if (mail($to, $subject, $body, implode("\r\n", $headers))) {
                error_log("Email sent to: $to - Subject: $subject");
                return true;
            } else {
                $this->lastError = 'Failed to send email';
                error_log("Failed to send email to: $to");
                return false;
            }
        }
    }
    
    // ADD THIS MISSING METHOD
    public function sendSMTPEmail($to, $subject, $body, $fromName = null, $fromEmail = null) {
        try {
            // Check if PHPMailer is available
            if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                return $this->sendWithPHPMailer($to, $subject, $body, $fromName, $fromEmail);
            } else {
                // Fallback to using mail() function with SMTP-like headers
                return $this->sendEmailFallback($to, $subject, $body, $fromName, $fromEmail);
            }
        } catch (Exception $e) {
            $this->lastError = 'SMTP Error: ' . $e->getMessage();
            error_log("SMTP Error: " . $e->getMessage());
            return false;
        }
    }
    
    // ADD THIS HELPER METHOD FOR PHPMailer
    private function sendWithPHPMailer($to, $subject, $body, $fromName = null, $fromEmail = null) {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = $this->config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['smtp_username'];
            $mail->Password = $this->config['smtp_password'];
            $mail->SMTPSecure = $this->config['smtp_secure'];
            $mail->Port = $this->config['smtp_port'];
            
            // Optional: Enable debugging
            // $mail->SMTPDebug = 2;
            
            // Recipients
            $fromEmail = $fromEmail ?: $this->config['from_email'];
            $fromName = $fromName ?: $this->config['from_name'];
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->AltBody = strip_tags($body);
            
            return $mail->send();
        } catch (Exception $e) {
            $this->lastError = "PHPMailer Error: " . $mail->ErrorInfo;
            error_log("PHPMailer Error: " . $mail->ErrorInfo);
            return false;
        }
    }
    
    // ADD THIS FALLBACK METHOD
    private function sendEmailFallback($to, $subject, $body, $fromName = null, $fromEmail = null) {
        $fromEmail = $fromEmail ?: $this->config['from_email'];
        $fromName = $fromName ?: $this->config['from_name'];
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'Reply-To: ' . $fromEmail,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        // Add return-path header for better deliverability
        $headers[] = 'Return-Path: ' . $fromEmail;
        
        if (mail($to, $subject, $body, implode("\r\n", $headers), '-f' . $fromEmail)) {
            error_log("Email sent via fallback to: $to - Subject: $subject");
            return true;
        } else {
            $this->lastError = 'Failed to send email via fallback method';
            error_log("Failed to send email via fallback to: $to");
            return false;
        }
    }
    
    public function sendFeedbackUpdate($userEmail, $userName, $feedbackSubject, $status, $adminNotes = '') {
        if (empty($userEmail)) {
            $this->lastError = 'No email address provided';
            return false;
        }
        
        // Email subject
        $emailSubject = "Update on Your Feedback: " . $feedbackSubject;
        
        // Email body
        $emailBody = $this->getFeedbackUpdateTemplate($userName, $feedbackSubject, $status, $adminNotes);
        
        // Send email
        return $this->sendEmail($userEmail, $emailSubject, $emailBody, 'Barangay Feedback System');
    }
    
    private function getFeedbackUpdateTemplate($userName, $feedbackSubject, $status, $adminNotes) {
        $statusText = ucfirst($status);
        $statusColor = $this->getStatusColor($status);
        
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    line-height: 1.6; 
                    color: #333; 
                    margin: 0;
                    padding: 0;
                    background-color: #f5f5f5;
                }
                .container { 
                    max-width: 600px; 
                    margin: 0 auto; 
                    background: white;
                }
                .header { 
                    background: linear-gradient(135deg, #2563eb, #0ea5e9); 
                    color: white; 
                    padding: 30px 20px; 
                    text-align: center;
                }
                .content { 
                    padding: 30px;
                }
                .status-badge { 
                    display: inline-block; 
                    padding: 8px 20px; 
                    background: ' . $statusColor . '; 
                    color: white; 
                    border-radius: 20px; 
                    font-weight: bold;
                    font-size: 14px;
                    margin: 10px 0;
                }
                .notes-box { 
                    background: #f8f9fa; 
                    border-left: 4px solid ' . $statusColor . '; 
                    padding: 20px; 
                    margin: 20px 0; 
                    border-radius: 0 4px 4px 0;
                }
                .footer { 
                    margin-top: 30px; 
                    padding-top: 20px; 
                    border-top: 1px solid #ddd; 
                    color: #666; 
                    font-size: 12px; 
                    text-align: center;
                }
                h2 {
                    margin-top: 0;
                    color: #2563eb;
                }
                h3 {
                    color: #333;
                    margin-bottom: 15px;
                }
                .greeting {
                    font-size: 16px;
                    margin-bottom: 20px;
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1 style="margin: 0; font-size: 24px;">Feedback Status Update</h1>
                    <p style="margin: 10px 0 0 0; opacity: 0.9;">Barangay Portal Feedback System</p>
                </div>
                
                <div class="content">
                    <div class="greeting">
                        Hello ' . htmlspecialchars($userName) . ',
                    </div>
                    
                    <p>Thank you for submitting your feedback to Barangay Portal. We wanted to inform you that the status of your feedback has been updated.</p>
                    
                    <h3>' . htmlspecialchars($feedbackSubject) . '</h3>
                    
                    <p><strong>Current Status:</strong></p>
                    <div class="status-badge">' . $statusText . '</div>
                    
                    ' . (!empty($adminNotes) ? '
                    <div class="notes-box">
                        <p><strong>Message from the Admin:</strong></p>
                        <p>' . nl2br(htmlspecialchars($adminNotes)) . '</p>
                    </div>' : '') . '
                    
                    <p>We appreciate your feedback and thank you for helping us improve our services. If you have any further questions or concerns, please don\'t hesitate to contact us.</p>
                    
                    <div class="footer">
                        <p>This is an automated message from the Barangay Portal Feedback System.</p>
                        <p>If you have any questions, please contact the barangay office.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>';
    }
    
    private function getStatusColor($status) {
        switch($status) {
            case 'pending': return '#ffc107';
            case 'reviewed': return '#0dcaf0';
            case 'resolved': return '#198754';
            case 'closed': return '#6c757d';
            default: return '#2563eb';
        }
    }
    
    public function getLastError() {
        return $this->lastError;
    }
    
    public function isEnabled() {
        return $this->config['enabled'];
    }
}

// Helper functions
function send_email($to, $subject, $body, $fromName = null, $fromEmail = null) {
    $mailer = new Mailer();
    return $mailer->sendEmail($to, $subject, $body, $fromName, $fromEmail);
}

function send_feedback_update($userEmail, $userName, $feedbackSubject, $status, $adminNotes = '') {
    $mailer = new Mailer();
    return $mailer->sendFeedbackUpdate($userEmail, $userName, $feedbackSubject, $status, $adminNotes);
}
?>