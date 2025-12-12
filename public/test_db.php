<?php
// Test database connection
require_once __DIR__ . "/../config/database.php";

try {
    $db = Database::getInstance();
    echo "Database connection successful!\n";
    
    // Test a simple query
    $result = $db->fetch("SELECT 1 as test");
    if ($result) {
        echo "Database query test successful!\n";
        print_r($result);
    } else {
        echo "Database query test failed.\n";
    }
} catch (Exception $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
}
?>