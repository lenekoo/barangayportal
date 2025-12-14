<?php
require_once 'config.php';

// Sample documents data
$documents = [
    ['id' => 1, 'title' => 'Barangay Clearance Form', 'category' => 'form', 'type' => 'Forms', 'date' => '2025-10-15', 'size' => '245 KB'],
    ['id' => 2, 'title' => 'Business Permit Application', 'category' => 'form', 'type' => 'Forms', 'date' => '2025-10-10', 'size' => '189 KB'],
    ['id' => 3, 'title' => 'Indigency Certificate Form', 'category' => 'form', 'type' => 'Forms', 'date' => '2025-10-05', 'size' => '156 KB'],
    ['id' => 4, 'title' => 'Annual Report 2024', 'category' => 'report', 'type' => 'Financial Reports', 'date' => '2025-01-15', 'size' => '2.3 MB'],
    ['id' => 5, 'title' => 'Q3 2025 Financial Report', 'category' => 'report', 'type' => 'Financial Reports', 'date' => '2025-10-15', 'size' => '1.8 MB'],
    ['id' => 6, 'title' => 'Infrastructure Budget Breakdown', 'category' => 'report', 'type' => 'Financial Reports', 'date' => '2025-10-10', 'size' => '1.5 MB'],
    ['id' => 7, 'title' => 'Resolution No. 2025-001', 'category' => 'resolution', 'type' => 'Resolutions', 'date' => '2025-09-20', 'size' => '890 KB'],
    ['id' => 8, 'title' => 'Resolution No. 2025-002', 'category' => 'resolution', 'type' => 'Resolutions', 'date' => '2025-09-15', 'size' => '750 KB'],
    ['id' => 9, 'title' => 'Annual Budget 2025', 'category' => 'report', 'type' => 'Financial Reports', 'date' => '2025-01-15', 'size' => '3.2 MB'],
    ['id' => 10, 'title' => 'Community Tax Certificate', 'category' => 'form', 'type' => 'Forms', 'date' => '2025-08-15', 'size' => '210 KB'],
    ['id' => 11, 'title' => 'Health Center Report', 'category' => 'report', 'type' => 'Financial Reports', 'date' => '2025-09-30', 'size' => '1.2 MB'],
    ['id' => 12, 'title' => 'Education Program Resolution', 'category' => 'resolution', 'type' => 'Resolutions', 'date' => '2025-08-10', 'size' => '680 KB']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Repository - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .header-section {
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }
        .document-item {
            border-left: 4px solid #2563eb;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .document-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .badge-form { background: linear-gradient(135deg, #3b82f6, #06b6d4); }
        .badge-report { background: linear-gradient(135deg, #10b981, #84cc16); }
        .badge-resolution { background: linear-gradient(135deg, #8b5cf6, #d946ef); }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-section">
        <div class="container">
            <a href="../index.html" class="btn btn-light mb-3">
                <i class="fas fa-arrow-left me-2"></i>Back to Home
            </a>
            <h1 class="display-4 fw-bold">Document Repository</h1>
            <p class="lead mb-0">Access barangay financial reports, resolutions, and project documents</p>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="container mb-4">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control" placeholder="Search documents...">
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex flex-wrap gap-2" id="filterButtons">
                    <button class="btn btn-outline-primary active" data-filter="all">All Documents</button>
                    <button class="btn btn-outline-primary" data-filter="report">Financial Reports</button>
                    <button class="btn btn-outline-primary" data-filter="resolution">Resolutions</button>
                    <button class="btn btn-outline-primary" data-filter="form">Forms</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Documents List -->
    <div class="container">
        <div id="documentsList">
            <?php foreach ($documents as $doc): ?>
            <div class="document-item bg-white mb-3 p-4" data-category="<?php echo $doc['category']; ?>">
                <div class="row align-items-center">
                    <div class="col-md-1 text-center">
                        <div class="bg-primary bg-opacity-10 p-3 rounded">
                            <i class="fas fa-file-alt text-primary fs-4"></i>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <h5 class="mb-1"><?php echo htmlspecialchars($doc['title']); ?></h5>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge badge-<?php echo $doc['category']; ?>"><?php echo $doc['type']; ?></span>
                            <span class="text-muted"><i class="far fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($doc['date'])); ?></span>
                            <span class="text-muted"><i class="far fa-file me-1"></i><?php echo $doc['size']; ?></span>
                        </div>
                        <p class="text-muted mb-0">
                            <?php 
                            if ($doc['category'] === 'report') {
                                echo 'Financial report containing detailed budget and expenditure information.';
                            } elseif ($doc['category'] === 'resolution') {
                                echo 'Official barangay resolution document.';
                            } else {
                                echo 'Official barangay form for various applications and certificates.';
                            }
                            ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="download.php?id=<?php echo $doc['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-download me-2"></i>Download
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div id="noResults" class="text-center py-5 d-none">
            <i class="fas fa-search fa-3x text-muted mb-3"></i>
            <h4>No documents found</h4>
            <p class="text-muted">Try different search terms or filters</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            filterDocuments();
        });

        // Filter buttons
        document.querySelectorAll('#filterButtons button').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('#filterButtons button').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                filterDocuments();
            });
        });

        function filterDocuments() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const activeFilter = document.querySelector('#filterButtons button.active').dataset.filter;
            const documents = document.querySelectorAll('.document-item');
            let visibleCount = 0;

            documents.forEach(doc => {
                const title = doc.querySelector('h5').textContent.toLowerCase();
                const category = doc.dataset.category;
                const matchesSearch = title.includes(searchTerm);
                const matchesFilter = activeFilter === 'all' || category === activeFilter;
                
                if (matchesSearch && matchesFilter) {
                    doc.style.display = 'block';
                    visibleCount++;
                } else {
                    doc.style.display = 'none';
                }
            });

            // Show/hide no results message
            document.getElementById('noResults').classList.toggle('d-none', visibleCount > 0);
        }

        // Initialize
        filterDocuments();
    </script>
</body>
</html>