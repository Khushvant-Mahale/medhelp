<?php
/**
 * XAMPP Setup Verification Script for MedHelp Platform
 * Run this to check your XAMPP configuration
 */

echo "🎯 MEDHELP PLATFORM - XAMPP SETUP VERIFICATION\n";
echo "==============================================\n\n";

// Step 1: Check PHP configuration
echo "1. PHP Configuration Check:\n";
echo "   PHP Version: " . PHP_VERSION . "\n";
if (version_compare(PHP_VERSION, '7.0.0', '>=')) {
    echo "   ✅ PHP version is compatible\n";
} else {
    echo "   ❌ PHP version too old (need 7.0+)\n";
}

// Check required extensions
$required_extensions = ['mysqli', 'pdo_mysql', 'fileinfo', 'gd'];
echo "\n2. PHP Extensions Check:\n";
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "   ✅ $ext extension loaded\n";
    } else {
        echo "   ❌ $ext extension missing\n";
    }
}

// Step 2: Check file structure
echo "\n3. File Structure Check:\n";
$required_files = [
    'index.html',
    'styles.css', 
    'script.js',
    'db_config.php',
    'database.sql',
    'submit_donation.php',
    'get_donations.php',
    'admin.php',
    'uploads'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        if (is_dir($file)) {
            echo "   ✅ $file directory exists\n";
        } else {
            echo "   ✅ $file file exists\n";
        }
    } else {
        echo "   ❌ $file missing\n";
    }
}

// Step 3: Check uploads directory permissions
echo "\n4. Uploads Directory Check:\n";
if (is_dir('uploads')) {
    if (is_writable('uploads')) {
        echo "   ✅ uploads directory is writable\n";
    } else {
        echo "   ❌ uploads directory is not writable\n";
        echo "   💡 Fix: Right-click uploads folder → Properties → Security → Edit → Allow Write\n";
    }
} else {
    echo "   ❌ uploads directory does not exist\n";
    echo "   💡 Creating uploads directory...\n";
    if (mkdir('uploads')) {
        echo "   ✅ uploads directory created\n";
        chmod('uploads', 0777);
        echo "   ✅ permissions set\n";
    }
}

// Step 4: Test database connection
echo "\n5. Database Connection Test:\n";
try {
    // Include database config
    if (file_exists('db_config.php')) {
        require_once 'db_config.php';
        
        // Test connection
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        
        if ($conn->connect_error) {
            echo "   ❌ Database connection failed: " . $conn->connect_error . "\n";
            echo "   💡 Check your XAMPP MySQL is running\n";
            echo "   💡 Verify credentials in db_config.php\n";
        } else {
            echo "   ✅ Database connection successful\n";
            
            // Check if tables exist
            $result = $conn->query("SHOW TABLES");
            if ($result && $result->num_rows > 0) {
                echo "   ✅ Database has " . $result->num_rows . " tables\n";
                
                // List tables
                echo "   📋 Tables found:\n";
                while ($row = $result->fetch_array()) {
                    echo "      - " . $row[0] . "\n";
                }
            } else {
                echo "   ⚠️  Database exists but no tables found\n";
                echo "   💡 Import database.sql using phpMyAdmin\n";
                echo "   💡 Visit: http://localhost/phpmyadmin\n";
            }
            
            $conn->close();
        }
    } else {
        echo "   ❌ db_config.php not found\n";
    }
} catch (Exception $e) {
    echo "   ❌ Database error: " . $e->getMessage() . "\n";
}

// Step 5: Check PHP configuration
echo "\n6. PHP Configuration Check:\n";
$upload_max_size = ini_get('upload_max_filesize');
$post_max_size = ini_get('post_max_size');
echo "   Upload max size: $upload_max_size\n";
echo "   Post max size: $post_max_size\n";

if (str_replace('M', '', $upload_max_size) >= 5) {
    echo "   ✅ Upload size sufficient for medicine photos\n";
} else {
    echo "   ⚠️  Upload size might be small for photos\n";
}

// Step 6: Provide next steps
echo "\n📋 NEXT STEPS:\n";
echo "================\n";

if (!file_exists('db_config.php')) {
    echo "❌ Create db_config.php with database credentials\n";
} else {
    echo "✅ db_config.php exists\n";
}

// Check if we're in the right location
$current_path = getcwd();
if (strpos($current_path, 'xampp') === false) {
    echo "\n⚠️  WARNING: You might not be in XAMPP directory!\n";
    echo "   Current location: $current_path\n";
    echo "   Suggested location: C:\\xampp\\htdocs\\medhelp\\\n";
    echo "   💡 Copy all files to C:\\xampp\\htdocs\\medhelp\\\n";
} else {
    echo "✅ Files appear to be in correct XAMPP location\n";
}

echo "\n🌐 ACCESS YOUR PLATFORM:\n";
echo "   Main site: http://localhost/medhelp/\n";
echo "   Admin: http://localhost/medhelp/admin.php\n";
echo "   phpMyAdmin: http://localhost/phpmyadmin\n";

echo "\n🆘 IF SOMETHING FAILS:\n";
echo "   1. Ensure Apache and MySQL are running in XAMPP Control Panel\n";
echo "   2. Check http://localhost/phpmyadmin is accessible\n";
echo "   3. Verify database 'medhelp_db' exists\n";
echo "   4. Import database.sql file\n";
echo "   5. Update db_config.php with correct credentials\n";

echo "\n✅ Setup verification complete!\n";
echo "   Follow the steps above to fix any issues.\n";

?>