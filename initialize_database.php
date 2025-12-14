<?php
// initialize_database.php
require_once 'config.php';

function initializeDatabase($conn) {
    // Create users table
    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create budget_categories table
    $conn->query("CREATE TABLE IF NOT EXISTS budget_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_name VARCHAR(255) NOT NULL,
        allocated_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        spent_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        fiscal_year INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create projects table
    $conn->query("CREATE TABLE IF NOT EXISTS projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        budget DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        spent DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        status ENUM('planned', 'ongoing', 'completed', 'cancelled') DEFAULT 'planned',
        start_date DATE,
        end_date DATE,
        location VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create documents table
    $conn->query("CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        file_path VARCHAR(500) NOT NULL,
        file_size INT NOT NULL,
        file_type VARCHAR(100) NOT NULL,
        category ENUM('financial', 'reports', 'forms', 'resolutions', 'other') DEFAULT 'other',
        uploaded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create location_photos table
    $conn->query("CREATE TABLE IF NOT EXISTS location_photos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        location_name VARCHAR(255) NOT NULL,
        description TEXT,
        latitude DECIMAL(10,8),
        longitude DECIMAL(11,8),
        photo_url VARCHAR(500) NOT NULL,
        uploaded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create default admin user if not exists
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
    $row = $result->fetch_assoc();
    if ($row['count'] == 0) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, email, password, role) VALUES ('admin', 'admin@barangay.gov', '$password', 'admin')");
    }

    // Insert sample budget categories
    $result = $conn->query("SELECT COUNT(*) as count FROM budget_categories");
    $row = $result->fetch_assoc();
    if ($row['count'] == 0) {
        $sample_budgets = [
            ['Infrastructure', 500000, 2025],
            ['Health Services', 300000, 2025],
            ['Education', 200000, 2025],
            ['Social Services', 250000, 2025]
        ];
        
        $stmt = $conn->prepare("INSERT INTO budget_categories (category_name, allocated_amount, fiscal_year) VALUES (?, ?, ?)");
        foreach ($sample_budgets as $data) {
            $stmt->bind_param("sdi", $data[0], $data[1], $data[2]);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Insert sample projects
    $result = $conn->query("SELECT COUNT(*) as count FROM projects");
    $row = $result->fetch_assoc();
    if ($row['count'] == 0) {
        $sample_projects = [
            ['Barangay Health Center Renovation', 'Upgrading facilities and equipment at the local health center', 850000, 0, 'ongoing', '2025-01-15', '2025-12-15', 'Main Barangay Compound'],
            ['Computer Literacy Program', 'Basic computer skills training for youth and seniors', 320000, 0, 'completed', '2025-03-01', '2025-08-01', 'Barangay Hall Computer Lab'],
            ['Nutrition Supplement Program', 'Nutritional supplements for children', 280000, 0, 'ongoing', '2025-06-01', '2025-11-30', 'Various Barangay Centers']
        ];
        
        $stmt = $conn->prepare("INSERT INTO projects (title, description, budget, spent, status, start_date, end_date, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sample_projects as $data) {
            $stmt->bind_param("ssddssss", $data[0], $data[1], $data[2], $data[3], $data[4], $data[5], $data[6], $data[7]);
            $stmt->execute();
        }
        $stmt->close();
    }

    echo "Database initialized successfully!";
}

// Run initialization
$conn = getDBConnection();
initializeDatabase($conn);
$conn->close();
?>