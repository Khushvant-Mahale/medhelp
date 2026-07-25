<?php
/**
 * Quick Fix for Database Connection Issues
 * Run this through your browser: http://localhost/medhelp/fix_connection.php
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Database Connection</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        .step { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #005a8b; }
        code { background: #f5f5f5; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>🔧 Fix Database Connection</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'];
        
        echo "<div class='step'>";
        echo "<h2>Applying fix: $action</h2>";
        
        switch ($action) {
            case 'create_db':
                createDatabase();
                break;
            case 'test_alternative':
                testAlternativeConnection();
                break;
            case 'create_config':
                createCustomConfig();
                break;
        }
        echo "</div>";
    }
    
    function createDatabase() {
        try {
            $conn = new mysqli('localhost', 'root', '');
            if ($conn->connect_error) {
                throw new Exception("Cannot connect to MySQL: " . $conn->connect_error);
            }
            
            // Create database
            $sql = "CREATE DATABASE IF NOT EXISTS medhelp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
            if ($conn->query($sql) === TRUE) {
                echo "<div class='success'>✅ Database 'medhelp_db' created successfully</div>";
            } else {
                echo "<div class='error'>❌ Error creating database: " . $conn->error . "</div>";
            }
            
            // Select database and create tables
            $conn->select_db('medhelp_db');
            
            // Read and execute SQL file
            if (file_exists('database.sql')) {
                $sql_content = file_get_contents('database.sql');
                $sql_commands = array_filter(array_map('trim', explode(';', $sql_content)));
                
                $success_count = 0;
                foreach ($sql_commands as $command) {
                    if (empty($command)) continue;
                    if (strpos($command, '--') === 0 || strpos($command, '/*') === 0) continue;
                    
                    if ($conn->query($command) === TRUE) {
                        $success_count++;
                    }
                }
                echo "<div class='success'>✅ Created $success_count database objects</div>";
            }
            
            $conn->close();
            echo "<div class='success'>🎉 Database setup complete!</div>";
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Failed: " . $e->getMessage() . "</div>";
        }
    }
    
    function testAlternativeConnection() {
        $alternatives = [
            ['host' => '127.0.0.1', 'user' => 'root', 'pass' => '', 'name' => 'medhelp_db'],
            ['host' => 'localhost', 'user' => 'root', 'pass' => 'root', 'name' => 'medhelp_db'],
            ['host' => '127.0.0.1', 'user' => 'root', 'pass' => 'root', 'name' => 'medhelp_db'],
        ];
        
        echo "<div class='info'>Testing alternative connection settings...</div>";
        
        foreach ($alternatives as $config) {
            echo "<div class='test-result'>";
            echo "Testing: {$config['user']}@{$config['host']} (password: '{$config['pass']}')... ";
            
            try {
                $conn = new mysqli($config['host'], $config['user'], $config['pass'], $config['name']);
                if ($conn->connect_error) {
                    echo "<span class='error'>❌ Failed: " . $conn->connect_error . "</span>";
                } else {
                    echo "<span class='success'>✅ SUCCESS!</span>";
                    echo "<br><strong>Working configuration:</strong><br>";
                    echo "Host: {$config['host']}<br>";
                    echo "Username: {$config['user']}<br>";
                    echo "Password: '{$config['pass']}'<br>";
                    echo "Database: {$config['name']}<br>";
                    
                    // Create working config file
                    $config_content = "<?php\n";
                    $config_content .= "// Database configuration - WORKING VERSION\n";
                    $config_content .= "\$host = '{$config['host']}';\n";
                    $config_content .= "\$username = '{$config['user']}';\n";
                    $config_content .= "\$password = '{$config['pass']}';\n";
                    $config_content .= "\$database = '{$config['name']}';\n";
                    $config_content .= "\n// Rest of config remains the same...\n";
                    $config_content .= "?>";
                    
                    file_put_contents('db_config_working.php', $config_content);
                    echo "<br><div class='success'>✅ Created db_config_working.php with working settings</div>";
                    echo "<div class='info'>💡 Replace your db_config.php with these settings</div>";
                    
                    $conn->close();
                    return;
                }
            } catch (Exception $e) {
                echo "<span class='error'>❌ Exception: " . $e->getMessage() . "</span>";
            }
            echo "</div>";
        }
        
        echo "<div class='error'>❌ No alternative connections worked</div>";
    }
    
    function createCustomConfig() {
        echo "<div class='info'>Creating custom configuration form...</div>";
        echo "<form method='POST' style='margin-top: 20px;'>";
        echo "<h3>Enter your MySQL settings:</h3>";
        echo "<label>Host: <input type='text' name='db_host' value='localhost' style='margin: 5px;'></label><br>";
        echo "<label>Username: <input type='text' name='db_user' value='root' style='margin: 5px;'></label><br>";
        echo "<label>Password: <input type='password' name='db_pass' style='margin: 5px;'></label><br>";
        echo "<label>Database: <input type='text' name='db_name' value='medhelp_db' style='margin: 5px;'></label><br>";
        echo "<button type='submit' name='action' value='save_custom'>Save Configuration</button>";
        echo "</form>";
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'save_custom') {
        $host = $_POST['db_host'];
        $user = $_POST['db_user'];
        $pass = $_POST['db_pass'];
        $name = $_POST['db_name'];
        
        try {
            $conn = new mysqli($host, $user, $pass, $name);
            if ($conn->connect_error) {
                echo "<div class='error'>❌ Connection test failed: " . $conn->connect_error . "</div>";
            } else {
                echo "<div class='success'>✅ Connection successful!</div>";
                
                // Create new config file
                $config_content = file_get_contents('db_config.php');
                $config_content = preg_replace('/\$host = \'.*?\';/', "\$host = '$host';", $config_content);
                $config_content = preg_replace('/\$username = \'.*?\';/', "\$username = '$user';", $config_content);
                $config_content = preg_replace('/\$password = \'.*?\';/', "\$password = '$pass';", $config_content);
                $config_content = preg_replace('/\$database = \'.*?\';/', "\$database = '$name';", $config_content);
                
                file_put_contents('db_config_custom.php', $config_content);
                echo "<div class='success'>✅ Created db_config_custom.php with your settings</div>";
                echo "<div class='info'>💡 Replace db_config.php with db_config_custom.php to use these settings</div>";
                
                $conn->close();
            }
        } catch (Exception $e) {
            echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
        }
    }
    ?>
    
    <div class="step">
        <h2>🎯 Quick Fixes</h2>
        <form method="POST">
            <button type="submit" name="action" value="create_db">🗄️ Create Database & Tables</button>
            <button type="submit" name="action" value="test_alternative">🔍 Test Alternative Connections</button>
            <button type="submit" name="action" value="create_config">⚙️ Create Custom Config</button>
        </form>
    </div>
    
    <div class="step">
        <h2>📋 Manual Steps</h2>
        <h3>Option 1: Use phpMyAdmin</h3>
        <ol>
            <li>Open <a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a></li>
            <li>Click "New" → Database name: <code>medhelp_db</code> → Create</li>
            <li>Select <code>medhelp_db</code> → Click "Import"</li>
            <li>Choose file: <code>C:\xampp\htdocs\medhelp\database.sql</code></li>
            <li>Click "Go"</li>
        </ol>
        
        <h3>Option 2: Check MySQL Password</h3>
        <ol>
            <li>In phpMyAdmin, go to "User accounts" tab</li>
            <li>Find root user, click "Edit privileges"</li>
            <li>Check if password is set or empty</li>
            <li>Update db_config.php with correct password</li>
        </ol>
    </div>
    
    <div class="step">
        <h2>🌐 Access Your Platform</h2>
        <p>Once connection is fixed:</p>
        <ul>
            <li><strong>Main site:</strong> <a href="http://localhost/medhelp/" target="_blank">http://localhost/medhelp/</a></li>
            <li><strong>Admin:</strong> <a href="http://localhost/medhelp/admin.php" target="_blank">http://localhost/medhelp/admin.php</a></li>
            <li><strong>Diagnostic:</strong> <a href="http://localhost/medhelp/diagnose_connection.php" target="_blank">http://localhost/medhelp/diagnose_connection.php</a></li>
        </ul>
    </div>
</body>
</html>