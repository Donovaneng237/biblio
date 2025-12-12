<?php
// Simple test to verify the setup
echo "<h1>Papyrus Setup Test</h1>";

// Test 1: Check if required files exist
echo "<h2>File Structure Check</h2>";
$required_files = [
    '../config/database.php',
    '../controllers/AuthController.php',
    '../models/User.php',
    '../utils/Session.php'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "✅ Found: $file<br>";
    } else {
        echo "❌ Missing: $file<br>";
    }
}

// Test 2: Check database connection
echo "<h2>Database Connection Test</h2>";
try {
    require_once '../config/database.php';
    $db = Database::getInstance();
    echo "✅ Database connection successful<br>";
    
    // Test a simple query
    $result = $db->fetch("SELECT 1 as test");
    if ($result && $result['test'] === 1) {
        echo "✅ Database query successful<br>";
    } else {
        echo "❌ Database query failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
}

echo "<h2>Next Steps</h2>";
echo "<p>If all tests above show ✅, your setup is working correctly!</p>";
echo "<p><a href='../install.php'>Click here to initialize the database</a></p>";
echo "<p><a href='index.php'>Click here to access the application</a></p>";
?>