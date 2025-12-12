<?php
/**
 * Quick Admin Password Reset Script
 * Directly resets the admin password without any verification
 */

// Include necessary files
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/Security.php';
require_once __DIR__ . '/models/User.php';

// Start session
session_start();

// Check if this is a POST request with new password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['password'] ?? '';
    
    if (!empty($newPassword)) {
        try {
            // Create database and user instances
            $db = Database::getInstance();
            $userModel = new User();
            
            // Find the admin user (assuming email is admin@iuc.edu.ci)
            $admin = $db->fetch("SELECT id FROM users WHERE email = ? AND role = 'admin' LIMIT 1", ['bibliotheque@iuc.edu.ci']);
            
            if ($admin) {
                // Update the password directly with a direct database query to bypass validation
                $hashedPassword = Security::hashPassword($newPassword);
                $sql = "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
                $result = $db->update($sql, [$hashedPassword, $admin['id']]) > 0;
                
                if ($result) {
                    // Return success in the same format as the User model
                    $result = ['success' => true];
                } else {
                    $result = ['success' => false, 'error' => 'Failed to update password'];
                }
                
                if ($result['success']) {
                    echo "<h2 style='color: green;'>✅ Admin password reset successfully!</h2>";
                    echo "<p>You can now log in with the new password.</p>";
                    echo "<a href='../public/index.php?page=login'>Go to Login Page</a>";
                    exit;
                } else {
                    echo "<h2 style='color: red;'>❌ Error: " . htmlspecialchars($result['error'] ?? 'Unknown error') . "</h2>";
                }
            } else {
                echo "<h2 style='color: red;'>❌ Admin user not found!</h2>";
            }
        } catch (Exception $e) {
            echo "<h2 style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h2>";
        }
    } else {
        echo "<h2 style='color: red;'>❌ Please enter a password!</h2>";
    }
}

// Display the simple form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Admin Password Reset</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        button {
            width: 100%;
            padding: 12px;
            background-color: #007cba;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background-color: #005a87;
        }
        .warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>⚡ Quick Admin Password Reset</h1>
        
        <div class="warning">
            <strong>⚠️ Warning:</strong> This tool bypasses all security checks and directly resets the admin password.
            Use only in development or emergency situations.
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label for="password">New Admin Password:</label>
                <input type="password" id="password" name="password" required placeholder="Enter new password">
            </div>
            
            <button type="submit">Reset Admin Password Now</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            <a href="../public/index.php?page=login">← Back to Login</a>
        </p>
    </div>
</body>
</html>