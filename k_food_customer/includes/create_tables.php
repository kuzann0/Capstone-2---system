<?php
require_once __DIR__ . '/../config.php';

// Create user_activity_log table
function createUserActivityLogTable($conn) {
    $createTableSQL = "CREATE TABLE IF NOT EXISTS user_activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        activity_type VARCHAR(50) NOT NULL,
        activity_details TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    try {
        $conn->query($createTableSQL);
        return true;
    } catch (Exception $e) {
        error_log("Failed to create user_activity_log table: " . $e->getMessage());
        return false;
    }
}

// Create the tables if they don't exist
createUserActivityLogTable($conn);
?>
