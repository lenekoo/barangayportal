<?php
// send-email.php - Quick test
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = $_POST['to'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    $headers = "From: Barangay Portal <noreply@barangayportal.com>\r\n";
    $headers .= "Reply-To: admin@barangayportal.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    if (mail($to, $subject, $message, $headers)) {
        echo "Email sent successfully to $to";
    } else {
        echo "Failed to send email";
    }
}
?>

<form method="POST">
    <input type="email" name="to" placeholder="Recipient email" required><br>
    <input type="text" name="subject" placeholder="Subject" required><br>
    <textarea name="message" placeholder="Message" rows="5" required></textarea><br>
    <button type="submit">Send Test Email</button>
</form>