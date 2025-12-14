<?php
require_once 'config.php';

header('Content-Type: application/json');

class ProjectsAPI {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    // Get all projects
    public function getProjects($category = null, $status = null) {
        $sql = "SELECT * FROM projects WHERE 1=1";
        $params = [];
        $types = "";
        
        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
            $types .= "s";
        }
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
            $types .= "s";
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $projects = [];
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
        
        return $projects;
    }
    
    // Add new project
    public function addProject($title, $description, $category, $budget, $start_date, $end_date, $status = 'planned') {
        $stmt = $this->conn->prepare("
            INSERT INTO projects (title, description, category, budget, start_date, end_date, status, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $user_id = $_SESSION['user_id'] ?? null;
        $stmt->bind_param("sssdsssi", $title, $description, $category, $budget, $start_date, $end_date, $status, $user_id);
        
        return $stmt->execute();
    }
}

$projectsAPI = new ProjectsAPI();

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $category = $_GET['category'] ?? null;
    $status = $_GET['status'] ?? null;
    echo json_encode($projectsAPI->getProjects($category, $status));
}
?>