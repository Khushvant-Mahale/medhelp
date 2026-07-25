<?php
/**
 * Database Connection Diagnostic Tool
 * Access this through: http://localhost/medhelp/diagnose_connection.php
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Diagnostic</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .step { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #005a8b; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
        .test-result { margin: 10px 0; padding: 10px; border-left: 4px solid #ddd; }
    </style>
</head>
<body>
    <h1>🔍 Database Connection Diagnostic Tool</h1>
    
    <div class="step">
        <h2>📊 Current Status</h2>
        <?php
        $tests = [];
        
        // Test 1: Check if MySQL is running
        echo "<h3>Test 1: MySQL Service Status</h3>";
        $connection = @fsockopen('localhost', 3306, $errno, $errstr, 5);
        if ($connection) {
            echo "<div class='success'>✅ MySQL is running on port 3306</div>";
            fclose($connection);
            $tests['mysql_running'] = true;
        } else {
            echo "<div class='error'>❌ MySQL is not running or not accessible on port 3306</div>";
            echo "<div class='info'>💡 Start MySQL in XAMPP Control Panel</div>";
            $tests['mysql_running'] = false;
        }
        
        // Test 2: Try different connection methods
        echo "<h3>Test 2: Connection Attempts</h3>";
        
        // Standard connection
        echo "<div class='test-result'><strong>Standard Connection:</strong><br>";
        try {
            $conn1 = new mysqli('localhost', 'root', '', 'medhelp_db');
            if ($conn1->connect_error) {
                echo "<span class='error'>❌ Failed: " . $conn1->connect_error . "</span>";
                $tests['standard_conn'] = false;
            } else {
                echo "<span class='success'>✅ Connected successfully!</span>";
                $tests['standard_conn'] = true;
                $conn1->close();
            }
        } catch (Exception $e) {
            echo "<span class='error'>❌ Exception: " . $e->getMessage() . "</span>";
            $tests['standard_conn'] = false;
        }
        echo "</div>";
        
        // Connection without database
        echo "<div class='test-result'><strong>Connection without database:</strong><br>";
        try {
            $conn2 = new mysqli('localhost', 'root', '');
            if ($conn2->connect_error) {
                echo "<span class='error'>❌ Failed: " . $conn2->connect_error . "</span>";
                $tests['no_db_conn'] = false;
            } else {
                echo "<span class='success'>✅ Connected successfully!</span>";
                $tests['no_db_conn'] = true;
                $conn2->close();
            }
        } catch (Exception $e) {
            echo "<span class='error'>❌ Exception: " . $e->getMessage() . "</span>";
            $tests['no_db_conn'] = false;
        }
        echo "</div>";
        
        // Test 3: Check common issues
        echo "<h3>Test 3: Common Issues Check</h3>";
        
        // Check if database exists
        if ($tests['no_db_conn']) {
            $conn = new mysqli('localhost', 'root', '');
            $result = $conn->query("SHOW DATABASES LIKE 'medhelp_db'");
            if ($result && $result->num_rows > 0) {
                echo "<div class='success'>✅ Database 'medhelp_db' exists</div>";
                $tests['database_exists'] = true;
            } else {
                echo "<div class='error'>❌ Database 'medhelp_db' does not exist</div>";
                $tests['database_exists'] = false;
            }
            $conn->close();
        }
        
        // Check MySQL users
        if ($tests['no_db_conn']) {
            $conn = new mysqli('localhost', 'root', '');
            $result = $conn->query("SELECT user, host FROM mysql.user WHERE user = 'root'");
            if ($result && $result->num_rows > 0) {
                echo "<div class='success'>✅ MySQL 'root' user exists</div>";
                $users = [];
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row['user'] . "@" . $row['host'];
                }
                echo "<div class='info'>Available root accounts: " . implode(", ", $users) . "</div>";
            }
            $conn->close();
        }
        
        // Check password requirements
        if (!$tests['standard_conn'] && $tests['no_db_conn']) {
            echo "<div class='error'>❌ Password authentication issue detected</div>";
            echo "<div class='info'>💡 XAMPP MySQL might require a password for root user</div>";
        }
        
        // Summary and solutions
        echo "<h3>📋 Summary & Solutions</h3>";
        $all_passed = true;
        foreach ($tests as $test => $result) {
            if (!$result) {
                $all_passed = false;
                break;
            }
        }
        
        if ($all_passed) {
            echo "<div class='success'>🎉 All tests passed! Your database connection should work.</div>";
        } else {
            echo "<div class='error'>❌ Some tests failed. Here are the solutions:</div>";
            
            if (!$tests['mysql_running']) {
                echo "<div class='step'>
                    <h4>🔧 Fix MySQL Service</h4>
                    <ol>
                        <li>Open XAMPP Control Panel</li>
                        <li>Click 'Start' next to MySQL</li>
                        <li>Wait for green light</li>
                        <li>Test again</li>
                    </ol>
                </div>";
            }
            
            if (!$tests['standard_conn'] && $tests['no_db_conn']) {
                echo "<div class='step'>
                    <h4>🔧 Fix Database Connection</h4>
                    <p>Database exists but connection fails. Try these solutions:</p>
                    <ol>
                        <li><strong>Create Database:</strong> <a href='web_setup.php'>Run web setup script</a></li>
                        <li><strong>Check phpMyAdmin:</strong> <a href='http://localhost/phpmyadmin' target='_blank'>Open phpMyAdmin</a></li>
                        <li><strong>Reset MySQL password:</strong> Set root password to empty in XAMPP</li>
                    </ol>
                </div>";
            }
            
            if (!$tests['database_exists']) {
                echo "<div class='step'>
                    <h4>🔧 Create Database</h4>
                    <ol>
                        <li><a href='web_setup.php'>Run the web setup script</a></li>
                        <li>Or manually: <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a> → New → medhelp_db → Create</li>
                        <li>Then import database.sql file</li>
                    </ol>
                </div>";
            }
        }
        ?>
    </div>
    
    <div class="step">
        <h2>🚀 Quick Actions</h2>
        <a href="web_setup.php"><button>🗄️ Run Database Setup</button></a>
        <a href="http://localhost/phpmyadmin" target="_blank"><button>🌐 Open phpMyAdmin</button></a>
        <a href="verify_xampp_setup.php"><button>✅ Run Full Verification</button></a>
        <a href="index.html"><button>🏠 Test Main Site</button></a>
    </div>
    
    <div class="step">
        <h2>💡 Common XAMPP Fixes</h2>
        <ol>
            <li><strong>MySQL not starting:</strong> Check if port 3306 is free (no other MySQL running)</li>
            <li><strong>Access denied:</strong> Try setting MySQL root password to empty in XAMPP config</li>
            <li><strong>Database missing:</strong> Use the web setup script or phpMyAdmin to create it</li>
            <li><strong>Files not found:</strong> Ensure all files are in C:\xampp\htdocs\medhelp\</li>
        </ol>
    </div>
</body>
</html>