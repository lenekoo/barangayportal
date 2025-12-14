<?php
require_once 'config.php';

$reports = [
    ['id' => 1, 'title' => 'Q3 2025 Financial Report', 'quarter' => 'Q3 2025', 'date' => '2025-10-15', 'size' => '1.8 MB'],
    ['id' => 2, 'title' => 'Annual Report 2024', 'quarter' => 'Annual 2024', 'date' => '2025-01-15', 'size' => '2.3 MB'],
    ['id' => 3, 'title' => 'Infrastructure Budget Breakdown', 'quarter' => 'Q4 2025', 'date' => '2025-10-10', 'size' => '1.5 MB'],
    ['id' => 4, 'title' => 'Annual Budget 2025', 'quarter' => 'Annual 2025', 'date' => '2025-01-15', 'size' => '3.2 MB'],
    ['id' => 5, 'title' => 'Q2 2025 Financial Report', 'quarter' => 'Q2 2025', 'date' => '2025-07-15', 'size' => '1.6 MB'],
    ['id' => 6, 'title' => 'Health Center Report', 'quarter' => 'Q3 2025', 'date' => '2025-09-30', 'size' => '1.2 MB'],
    ['id' => 7, 'title' => 'Education Program Budget', 'quarter' => 'Q1 2025', 'date' => '2025-04-15', 'size' => '980 KB'],
    ['id' => 8, 'title' => 'Social Services Allocation', 'quarter' => 'Q2 2025', 'date' => '2025-07-20', 'size' => '1.1 MB']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Reports - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .header-section {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }
        .report-card {
            border-left: 4px solid #10b981;
            transition: transform 0.3s;
        }
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-section">
        <div class="container">
            <a href="../index.html#budget" class="btn btn-light mb-3">
                <i class="fas fa-arrow-left me-2"></i>Back to Budget
            </a>
            <h1 class="display-4 fw-bold">Financial Reports</h1>
            <p class="lead mb-0">Access detailed financial reports and budget allocations</p>
        </div>
    </div>

    <!-- Reports Grid -->
    <div class="container">
        <div class="row g-4">
            <?php foreach ($reports as $report): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card report-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge bg-success"><?php echo $report['quarter']; ?></span>
                            <span class="text-muted"><?php echo $report['size']; ?></span>
                        </div>
                        <h5 class="card-title"><?php echo htmlspecialchars($report['title']); ?></h5>
                        <p class="text-muted">
                            <i class="far fa-calendar me-1"></i>
                            <?php echo date('M d, Y', strtotime($report['date'])); ?>
                        </p>
                        <a href="download.php?id=<?php echo $report['id']; ?>" class="btn btn-outline-success w-100">
                            <i class="fas fa-download me-2"></i>Download Report
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>