<?php
// Database configuration
$host = 'localhost';  // XAMPP MySQL port
$username = 'root';
$password = '';
$database = 'medhelp';

// Create connection
try {
    $conn = new mysqli($host, $username, $password, $database);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]));
}

// Function to sanitize input data
function sanitizeInput($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to validate phone number
function validatePhone($phone) {
    // Remove all non-digit characters except +
    $phone = preg_replace('/[^\d+]/', '', $phone);
    return strlen($phone) >= 10 && strlen($phone) <= 15;
}

// Function to handle file upload
function handleFileUpload($file, $uploadDir = 'uploads/') {
    // Create upload directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Check if file was uploaded
    if (!isset($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed'];
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $fileType = mime_content_type($file['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Only JPEG, PNG, and GIF images are allowed'];
    }
    
    // Validate file size (5MB max)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File size must be less than 5MB'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('medicine_') . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filepath' => $filepath, 'filename' => $filename];
    } else {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
}

// Function to get donor by email
function getDonorByEmail($email) {
    global $conn;
    $email = sanitizeInput($email);
    
    $sql = "SELECT donor_id, name, email, phone, address FROM donors WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Function to create new donor
function createDonor($name, $email, $phone, $address) {
    global $conn;
    
    $name = sanitizeInput($name);
    $email = sanitizeInput($email);
    $phone = sanitizeInput($phone);
    $address = sanitizeInput($address);
    
    $sql = "INSERT INTO donors (name, email, phone, address) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $name, $email, $phone, $address);
    
    if ($stmt->execute()) {
        return ['success' => true, 'donor_id' => $conn->insert_id];
    } else {
        return ['success' => false, 'message' => 'Failed to create donor: ' . $conn->error];
    }
}

// Function to create medicine donation
function createMedicineDonation($donorId, $medicineData, $photoPath) {
    global $conn;
    
    $medicineName = sanitizeInput($medicineData['medicineName']);
    $medicineType = sanitizeInput($medicineData['medicineType']);
    $quantity = intval($medicineData['quantity']);
    $expiryDate = sanitizeInput($medicineData['expiryDate']);
    $manufacturer = sanitizeInput($medicineData['manufacturer'] ?? '');
    $description = sanitizeInput($medicineData['description'] ?? '');
    $pickupAddress = sanitizeInput($medicineData['pickupAddress']);
    
    $sql = "INSERT INTO medicine_donations (
        donor_id, medicine_name, medicine_type, quantity, expiry_date, 
        manufacturer, photo_path, description, pickup_address
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ississsss", $donorId, $medicineName, $medicineType, $quantity, 
                      $expiryDate, $manufacturer, $photoPath, $description, $pickupAddress);
    
    if ($stmt->execute()) {
        return ['success' => true, 'donation_id' => $conn->insert_id];
    } else {
        return ['success' => false, 'message' => 'Failed to create donation: ' . $conn->error];
    }
}

// Function to get donations with donor information
function getDonations($limit = 50, $status = null) {
    global $conn;
    
    $sql = "SELECT 
                d.donation_id,
                d.medicine_name,
                d.medicine_type,
                d.quantity,
                d.expiry_date,
                d.manufacturer,
                d.photo_path,
                d.description,
                d.status,
                d.created_at,
                don.name AS donor_name,
                don.email AS donor_email,
                don.phone AS donor_phone
            FROM medicine_donations d
            JOIN donors don ON d.donor_id = don.donor_id";
    
    if ($status && $status !== 'all') {
        $sql .= " WHERE d.status = ?";
    }
    
    $sql .= " ORDER BY d.created_at DESC LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    
    if ($status && $status !== 'all') {
        $stmt->bind_param("si", $status, $limit);
    } else {
        $stmt->bind_param("i", $limit);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $donations = [];
    while ($row = $result->fetch_assoc()) {
        $donations[] = $row;
    }
    
    return $donations;
}

// Function to update donation status
function updateDonationStatus($donationId, $status) {
    global $conn;
    
    $validStatuses = ['pending', 'approved', 'collected', 'distributed', 'expired'];
    
    if (!in_array($status, $validStatuses)) {
        return ['success' => false, 'message' => 'Invalid status'];
    }
    
    $donationId = intval($donationId);
    $status = sanitizeInput($status);
    
    $sql = "UPDATE medicine_donations SET status = ? WHERE donation_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $donationId);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Status updated successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to update status: ' . $conn->error];
    }
}

// Function to get donation statistics
function getDonationStats() {
    global $conn;
    
    $stats = [];
    
    // Total donations
    $result = $conn->query("SELECT COUNT(*) as total FROM medicine_donations");
    $stats['total_donations'] = $result->fetch_assoc()['total'];
    
    // Donations by status
    $result = $conn->query("SELECT status, COUNT(*) as count FROM medicine_donations GROUP BY status");
    while ($row = $result->fetch_assoc()) {
        $stats['by_status'][$row['status']] = $row['count'];
    }
    
    // Total quantity donated
    $result = $conn->query("SELECT SUM(quantity) as total_quantity FROM medicine_donations WHERE status != 'expired'");
    $stats['total_quantity'] = $result->fetch_assoc()['total_quantity'] ?? 0;
    
    // Expiring soon (next 30 days)
    $result = $conn->query("SELECT COUNT(*) as expiring_soon FROM medicine_donations WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status IN ('pending', 'approved')");
    $stats['expiring_soon'] = $result->fetch_assoc()['expiring_soon'];
    
    return $stats;
}

// Close connection function
function closeConnection() {
    global $conn;
    if ($conn) {
        $conn->close();
    }
}

// Set JSON header for AJAX responses
header('Content-Type: application/json; charset=utf-8');

// Handle CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}