<?php
require_once 'db_config.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    // Get optional parameters
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    
    // Validate limit
    if ($limit < 1 || $limit > 100) {
        $limit = 50;
    }
    
    // Validate status
    $validStatuses = ['all', 'pending', 'approved', 'collected', 'distributed', 'expired'];
    if (!in_array($status, $validStatuses)) {
        $status = 'all';
    }
    
    // Get donations
    $donations = getDonations($limit, $status);
    
    // Process donations for output
    $processedDonations = [];
    foreach ($donations as $donation) {
        // Create photo URL if photo exists
        $photoUrl = null;
        if (!empty($donation['photo_path']) && file_exists($donation['photo_path'])) {
            $photoUrl = $donation['photo_path'];
        }
        
        // Format dates
        $createdAt = date('Y-m-d', strtotime($donation['created_at']));
        $expiryDate = date('Y-m-d', strtotime($donation['expiry_date']));
        
        // Calculate days until expiry
        $expiryTimestamp = strtotime($donation['expiry_date']);
        $todayTimestamp = time();
        $daysUntilExpiry = ceil(($expiryTimestamp - $todayTimestamp) / (60 * 60 * 24));
        
        $processedDonations[] = [
            'donation_id' => intval($donation['donation_id']),
            'medicine_name' => htmlspecialchars($donation['medicine_name']),
            'medicine_type' => htmlspecialchars($donation['medicine_type']),
            'quantity' => intval($donation['quantity']),
            'expiry_date' => $expiryDate,
            'days_until_expiry' => $daysUntilExpiry,
            'manufacturer' => htmlspecialchars($donation['manufacturer'] ?? ''),
            'description' => htmlspecialchars($donation['description'] ?? ''),
            'photo_path' => $photoUrl,
            'status' => htmlspecialchars($donation['status']),
            'created_at' => $createdAt,
            'donor_name' => htmlspecialchars($donation['donor_name']),
            'donor_email' => htmlspecialchars($donation['donor_email']),
            'donor_phone' => htmlspecialchars($donation['donor_phone'])
        ];
    }
    
    // Get donation statistics
    $stats = getDonationStats();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'donations' => $processedDonations,
        'stats' => $stats,
        'count' => count($processedDonations)
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'Error loading donations: ' . $e->getMessage()
    ]);
}

// Close database connection
closeConnection();
?>