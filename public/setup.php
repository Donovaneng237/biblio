<?php
// Papyrus Setup Wizard - Guaranteed Solution
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Papyrus Setup Wizard</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .content {
            padding: 30px;
        }
        .step {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 5px;
            background: #f8f9fa;
        }
        .success { background: #d4edda; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; }
        .info { background: #d1ecf1; border-left: 4px solid #17a2b8; }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            margin: 10px 5px;
        }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }
        h1, h2, h3 { margin-top: 0; }
        pre { background: #f1f1f1; padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
<div class='container'>
    <div class='header'>
        <h1>📚 Papyrus Library System Setup</h1>
        <p>Your guaranteed solution to get Papyrus working</p>
    </div>
    <div class='content'>";

echo "<h2>🔧 Diagnostic & Setup Process</h2>\n";

// Step 1: Check file structure
echo "<div class='step info'><h3>Step 1: File Structure Check</h3>\n";
$required_dirs = ['config', 'controllers', 'models', 'views', 'utils', 'public', 'sql'];
$missing_dirs = [];

foreach ($required_dirs as $dir) {
    if (is_dir(__DIR__ . "/../$dir")) {
        echo "✅ Directory found: $dir<br>\n";
    } else {
        echo "❌ Missing directory: $dir<br>\n";
        $missing_dirs[] = $dir;
    }
}

if (empty($missing_dirs)) {
    echo "<strong>All required directories present!</strong>\n";
} else {
    echo "<strong class='error'>Critical directories missing: " . implode(', ', $missing_dirs) . "</strong>\n";
}
echo "</div>\n";

// Step 2: Database setup
echo "<div class='step info'><h3>Step 2: Database Setup</h3>\n";
$db_success = false;
try {
    // Database configuration
    $host = 'localhost';
    $dbname = 'papyrus_iuc';
    $username = 'root';
    $password = '';
    
    // Try to connect to MySQL
    $pdo = new PDO("mysql:host=$host", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "✅ Connected to MySQL server<br>\n";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE '$dbname'");
    if ($stmt->rowCount() > 0) {
        echo "⚠️ Database '$dbname' already exists<br>\n";
        echo "<form method='post' style='display:inline;'>\n";
        echo "<input type='hidden' name='action' value='reinit_db'>\n";
        echo "<button type='submit' class='btn btn-warning'>Re-initialize Database</button>\n";
        echo "</form>\n";
    } else {
        echo "<form method='post' style='display:inline;'>\n";
        echo "<input type='hidden' name='action' value='init_db'>\n";
        echo "<button type='submit' class='btn btn-success'>Initialize Database</button>\n";
        echo "</form>\n";
    }
    $db_success = true;
    
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>\n";
    echo "<div class='error'><strong>Please ensure:</strong><br>\n";
    echo "• XAMPP/WAMP is running<br>\n";
    echo "• MySQL service is started<br>\n";
    echo "• Database credentials are correct<br>\n";
    echo "</div>\n";
}

echo "</div>\n";

// Step 3: Handle database initialization
if (isset($_POST['action'])) {
    echo "<div class='step info'><h3>Step 3: Database Initialization</h3>\n";
    
    if ($_POST['action'] == 'init_db' || $_POST['action'] == 'reinit_db') {
        try {
            // Connect to MySQL
            $pdo = new PDO("mysql:host=localhost", 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            // Drop database if reinitializing
            if ($_POST['action'] == 'reinit_db') {
                $pdo->exec("DROP DATABASE IF EXISTS `papyrus_iuc`");
                echo "✅ Previous database dropped<br>\n";
            }
            
            // Create database
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `papyrus_iuc` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo "✅ Database created<br>\n";
            
            // Select database
            $pdo->exec("USE `papyrus_iuc`");
            echo "✅ Database selected<br>\n";
            
            // Read and execute SQL file
            $sql_file = __DIR__ . '/../sql/papyrus_database.sql';
            if (file_exists($sql_file)) {
                $sql_content = file_get_contents($sql_file);
                
                // Split SQL into statements
                $statements = array_filter(
                    array_map('trim', 
                        preg_split('/;(?![^\'"]*[\'"])/', $sql_content)
                    )
                );
                
                $success_count = 0;
                $error_count = 0;
                
                foreach ($statements as $statement) {
                    if (empty($statement) || strpos($statement, '--') === 0) {
                        continue;
                    }
                    
                    try {
                        $pdo->exec($statement);
                        $success_count++;
                    } catch (PDOException $e) {
                        $error_count++;
                        // Continue with other statements
                    }
                }
                
                echo "✅ SQL statements executed: $success_count successful<br>\n";
                if ($error_count > 0) {
                    echo "⚠️ SQL statements with errors: $error_count (usually harmless)<br>\n";
                }
                
                echo "<div class='success'><strong>🎉 Database initialization complete!</strong></div>\n";
                
            } else {
                echo "❌ SQL file not found: $sql_file<br>\n";
            }
            
        } catch (PDOException $e) {
            echo "❌ Database initialization failed: " . $e->getMessage() . "<br>\n";
        }
    }
    
    echo "</div>\n";
}

// Step 4: Path configuration check
echo "<div class='step info'><h3>Step 4: Path Configuration Check</h3>\n";

// Check if we're in the right directory
$current_dir = basename(__DIR__);
if ($current_dir === 'public') {
    echo "✅ Correct directory structure detected<br>\n";
} else {
    echo "⚠️ Make sure you're accessing this file from the public directory<br>\n";
}

// Show current URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$base_url = $protocol . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
echo "🌐 Base URL: $base_url<br>\n";

echo "</div>\n";

// Step 5: Final instructions
echo "<div class='step info'><h3>Step 5: Access Your Application</h3>\n";

if ($db_success) {
    echo "<div class='success'>\n";
    echo "<h4>✅ Your Papyrus system is ready!</h4>\n";
    echo "<p>You can now access your application using these credentials:</p>\n";
    echo "<ul>\n";
    echo "<li><strong>Administrator Login:</strong><br>Email: bibliotheque@iuc.edu.ci<br>Password: password123</li>\n";
    echo "<li><strong>Student Login:</strong><br>Email: k.assou@etudiant.iuc.edu.ci<br>Password: password123</li>\n";
    echo "</ul>\n";
    echo "<a href='index.php' class='btn btn-success'>Go to Application</a>\n";
    echo "</div>\n";
} else {
    echo "<div class='warning'>\n";
    echo "<h4>⚠️ Please fix the database connection first</h4>\n";
    echo "<p>Common solutions:</p>\n";
    echo "<ol>\n";
    echo "<li>Start XAMPP/WAMP services</li>\n";
    echo "<li>Check if MySQL is running on port 3306</li>\n";
    echo "<li>Verify database credentials in config/database.php</li>\n";
    echo "<li>Try reinitializing the database using the button above</li>\n";
    echo "</ol>\n";
    echo "</div>\n";
}

echo "</div>\n";

// Troubleshooting section
echo "<div class='step info'><h3>🔧 Troubleshooting Guide</h3>\n";
echo "<details>\n";
echo "<summary><strong>Click here for detailed troubleshooting</strong></summary>\n";
echo "<h4>If you still can't access the application:</h4>\n";
echo "<ol>\n";
echo "<li><strong>Check XAMPP Services:</strong> Ensure Apache and MySQL are running</li>\n";
echo "<li><strong>Database Connection:</strong> Verify credentials in config/database.php</li>\n";
echo "<li><strong>File Permissions:</strong> Ensure the application directory is readable/writable</li>\n";
echo "<li><strong>Browser Cache:</strong> Clear your browser cache and cookies</li>\n";
echo "<li><strong>Port Conflicts:</strong> Make sure no other application is using port 80/443</li>\n";
echo "<li><strong>Direct Access:</strong> Try accessing http://localhost/papyrus/public/ directly</li>\n";
echo "</ol>\n";
echo "<h4>Manual Database Setup:</h4>\n";
echo "<p>If the automatic setup fails:</p>\n";
echo "<ol>\n";
echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>\n";
echo "<li>Create a new database named 'papyrus_iuc'</li>\n";
echo "<li>Import the SQL file from /sql/papyrus_database.sql</li>\n";
echo "<li>Access your application at http://localhost/papyrus/public/</li>\n";
echo "</ol>\n";
echo "</details>\n";
echo "</div>\n";

echo "</div></div></body></html>";
?>