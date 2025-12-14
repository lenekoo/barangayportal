        <?php
        require_once 'config.php';

        header('Content-Type: application/json');

        class FeedbackAPI {
            private $conn;
            
            public function __construct() {
                $this->conn = getDBConnection();
            }
            
            // Submit feedback
            public function submitFeedback($category, $subject, $message, $is_anonymous = false) {
                $user_id = $is_anonymous ? null : ($_SESSION['user_id'] ?? null);
                
                $stmt = $this->conn->prepare("
                    INSERT INTO feedback (user_id, category, subject, message, is_anonymous) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("isssi", $user_id, $category, $subject, $message, $is_anonymous);
                
                return $stmt->execute();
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
                
                if (!empty($params)) {
                    $stmt->bind_param($types, ...$params);
                }
                
                $stmt->execute();
                $result = $stmt->get_result();
                
                $feedback = [];
                while ($row = $result->fetch_assoc()) {
                    $feedback[] = $row;
                }
                
                return $feedback;
            }
        }

        $feedbackAPI = new FeedbackAPI();

        // Handle API requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (isset($input['action']) && $input['action'] === 'submit') {
                $result = $feedbackAPI->submitFeedback(
                    $input['category'],
                    $input['subject'],
                    $input['message'],
                    $input['is_anonymous'] ?? false
                );
                
                echo json_encode(['success' => $result]);
            }
        }
        ?>