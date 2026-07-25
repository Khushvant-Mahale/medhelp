<?php
/**
 * SQLite Database Configuration for MedHelp Platform
 * Use this if you don't want to use MySQL
 */

class Database {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        try {
            // Create SQLite database file
            $this->pdo = new PDO('sqlite:medhelp.db');
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Create tables if they don't exist
            $this->createTables();
            
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    private function createTables() {
        $sql = "
        CREATE TABLE IF NOT EXISTS donors (
            donor_id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            phone VARCHAR(20) NOT NULL,
            address TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS medicine_donations (
            donation_id INTEGER PRIMARY KEY AUTOINCREMENT,
            donor_id INTEGER,
            medicine_name VARCHAR(200) NOT NULL,
            quantity INTEGER NOT NULL,
            expiry_date DATE NOT NULL,
            manufacturer VARCHAR(100),
            batch_number VARCHAR(50),
            photo_path VARCHAR(255),
            status ENUM('pending', 'approved', 'collected', 'distributed') DEFAULT 'pending',
            pickup_address TEXT,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (donor_id) REFERENCES donors(donor_id)
        );

        CREATE TABLE IF NOT EXISTS ngos (
            ngo_id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            phone VARCHAR(20),
            address TEXT,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS donation_assignments (
            assignment_id INTEGER PRIMARY KEY AUTOINCREMENT,
            donation_id INTEGER,
            ngo_id INTEGER,
            assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('assigned', 'in_progress', 'completed', 'cancelled') DEFAULT 'assigned',
            notes TEXT,
            FOREIGN KEY (donation_id) REFERENCES medicine_donations(donation_id),
            FOREIGN KEY (ngo_id) REFERENCES ngos(ngo_id)
        );

        -- Insert sample NGOs
        INSERT OR IGNORE INTO ngos (name, email, phone, address, description) VALUES
        ('Health for All Foundation', 'contact@healthforall.org', '+1-555-0101', '123 Healthcare St, Medical City', 'Providing healthcare to underserved communities'),
        ('MedCare Charitable Trust', 'info@medcaretrust.org', '+1-555-0102', '456 Charity Ave, Help Town', 'Distributing medicines to those in need'),
        ('LifeLine Medical Services', 'support@lifeline.org', '+1-555-0103', '789 Aid Boulevard, Care City', 'Emergency medical supplies and services'),
        ('Global Health Initiative', 'admin@globalhealth.org', '+1-555-0104', '321 Wellness Road, Health Hub', 'International medical aid and support'),
        ('Community Care Center', 'hello@communitycare.org', '+1-555-0105', '654 Service Lane, Local Area', 'Local healthcare and medicine distribution');
        ";

        $this->pdo->exec($sql);
    }
}

// Helper functions (similar to MySQL version)
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9\s\-\+\(\)]{10,20}$/', $phone);
}

function handleFileUpload($file, $uploadDir = 'uploads/') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed'];
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Only JPG, JPEG, PNG files allowed'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File size must be less than 5MB'];
    }
    
    $fileName = uniqid() . '_' . basename($file['name']);
    $targetPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'file_path' => $targetPath];
    }
    
    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

// Donor functions
function getDonorByEmail($email) {
    $db = Database::getInstance();
    $stmt = $db->getConnection()->prepare("SELECT * FROM donors WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function createDonor($name, $email, $phone, $address) {
    $db = Database::getInstance();
    $stmt = $db->getConnection()->prepare("INSERT INTO donors (name, email, phone, address) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$name, $email, $phone, $address]);
}

// Medicine donation functions
function createMedicineDonation($donorId, $medicineName, $quantity, $expiryDate, $manufacturer, $batchNumber, $photoPath, $pickupAddress, $notes) {
    $db = Database::getInstance();
    $stmt = $db->getConnection()->prepare("
        INSERT INTO medicine_donations 
        (donor_id, medicine_name, quantity, expiry_date, manufacturer, batch_number, photo_path, pickup_address, notes) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$donorId, $medicineName, $quantity, $expiryDate, $manufacturer, $batchNumber, $photoPath, $pickupAddress, $notes]);
}

function getDonations($limit = 50, $status = null) {
    $db = Database::getInstance();
    $sql = "
        SELECT d.*, donor.name as donor_name, donor.email as donor_email, donor.phone as donor_phone 
        FROM medicine_donations d 
        JOIN donors donor ON d.donor_id = donor.donor_id 
    ";
    
    if ($status) {
        $sql .= " WHERE d.status = ?";
    }
    
    $sql .= " ORDER BY d.created_at DESC LIMIT ?";
    
    $stmt = $db->getConnection()->prepare($sql);
    
    if ($status) {
        $stmt->execute([$status, $limit]);
    } else {
        $stmt->execute([$limit]);
    }
    
    return $stmt->fetchAll();
}

function updateDonationStatus($donationId, $status) {
    $db = Database::getInstance();
    $stmt = $db->getConnection()->prepare("UPDATE medicine_donations SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE donation_id = ?");
    return $stmt->execute([$status, $donationId]);
}

function getDonationStats() {
    $db = Database::getInstance();
    $stats = [];
    
    // Total donations
    $stmt = $db->getConnection()->query("SELECT COUNT(*) as total FROM medicine_donations");
    $stats['total_donations'] = $stmt->fetch()['total'];
    
    // Status counts
    $stmt = $db->getConnection()->query("
        SELECT status, COUNT(*) as count 
        FROM medicine_donations 
        GROUP BY status
    ");
    $statusCounts = $stmt->fetchAll();
    foreach ($statusCounts as $row) {
        $stats[$row['status'] . '_count'] = $row['count'];
    }
    
    // Expiring medicines (within 30 days)
    $stmt = $db->getConnection()->query("
        SELECT COUNT(*) as expiring 
        FROM medicine_donations 
        WHERE expiry_date <= date('now', '+30 days') 
        AND status IN ('pending', 'approved')
    ");
    $stats['expiring_medicines'] = $stmt->fetch()['expiring'];
    
    return $stats;
}

// Set CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

?>