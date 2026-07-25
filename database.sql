-- MedHelp Database Schema
-- Online Medicine Donation Platform

-- Create database
CREATE DATABASE IF NOT EXISTS medhelp;
USE medhelp;

-- Table for storing donor information
CREATE TABLE IF NOT EXISTS donors (
    donor_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table for storing medicine donations
CREATE TABLE IF NOT EXISTS medicine_donations (
    donation_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    medicine_name VARCHAR(200) NOT NULL,
    medicine_type ENUM('tablet', 'capsule', 'syrup', 'injection', 'ointment', 'other') NOT NULL,
    quantity INT NOT NULL,
    expiry_date DATE NOT NULL,
    manufacturer VARCHAR(100),
    photo_path VARCHAR(500),
    description TEXT,
    pickup_address TEXT NOT NULL,
    status ENUM('pending', 'approved', 'collected', 'distributed', 'expired') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
);

-- Table for storing NGO information (for future expansion)
CREATE TABLE IF NOT EXISTS ngos (
    ngo_id INT AUTO_INCREMENT PRIMARY KEY,
    ngo_name VARCHAR(200) NOT NULL,
    contact_person VARCHAR(100),
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    registration_number VARCHAR(50),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for tracking donation assignments to NGOs
CREATE TABLE IF NOT EXISTS donation_assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id INT NOT NULL,
    ngo_id INT NOT NULL,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    collection_date DATE,
    status ENUM('assigned', 'collected', 'distributed') DEFAULT 'assigned',
    notes TEXT,
    FOREIGN KEY (donation_id) REFERENCES medicine_donations(donation_id) ON DELETE CASCADE,
    FOREIGN KEY (ngo_id) REFERENCES ngos(ngo_id) ON DELETE CASCADE
);

-- Insert sample NGO data
INSERT INTO ngos (ngo_name, contact_person, email, phone, address, registration_number) VALUES
('Health for All Foundation', 'Dr. Sarah Johnson', 'contact@healthforall.org', '+1-555-0101', '123 Health St, Medical City, MC 12345', 'NGO-2024-001'),
('Care & Share Organization', 'Mr. Robert Smith', 'info@careshare.org', '+1-555-0102', '456 Care Ave, Helping Town, HT 67890', 'NGO-2024-002'),
('Medical Relief Trust', 'Ms. Emily Davis', 'relief@medicaltrust.org', '+1-555-0103', '789 Relief Blvd, Aid City, AC 54321', 'NGO-2024-003');

-- Create indexes for better performance
CREATE INDEX idx_donor_email ON donors(email);
CREATE INDEX idx_donation_status ON medicine_donations(status);
CREATE INDEX idx_donation_date ON medicine_donations(created_at);
CREATE INDEX idx_expiry_date ON medicine_donations(expiry_date);

-- Create a view for donation summary
CREATE VIEW donation_summary AS
SELECT 
    d.donation_id,
    d.medicine_name,
    d.medicine_type,
    d.quantity,
    d.expiry_date,
    d.status,
    don.name AS donor_name,
    don.email AS donor_email,
    don.phone AS donor_phone,
    d.photo_path,
    d.created_at
FROM medicine_donations d
JOIN donors don ON d.donor_id = don.donor_id;

-- Stored procedure to get donations by status
DELIMITER //
CREATE PROCEDURE GetDonationsByStatus(IN status_filter VARCHAR(20))
BEGIN
    IF status_filter = 'all' THEN
        SELECT * FROM donation_summary ORDER BY created_at DESC;
    ELSE
        SELECT * FROM donation_summary WHERE status = status_filter ORDER BY created_at DESC;
    END IF;
END //
DELIMITER ;

-- Stored procedure to get expiring medicines
DELIMITER //
CREATE PROCEDURE GetExpiringMedicines(IN days_ahead INT)
BEGIN
    SELECT 
        donation_id,
        medicine_name,
        quantity,
        expiry_date,
        donor_name,
        DATEDIFF(expiry_date, CURDATE()) AS days_until_expiry
    FROM donation_summary 
    WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL days_ahead DAY)
    AND status IN ('pending', 'approved')
    ORDER BY expiry_date ASC;
END //
DELIMITER ;

-- Grant privileges (adjust as needed for your setup)
-- GRANT ALL PRIVILEGES ON medhelp.* TO 'medhelp_user'@'localhost' IDENTIFIED BY 'your_password_here';