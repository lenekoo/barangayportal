<?php
require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$conn = getDBConnection();

// Create tables if they don't exist
$tables = [
    "CREATE TABLE IF NOT EXISTS projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        budget DECIMAL(15,2) NOT NULL DEFAULT 0,
        spent DECIMAL(15,2) NOT NULL DEFAULT 0,
        status ENUM('planned', 'ongoing', 'completed', 'cancelled') DEFAULT 'planned',
        start_date DATE,
        end_date DATE,
        location VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS budget_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_name VARCHAR(100) NOT NULL,
        allocated_amount DECIMAL(15,2) NOT NULL,
        spent_amount DECIMAL(15,2) DEFAULT 0,
        fiscal_year YEAR NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        file_path VARCHAR(500) NOT NULL,
        file_size INT,
        file_type VARCHAR(50),
        category ENUM('financial', 'reports', 'forms', 'resolutions', 'other') DEFAULT 'other',
        uploaded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS location_photos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        location_name VARCHAR(255) NOT NULL,
        description TEXT,
        latitude DECIMAL(10,8),
        longitude DECIMAL(11,8),
        photo_url VARCHAR(500) NOT NULL,
        uploaded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        category ENUM('suggestion', 'concern', 'complaint', 'irregularity', 'other') DEFAULT 'other',
        is_anonymous BOOLEAN DEFAULT FALSE,
        status ENUM('pending', 'reviewed', 'resolved', 'closed') DEFAULT 'pending',
        admin_notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

echo "<h3>Setting up database tables...</h3>";

foreach ($tables as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Table created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating table: " . $conn->error . "</p>";
    }
}

// Insert sample data
echo "<h3>Inserting sample data...</h3>";

// Sample projects
$sample_projects = [
    "INSERT INTO projects (title, description, budget, spent, status, start_date, end_date, location) VALUES 
    ('Barangay Health Center Renovation', 'Upgrading facilities and equipment at the local health center', 850000, 550000, 'ongoing', '2025-01-15', '2025-12-31', 'Barangay Health Center'),
    ('Computer Literacy Program', 'Providing basic computer skills training to out-of-school youth', 320000, 320000, 'completed', '2025-02-01', '2025-08-30', 'Barangay Hall'),
    ('Nutrition Supplement Program', 'Providing nutritional supplements to malnourished children', 280000, 112000, 'ongoing', '2025-03-01', '2025-11-30', 'Various Sitios')"
];

// Sample budget categories
$sample_budget = [
    "INSERT INTO budget_categories (category_name, allocated_amount, spent_amount, fiscal_year) VALUES 
    ('Infrastructure', 1500000, 850000, 2025),
    ('Health Services', 800000, 432000, 2025),
    ('Education', 600000, 320000, 2025),
    ('Livelihood', 700000, 250000, 2025),
    ('Social Services', 1000000, 450000, 2025),
    ('Administrative', 1180000, 300000, 2025)"
];

// Insert sample projects
foreach ($sample_projects as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Sample projects inserted</p>";
    } else {
        echo "<p style='color: red;'>✗ Error inserting projects: " . $conn->error . "</p>";
    }
}

// Insert sample budget
foreach ($sample_budget as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Sample budget inserted</p>";
    } else {
        echo "<p style='color: red;'>✗ Error inserting budget: " . $conn->error . "</p>";
    }
}

echo "<h3>Setup complete!</h3>";
echo "<a href='dashboard.php' class='btn btn-primary'>Go to Dashboard</a>";

$conn->close();
?>