<?php
require_once 'config.php';

header('Content-Type: application/json');

class DocumentsAPI {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    // Get all documents
    public function getDocuments($category = null) {
        $sql = "SELECT d.*, u.username as uploaded_by_name 
                FROM documents d 
                LEFT JOIN users u ON d.uploaded_by = u.id 
                WHERE 1=1";
        $params = [];
        $types = "";
        
        if ($category) {
            $sql .= " AND d.category = ?";
            $params[] = $category;
            $types .= "s";
        }
        
        $sql .= " ORDER BY d.uploaded_at DESC";
        
        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $documents = [];
        while ($row = $result->fetch_assoc()) {
            $documents[] = $row;
        }
        
        return $documents;
    }
    
    // Upload document
    public function uploadDocument($title, $description, $category, $file) {
        $upload_dir = "../uploads/documents/";
        $file_name = time() . '_' . basename($file['name']);
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            $file_size = $this->formatFileSize($file['size']);
            $user_id = $_SESSION['user_id'] ?? null;
            
            $stmt = $this->conn->prepare("
                INSERT INTO documents (title, description, category, file_path, file_size, uploaded_by) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssssi", $title, $description, $category, $file_path, $file_size, $user_id);
            
            return $stmt->execute();
        }
        
        return false;
    }
    
    private function formatFileSize($bytes) {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        } elseif ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
}

$documentsAPI = new DocumentsAPI();

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $category = $_GET['category'] ?? null;
    echo json_encode($documentsAPI->getDocuments($category));
}
?>