<?php
// Test database connection
require_once '../config/database.php';

try {
    $db = Database::getInstance();
    $info = $db->getConnectionInfo();
    echo "✅ Database connection successful!\n";
    echo "Driver: " . $info['driver'] . "\n";
    echo "Version: " . $info['version'] . "\n";
    echo "Database: " . $info['database'] . "\n";
    
    // Test a simple query
    $result = $db->fetch("SELECT COUNT(*) as total FROM users");
    echo "Total users in database: " . $result['total'] . "\n";
    
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
}
?>