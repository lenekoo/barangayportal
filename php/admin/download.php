<?php
// admin/download.php - Proper file download handler
require_once '../config.php';
require_once '../auth.php';

session_start();
$auth = new Auth();

if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

if (isset($_GET['id'])) {
    $doc_id = (int)$_GET['id'];
    
    $conn = getDBConnection();
    if (!$conn) {
        die("Database connection failed");
    }
    
    // Get document info including original filename
    $stmt = $conn->prepare("SELECT file_path, original_filename, title FROM documents WHERE id = ?");
    $stmt->bind_param("i", $doc_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $file_path = '../' . $row['file_path'];
        $original_filename = $row['original_filename'] ?: basename($file_path);
        $title = $row['title'];
        
        // Clean up title for filename
        $clean_title = preg_replace('/[^a-zA-Z0-9_-]/', '_', $title);
        $download_filename = $clean_title . '_' . $original_filename;
        
        if (file_exists($file_path)) {
            // Set headers for download
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $download_filename . '"');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            
            // Clear output buffer
            ob_clean();
            flush();
            
            // Read the file
            readfile($file_path);
            exit();
        } else {
            echo "File not found: " . htmlspecialchars($file_path);
        }
    } else {
        echo "Document not found";
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo "No document ID specified";
}
?>