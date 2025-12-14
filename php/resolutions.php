<?php
require_once 'config.php';

$resolutions = [
    ['id' => 1, 'number' => '2025-001', 'title' => 'Approval of Annual Budget 2025', 'date' => '2025-01-10', 'size' => '890 KB'],
    ['id' => 2, 'number' => '2025-002', 'title' => 'Infrastructure Development Plan', 'date' => '2025-01-15', 'size' => '750 KB'],
    ['id' => 3, 'number' => '2025-003', 'title' => 'Health Center Renovation Project', 'date' => '2025-02-20', 'size' => '680 KB'],
    ['id' => 4, 'number' => '2025-004', 'title' => 'Education Program Implementation', 'date' => '2025-03-05', 'size' => '720 KB'],
    ['id' => 5, 'number' => '2025-005', 'title' => 'Social Services Allocation', 'date' => '2025-04-10', 'size' => '650 KB'],
    ['id' => 6, 'number' => '2025-006', 'title' => 'Environmental Protection Measures', 'date' => '2025-05-15', 'size' => '710 KB']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resolutions - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .header-section {
            background: linear-gradient(135deg, #8b5cf6, #d946ef);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }
        .resolution-card {
            border-left: 4px solid #8b5cf6;
            transition: transform 0.3s;
        }
        .resolution-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-section">
        <div class="container">
            <a href="../index.html#documents" class="btn btn-light mb-3">
                <i class="fas fa-arrow-left me-2"></i>Back to Documents
            </a>
            <h1 class="display-4 fw-bold">Barangay Resolutions</h1>
            <p class="lead mb-0">Official resolutions and legislative documents</p>
        </div>
    </div>

    <!-- Resolutions List -->
    <div class="container">
        <div class="row g-4">
            <?php foreach ($resolutions as $resolution): ?>
            <div class="col-md-6">
                <div class="card resolution-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge bg-purple">Resolution No. <?php echo $resolution['number']; ?></span>
                            <span class="text-muted"><?php echo $resolution['size']; ?></span>
                        </div>
                        <h5 class="card-title"><?php echo htmlspecialchars($resolution['title']); ?></h5>
                        <p class="text-muted mb-3">
                            <i class="far fa-calendar me-1"></i>
                            <?php echo date('F d, Y', strtotime($resolution['date'])); ?>
                        </p>
                        <a href="download.php?id=<?php echo $resolution['id']; ?>" class="btn btn-outline-purple w-100">
                            <i class="fas fa-download me-2"></i>Download Resolution
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <style>
        .bg-purple { background: linear-gradient(135deg, #8b5cf6, #d946ef); }
        .btn-outline-purple { 
            border-color: #8b5cf6; 
            color: #8b5cf6;
        }
        .btn-outline-purple:hover {
            background: #8b5cf6;
            color: white;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>