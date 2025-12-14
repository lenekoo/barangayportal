<?php
require_once 'config.php';

header('Content-Type: application/json');

class FeedbackAPI {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
        if (!$this->conn) {
            // Return JSON error if connection fails
            $this->sendError("Database connection failed");
        }
    }
    
    private function sendError($message, $code = 500) {
        http_response_code($code);
        echo json_encode(['error' => $message]);
        exit;
    }
    
    // Submit feedback
    public function submitFeedback($category, $subject, $message, $is_anonymous = false) {
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $user_id = $is_anonymous ? null : ($_SESSION['user_id'] ?? null);
        
        $stmt = $this->conn->prepare("
            INSERT INTO feedback (user_id, category, subject, message, is_anonymous) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }
        
        $stmt->bind_param("isssi", $user_id, $category, $subject, $message, $is_anonymous);
        
        $result = $stmt->execute();
        
        if (!$result) {
            error_log("Execute failed: " . $stmt->error);
        }
        
        $stmt->close();
        return $result;
    }
    
    // Get feedback (admin only)
    public function getFeedback($status = null) {
        $sql = "SELECT f.*, u.username, u.full_name 
                FROM feedback f 
                LEFT JOIN users u ON f.user_id = u.id 
                WHERE 1=1";
        $params = [];
        $types = "";
        
        if ($status) {
            $sql .= " AND f.status = ?";
            $params[] = $status;
            $types .= "s";
        }
        
        $sql .= " ORDER BY f.created_at DESC";
        
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return [];
        }
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            error_log("Execute failed: " . $stmt->error);
            return [];
        }
        
        $result = $stmt->get_result();
        $feedback = [];
        
        while ($row = $result->fetch_assoc()) {
            $feedback[] = $row;
        }
        
        $stmt->close();
        return $feedback;
    }
}

// Handle API requests with try-catch
try {
    $feedbackAPI = new FeedbackAPI();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Get raw POST data
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            throw new Exception('Invalid JSON input');
        }
        
        if (isset($input['action']) && $input['action'] === 'submit') {
            // Validate required fields
            $required = ['category', 'subject', 'message'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            
            $result = $feedbackAPI->submitFeedback(
                $input['category'],
                $input['subject'],
                $input['message'],
                $input['is_anonymous'] ?? false
            );
            
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Feedback submitted successfully' : 'Failed to submit feedback'
            ]);
        } else {
            throw new Exception('Invalid action');
        }
    } else {
        throw new Exception('Method not allowed', 405);
    }
} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'error' => $e->getMessage(),
        'debug' => [
            'method' => $_SERVER['REQUEST_METHOD'],
            'has_post_data' => !empty(file_get_contents('php://input')),
            'session_status' => session_status()
        ]
    ]);
}
?>