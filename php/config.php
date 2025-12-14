<?php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'barangay_portal'); 

error_reporting(E_ALL);
ini_set('display_errors', 1);

function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        error_log("Database connection failed: " . $conn->connect_error);
        die("Database connection failed. Please check your configuration.");
    }
    
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function initializeDatabase() {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    if ($conn->query($sql) === FALSE) {
        die("Error creating database: " . $conn->error);
    }
    
    $conn->close();
}

function initializeTables() {
    $conn = getDBConnection();
    
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'resident') DEFAULT 'resident',
        full_name VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) === FALSE) {
        die("Error creating users table: " . $conn->error);
    }
    
    // Create other tables
    $tables = [
        "CREATE TABLE IF NOT EXISTS projects (
            id INT PRIMARY KEY AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            category ENUM('infrastructure', 'health', 'education', 'livelihood', 'other') NOT NULL,
            budget DECIMAL(15,2) NOT NULL,
            start_date DATE,
            end_date DATE,
            status ENUM('planned', 'ongoing', 'completed', 'cancelled') DEFAULT 'planned',
            progress INT DEFAULT 0,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS feedback (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NULL,
            category ENUM('suggestion', 'concern', 'complaint', 'irregularity', 'other') NOT NULL,
            subject VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            is_anonymous BOOLEAN DEFAULT FALSE,
            status ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS documents (
            id INT PRIMARY KEY AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            category ENUM('financial_reports', 'resolutions', 'forms', 'other') NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_size VARCHAR(20),
            uploaded_by INT,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS budget_categories (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS budgets (
            id INT PRIMARY KEY AUTO_INCREMENT,
            category_id INT,
            year YEAR NOT NULL,
            allocated_amount DECIMAL(15,2) NOT NULL,
            utilized_amount DECIMAL(15,2) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS location_photos (
            id INT PRIMARY KEY AUTO_INCREMENT,
            location_name VARCHAR(255) NOT NULL,
            description TEXT,
            latitude DECIMAL(10,8),
            longitude DECIMAL(11,8),
            photo_url VARCHAR(500) NOT NULL,
            uploaded_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    ];
    
    foreach ($tables as $table_sql) {
        if ($conn->query($table_sql) === FALSE) {
            echo "Error creating table: " . $conn->error . "<br>";
        }
    }
    
    // Create admin user if doesn't exist
    $result = $conn->query("SELECT id FROM users WHERE username = 'admin'");
    if ($result->num_rows == 0) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, email, password, full_name, role) 
                VALUES ('admin', 'admin@barangay.gov.ph', '$hashed_password', 'System Administrator', 'admin')";
        $conn->query($sql);
    }
    
    // Add sample budget categories and data
    $conn->query("INSERT IGNORE INTO budget_categories (id, name, description) VALUES 
        (1, 'Infrastructure', 'Roads, buildings, and public facilities'),
        (2, 'Health Services', 'Healthcare programs and medical supplies'),
        (3, 'Education', 'Scholarships and educational programs'),
        (4, 'Livelihood', 'Employment and income-generating projects'),
        (5, 'Social Services', 'Assistance programs for residents'),
        (6, 'Administrative', 'Office operations and personnel')");
    
    $conn->query("INSERT IGNORE INTO budgets (category_id, year, allocated_amount, utilized_amount) VALUES
        (1, 2025, 1500000.00, 850000.00),
        (2, 2025, 800000.00, 320000.00),
        (3, 2025, 600000.00, 280000.00),
        (4, 2025, 700000.00, 350000.00),
        (5, 2025, 1000000.00, 450000.00),
        (6, 2025, 1180000.00, 900000.00)");
    
    // Add sample projects
    $result = $conn->query("SELECT COUNT(*) as count FROM projects");
    if ($result->fetch_assoc()['count'] == 0) {
        $conn->query("INSERT INTO projects (title, description, category, budget, start_date, end_date, status, progress) VALUES
            ('Barangay Health Center Renovation', 'Upgrading facilities and equipment at the local health center', 'infrastructure', 850000.00, '2025-01-15', '2025-12-15', 'ongoing', 65),
            ('Computer Literacy Program', 'Basic computer skills training for youth and seniors', 'education', 320000.00, '2025-03-01', '2025-08-01', 'completed', 100),
            ('Nutrition Supplement Program', 'Nutritional supplements for children', 'health', 280000.00, '2025-06-01', '2025-11-30', 'ongoing', 40)");
    }
    
    $conn->close();
}

// Initialize database and tables
initializeDatabase();
initializeTables();
?>