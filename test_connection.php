<?php
/**
 * Quick Connection Test
 * Test your database connection
 */

// Include the updated config
require_once 'db_config.php';

// Test connection
echo "Testing database connection...\n";
echo "Host: $host\n";
echo "Username: $username\n";
echo "Database: $database\n\n";

// Check if connection was successful
if (isset($conn) && $conn->connect_error === null) {
    echo "✅ SUCCESS: Database connection established!\n";
    echo "Server info: " . $conn->server_info . "\n";
    
    // Test a simple query
    $result = $conn->query("SELECT 1 as test");
    if ($result) {
        echo "✅ Query test passed!\n";
    } else {
        echo "❌ Query test failed: " . $conn->error . "\n";
    }
    
    $conn->close();
} else {
    echo "❌ FAILED: " . $conn->connect_error . "\n";
    echo "\nTroubleshooting:\n";
    echo "1. Check if MySQL is running on port 3307\n";
    echo "2. Verify XAMPP Control Panel shows green lights\n";
    echo "3. Try accessing phpMyAdmin: http://localhost/phpmyadmin\n";
}

?>