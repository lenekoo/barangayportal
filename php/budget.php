<?php
require_once 'config.php';

header('Content-Type: application/json');

class BudgetAPI {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    // Get all budget data
    public function getBudgetData($year = 2025) {
        $stmt = $this->conn->prepare("
            SELECT bc.name, b.allocated_amount, b.utilized_amount 
            FROM budgets b 
            JOIN budget_categories bc ON b.category_id = bc.id 
            WHERE b.year = ?
        ");
        $stmt->bind_param("i", $year);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $budgetData = [];
        $totalAllocated = 0;
        $totalUtilized = 0;
        
        while ($row = $result->fetch_assoc()) {
            $budgetData[] = $row;
            $totalAllocated += $row['allocated_amount'];
            $totalUtilized += $row['utilized_amount'];
        }
        
        return [
            'categories' => $budgetData,
            'total_allocated' => $totalAllocated,
            'total_utilized' => $totalUtilized,
            'remaining' => $totalAllocated - $totalUtilized
        ];
    }
    
    // Add new budget
    public function addBudget($category_id, $year, $allocated_amount) {
        $stmt = $this->conn->prepare("INSERT INTO budgets (category_id, year, allocated_amount) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $category_id, $year, $allocated_amount);
        return $stmt->execute();
    }
}

$budgetAPI = new BudgetAPI();

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $year = isset($_GET['year']) ? intval($_GET['year']) : 2025;
    echo json_encode($budgetAPI->getBudgetData($year));
}
?>