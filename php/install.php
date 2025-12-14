<?php
require_once 'config.php';

function installDatabase() {
    $conn = getDBConnection();
    
    // Read SQL file
    $sqlFile = __DIR__ . '/../database/barangay_portal.sql';
    
    if (!file_exists($sqlFile)) {
        die("SQL file not found: " . $sqlFile);
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Execute SQL queries
    if ($conn->multi_query($sql)) {
        do {
            // Store first result set
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
        
        echo "Database installed successfully!";
    } else {
        echo "Error installing database: " . $conn->error;
    }
    
    $conn->close();
}

// Run installation if requested
if (isset($_GET['install']) && $_GET['install'] === 'true') {
    installDatabase();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Database</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4>Database Installation</h4>
                    </div>
                    <div class="card-body">
                        <p>Click the button below to install the database tables and sample data.</p>
                        <div class="alert alert-warning">
                            <strong>Warning:</strong> This will reset all existing data!
                        </div>
                        <a href="?install=true" class="btn btn-primary">Install Database</a>
                        <a href="../index.html" class="btn btn-secondary">Back to Home</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>