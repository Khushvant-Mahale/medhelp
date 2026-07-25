<?php
/**
 * Web-based Database Setup for MedHelp Platform
 * Access this through your browser: http://localhost/medhelp/web_setup.php
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedHelp Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        .step { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #005a8b; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🗄️ MedHelp Database Setup</h1>
    
    <?php
    $host = 'localhost';
    $username = 'root';
    $password = '';
    $database = 'medhelp_db';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<div class='step'>";
        echo "<h2>Setting up database...</h2>";
        
        try {
            // Test connection
            $conn = new mysqli($host, $username, $password);
            
            if ($conn->connect_error) {
                throw new Exception("Connection failed: " . $conn->connect_error);
            }
            echo "<div class='success'>✅ Connected to MySQL successfully</div>";
            
            // Create database
            $sql = "CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
            if ($conn->query($sql) === TRUE) {
                echo "<div class='success'>✅ Database '$database' created/exists</div>";
            } else {
                echo "<div class='error'>❌ Error creating database: " . $conn->error . "</div>";
            }
            
            // Select database
            $conn->select_db($database);
            echo "<div class='success'>✅ Database '$database' selected</div>";
            
            // Import SQL file
            $sql_file = 'database.sql';
            if (file_exists($sql_file)) {
                echo "<div class='info'>📊 Importing database schema...</div>";
                
                $sql_content = file_get_contents($sql_file);
                $sql_commands = array_filter(array_map('trim', explode(';', $sql_content)));
                
                $success_count = 0;
                $error_count = 0;
                
                foreach ($sql_commands as $command) {
                    if (empty($command)) continue;
                    if (strpos($command, '--') === 0 || strpos($command, '/*') === 0) continue;
                    
                    if ($conn->query($command) === TRUE) {
                        $success_count++;
                    } else {
                        $error_count++;
                        echo "<div class='error'>⚠️  Warning: " . $conn->error . "</div>";
                    }
                }
                
                echo "<div class='success'>✅ Imported $success_count SQL commands</div>";
                if ($error_count > 0) {
                    echo "<div class='info'>⚠️  $error_count commands had warnings (usually existing tables)</div>";
                }
            }
            
            // Verify tables
            echo "<div class='info'>🔍 Verifying database structure...</div>";
            $result = $conn->query("SHOW TABLES");
            if ($result && $result->num_rows > 0) {
                echo "<div class='success'>✅ Created " . $result->num_rows . " tables:</div>";
                echo "<ul>";
                while ($row = $result->fetch_array()) {
                    echo "<li>" . $row[0] . "</li>";
                }
                echo "</ul>";
            }
            
            // Test NGO data
            $result = $conn->query("SELECT COUNT(*) as count FROM ngos");
            if ($result) {
                $count = $result->fetch_assoc()['count'];
                echo "<div class='success'>✅ NGOs table has $count sample records</div>";
            }
            
            echo "<div class='success' style='font-size: 18px; margin: 20px 0;'>🎉 Database setup completed successfully!</div>";
            echo "<div class='info'>🌐 You can now access your platform at:</div>";
            echo "<ul>";
            echo "<li><strong>Main site:</strong> <a href='http://localhost/medhelp/' target='_blank'>http://localhost/medhelp/</a></li>";
            echo "<li><strong>Admin dashboard:</strong> <a href='http://localhost/medhelp/admin.php' target='_blank'>http://localhost/medhelp/admin.php</a></li>";
            echo "</ul>";
            
            $conn->close();
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Setup failed: " . $e->getMessage() . "</div>";
            echo "<div class='info'>💡 Troubleshooting tips:</div>";
            echo "<ul>";
            echo "<li>Ensure XAMPP Apache and MySQL are running (green lights in XAMPP Control Panel)</li>";
            echo "<li>Check MySQL credentials - XAMPP default is username: root, password: (empty)</li>";
            echo "<li>Try accessing phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
            echo "<li>If you changed MySQL password, update the settings in this script</li>";
            echo "</ul>";
        }
        echo "</div>";
    }
    ?>
    
    <div class="step">
        <h2>📋 Setup Instructions</h2>
        <p>This script will automatically set up your MedHelp database. Make sure:</p>
        <ol>
            <li>✅ XAMPP Control Panel is open</li>
            <li>✅ Apache is running (green light)</li>
            <li>✅ MySQL is running (green light)</li>
            <li>✅ You can access <a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a></li>
        </ol>
    </div>
    
    <form method="POST">
        <button type="submit" style="font-size: 16px;">🚀 Start Database Setup</button>
    </form>
    
    <div class="step">
        <h2>🔧 Alternative: Manual Setup</h2>
        <p>If the automatic setup fails, you can set up manually:</p>
        <ol>
            <li>Go to <a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a></li>
            <li>Click "New" → Database name: <code>medhelp_db</code> → Create</li>
            <li>Select <code>medhelp_db</code> → Click "Import"</li>
            <li>Choose file: <code>C:\xampp\htdocs\medhelp\database.sql</code></li>
            <li>Click "Go"</li>
        </ol>
    </div>
    
    <div class="step">
        <h2>🌐 Access Your Platform</h2>
        <p>Once setup is complete, you can access:</p>
        <ul>
            <li><strong>Main donation site:</strong> <a href="http://localhost/medhelp/" target="_blank">http://localhost/medhelp/</a></li>
            <li><strong>Admin dashboard:</strong> <a href="http://localhost/medhelp/admin.php" target="_blank">http://localhost/medhelp/admin.php</a></li>
            <li><strong>Verification script:</strong> <a href="http://localhost/medhelp/verify_xampp_setup.php" target="_blank">http://localhost/medhelp/verify_xampp_setup.php</a></li>
        </ul>
    </div>
</body>
</html>