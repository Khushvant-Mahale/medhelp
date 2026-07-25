<?php
/**
 * Quick Start Script for MedHelp Platform
 * This script helps you check if everything is set up correctly
 */

// Check PHP version
echo "🔍 MEDHELP PLATFORM SETUP CHECKER\n";
echo "=====================================\n\n";

// PHP Version Check
echo "1. PHP Version Check:\n";
if (version_compare(PHP_VERSION, '7.0.0', '>=')) {
    echo "   ✅ PHP " . PHP_VERSION . " (Compatible)\n";
} else {
    echo "   ❌ PHP " . PHP_VERSION . " (Requires PHP 7.0+)\n";
}

// Check required PHP extensions
echo "\n2. PHP Extensions Check:\n";
$required_extensions = ['mysqli', 'pdo_mysql', 'json', 'fileinfo'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "   ✅ $ext extension loaded\n";
    } else {
        echo "   ❌ $ext extension missing\n";
    }
}

// Check file permissions
echo "\n3. File Permissions Check:\n";
$folders = ['uploads'];
foreach ($folders as $folder) {
    if (is_dir($folder)) {
        if (is_writable($folder)) {
            echo "   ✅ $folder directory is writable\n";
        } else {
            echo "   ❌ $folder directory is not writable\n";
        }
    } else {
        echo "   ❌ $folder directory does not exist\n";
    }
}

// Check configuration file
echo "\n4. Configuration Check:\n";
if (file_exists('db_config.php')) {
    echo "   ✅ db_config.php exists\n";
    require_once 'db_config.php';
    
    // Test database connection
    echo "\n5. Database Connection Test:\n";
    try {
        $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
        $pdo = new PDO($dsn, $db_user, $db_pass);
        echo "   ✅ Database connection successful\n";
        
        // Check if tables exist
        echo "\n6. Database Tables Check:\n";
        $tables = ['donors', 'medicine_donations', 'ngos'];
        foreach ($tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                echo "   ✅ $table table exists\n";
            } else {
                echo "   ❌ $table table missing\n";
            }
        }
        
    } catch (PDOException $e) {
        echo "   ❌ Database connection failed: " . $e->getMessage() . "\n";
        echo "   💡 Make sure to:\n";
        echo "      - Create the database\n";
        echo "      - Update credentials in db_config.php\n";
        echo "      - Import database.sql file\n";
    }
} else {
    echo "   ❌ db_config.php not found\n";
}

// Provide next steps
echo "\n\n📋 NEXT STEPS:\n";
echo "================\n";
echo "1. Set up your database (see setup_instructions.txt)\n";
echo "2. Configure db_config.php with your database credentials\n";
echo "3. Access the platform at: http://localhost/medhelp/\n";
echo "4. Admin dashboard: http://localhost/medhelp/admin.php\n";
echo "\nFor detailed instructions, see setup_instructions.txt and README.md\n";

?>