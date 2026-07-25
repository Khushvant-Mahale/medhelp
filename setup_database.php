<?php
/**
 * Database Setup Script for MedHelp Platform
 * Run this to create and populate the database
 */

echo "🗄️ MEDHELP DATABASE SETUP\n";
echo "==========================\n\n";

// Database connection settings for setup
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'medhelp_db';

try {
    // Connect to MySQL server (without selecting database)
    $conn = new mysqli($host, $username, $password);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "✅ Connected to MySQL server successfully\n";
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
    if ($conn->query($sql) === TRUE) {
        echo "✅ Database '$database' created/exists\n";
    } else {
        echo "❌ Error creating database: " . $conn->error . "\n";
    }
    
    // Select the database
    $conn->select_db($database);
    echo "✅ Database '$database' selected\n";
    
    // Read and execute SQL from database.sql file
    $sql_file = 'database.sql';
    if (file_exists($sql_file)) {
        echo "📊 Importing database schema...\n";
        
        // Read SQL file
        $sql_content = file_get_contents($sql_file);
        
        // Split SQL commands by semicolon
        $sql_commands = array_filter(array_map('trim', explode(';', $sql_content)));
        
        $success_count = 0;
        $error_count = 0;
        
        foreach ($sql_commands as $command) {
            if (empty($command)) continue;
            
            // Skip comments and empty lines
            if (strpos($command, '--') === 0 || strpos($command, '/*') === 0) continue;
            
            if ($conn->query($command) === TRUE) {
                $success_count++;
            } else {
                $error_count++;
                echo "⚠️  Warning: " . $conn->error . "\n";
            }
        }
        
        echo "✅ Imported $success_count SQL commands\n";
        if ($error_count > 0) {
            echo "⚠️  $error_count commands had warnings (usually due to existing tables)\n";
        }
        
    } else {
        echo "❌ database.sql file not found\n";
    }
    
    // Verify tables were created
    echo "\n🔍 Verifying database structure...\n";
    $result = $conn->query("SHOW TABLES");
    if ($result && $result->num_rows > 0) {
        echo "✅ Created " . $result->num_rows . " tables:\n";
        while ($row = $result->fetch_array()) {
            echo "   - " . $row[0] . "\n";
        }
    } else {
        echo "❌ No tables found\n";
    }
    
    // Test data insertion
    echo "\n🧪 Testing database functionality...\n";
    
    // Check if NGOs table has data
    $result = $conn->query("SELECT COUNT(*) as count FROM ngos");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "✅ NGOs table has $count sample records\n";
    }
    
    echo "\n🎉 Database setup completed successfully!\n";
    echo "\n🌐 You can now access your platform at:\n";
    echo "   Main site: http://localhost/medhelp/\n";
    echo "   Admin: http://localhost/medhelp/admin.php\n";
    echo "   phpMyAdmin: http://localhost/phpmyadmin\n";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "❌ Setup failed: " . $e->getMessage() . "\n";
    echo "\n💡 Troubleshooting:\n";
    echo "   1. Ensure XAMPP Apache and MySQL are running\n";
    echo "   2. Check MySQL credentials (default: root, no password)\n";
    echo "   3. Verify database.sql file exists in current directory\n";
    echo "   4. Try accessing phpMyAdmin: http://localhost/phpmyadmin\n";
}

?>