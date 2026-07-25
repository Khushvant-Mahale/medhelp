<?php
require_once 'db_config.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

try {
    // Validate required fields
    $requiredFields = [
        'donorName', 'donorEmail', 'donorPhone', 'medicineName',
        'medicineType', 'quantity', 'expiryDate', 'pickupAddress'
    ];
    
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Please fill in all required fields. Missing: $field");
        }
    }
    
    // Validate email
    if (!validateEmail($_POST['donorEmail'])) {
        throw new Exception('Please enter a valid email address');
    }
    
    // Validate phone
    if (!validatePhone($_POST['donorPhone'])) {
        throw new Exception('Please enter a valid phone number');
    }
    
    // Validate quantity
    $quantity = intval($_POST['quantity']);
    if ($quantity <= 0 || $quantity > 1000) {
        throw new Exception('Please enter a valid quantity (1-1000)');
    }
    
    // Validate expiry date
    $expiryDate = $_POST['expiryDate'];
    $expiryTimestamp = strtotime($expiryDate);
    $todayTimestamp = strtotime(date('Y-m-d'));
    
    if ($expiryTimestamp <= $todayTimestamp) {
        throw new Exception('Medicine expiry date must be in the future');
    }
    
    // Handle file upload
    $photoPath = null;
    if (isset($_FILES['medicinePhoto']) && $_FILES['medicinePhoto']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = handleFileUpload($_FILES['medicinePhoto']);
        
        if (!$uploadResult['success']) {
            throw new Exception($uploadResult['message']);
        }
        
        $photoPath = $uploadResult['filepath'];
    } else {
        throw new Exception('Please upload a medicine photo');
    }
    
    // Check if donor exists, if not create new donor
    $donor = getDonorByEmail($_POST['donorEmail']);
    
    if (!$donor) {
        // Create new donor
        $donorResult = createDonor(
            $_POST['donorName'],
            $_POST['donorEmail'],
            $_POST['donorPhone'],
            $_POST['pickupAddress']
        );
        
        if (!$donorResult['success']) {
            throw new Exception($donorResult['message']);
        }
        
        $donorId = $donorResult['donor_id'];
    } else {
        // Update existing donor information if changed
        $donorId = $donor['donor_id'];
        
        // Update donor info if needed (optional)
        $sql = "UPDATE donors SET 
                name = ?, 
                phone = ?, 
                address = ?, 
                updated_at = CURRENT_TIMESTAMP 
                WHERE donor_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", 
            $_POST['donorName'], 
            $_POST['donorPhone'], 
            $_POST['pickupAddress'], 
            $donorId
        );
        $stmt->execute();
    }
    
    // Create medicine donation
    $donationResult = createMedicineDonation($donorId, $_POST, $photoPath);
    
    if (!$donationResult['success']) {
        throw new Exception($donationResult['message']);
    }
    
    // Send confirmation email (optional - requires email configuration)
    // sendConfirmationEmail($_POST['donorEmail'], $_POST['donorName'], $_POST['medicineName']);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Thank you for your donation! Your medicine donation has been submitted successfully.',
        'donation_id' => $donationResult['donation_id']
    ]);
    
} catch (Exception $e) {
    // Clean up uploaded file if there was an error
    if (isset($photoPath) && file_exists($photoPath)) {
        unlink($photoPath);
    }
    
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

// Close database connection
closeConnection();

// Function to send confirmation email (optional)
function sendConfirmationEmail($email, $name, $medicineName) {
    $to = $email;
    $subject = "Medicine Donation Confirmation - MedHelp";
    
    $message = "Dear $name,\n\n";
    $message .= "Thank you for donating $medicineName through MedHelp!\n\n";
    $message .= "Your donation has been received and will be reviewed by our team.\n";
    $message .= "We will contact you soon to arrange pickup details.\n\n";
    $message .= "Thank you for making a difference in someone's life!\n\n";
    $message .= "Best regards,\nThe MedHelp Team";
    
    $headers = "From: noreply@medhelp.org\r\n";
    $headers .= "Reply-To: noreply@medhelp.org\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Uncomment to enable email sending (requires proper mail configuration)
    // mail($to, $subject, $message, $headers);
}
?>