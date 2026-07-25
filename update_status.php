<?php
require_once 'db_config.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!isset($input['donation_id']) || !isset($input['status'])) {
    echo json_encode([
        'success' => false,
    'message' => 'Missing required parameters'
    ]);
    exit;
}

$donationId = intval($input['donation_id']);
$newStatus = $input['status'];

try {
    // Update donation status
    $result = updateDonationStatus($donationId, $newStatus);
    
    if ($result['success']) {
        // Log the status change (optional)
        $sql = "INSERT INTO donation_status_log (donation_id, old_status, new_status, changed_by, changed_at) 
                SELECT donation_id, status, ?, 'admin', CURRENT_TIMESTAMP 
                FROM medicine_donations WHERE donation_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $newStatus, $donationId);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating status: ' . $e->getMessage()
    ]);
}

// Close database connection
closeConnection();
?>