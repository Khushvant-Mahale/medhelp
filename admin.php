<?php
require_once 'db_config.php';

// Simple authentication for demo purposes
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    // For demo purposes, allow access without login
    // In production, implement proper authentication
    $_SESSION['admin_logged_in'] = true;
}

// Get donation statistics
$stats = getDonationStats();

// Get recent donations
$recentDonations = getDonations(10, 'all');

// Get donations by status for chart
$statusCounts = [];
if (isset($stats['by_status'])) {
    foreach ($stats['by_status'] as $status => $count) {
        $statusCounts[] = [
            'status' => ucfirst($status),
            'count' => $count
        ];
    }
}

// Get expiring medicines (next 30 days)
$expiringMedicines = [];
try {
    $sql = "SELECT 
                d.donation_id,
                d.medicine_name,
                d.quantity,
                d.expiry_date,
                don.name AS donor_name,
                DATEDIFF(d.expiry_date, CURDATE()) AS days_until_expiry
            FROM medicine_donations d
            JOIN donors don ON d.donor_id = don.donor_id
            WHERE d.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            AND d.status IN ('pending', 'approved')
            ORDER BY d.expiry_date ASC";
    
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $expiringMedicines[] = $row;
    }
} catch (Exception $e) {
    $expiringMedicines = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedHelp Admin Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .admin-dashboard {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 1.1rem;
        }
        
        .admin-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .admin-section h2 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .donations-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .donations-table th,
        .donations-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .donations-table th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn-small {
            padding: 5px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .btn-approve {
            background: #28a745;
            color: white;
        }
        
        .btn-collect {
            background: #007bff;
            color: white;
        }
        
        .btn-distribute {
            background: #6c757d;
            color: white;
        }
        
        .btn-expire {
            background: #dc3545;
            color: white;
        }
        
        .expiring-soon {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
        }
        
        .expiring-soon td {
            color: #856404;
        }
        
        .chart-container {
            height: 300px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <h1 class="logo">MedHelp Admin</h1>
                <ul class="nav-menu">
                    <li><a href="index.html">Back to Main Site</a></li>
                    <li><a href="#" onclick="logout()">Logout</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="admin-dashboard">
        <h1>Admin Dashboard</h1>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_donations']; ?></div>
                <div class="stat-label">Total Donations</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_quantity']; ?></div>
                <div class="stat-label">Total Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['expiring_soon']; ?></div>
                <div class="stat-label">Expiring Soon</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['by_status']['approved'] ?? 0; ?></div>
                <div class="stat-label">Approved</div>
            </div>
        </div>

        <!-- Status Chart -->
        <div class="admin-section">
            <h2>Donations by Status</h2>
            <div class="chart-container">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Recent Donations -->
        <div class="admin-section">
            <h2>Recent Donations</h2>
            <table class="donations-table">
                <thead>
                    <tr>
                        <th>Medicine Name</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Expiry Date</th>
                        <th>Donor</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentDonations as $donation): 
                        $isExpiringSoon = (strtotime($donation['expiry_date']) - time()) < (30 * 24 * 60 * 60);
                        $rowClass = $isExpiringSoon ? 'expiring-soon' : '';
                    ?>
                    <tr class="<?php echo $rowClass; ?>">
                        <td><?php echo htmlspecialchars($donation['medicine_name']); ?></td>
                        <td><?php echo htmlspecialchars($donation['medicine_type']); ?></td>
                        <td><?php echo $donation['quantity']; ?></td>
                        <td><?php echo date('Y-m-d', strtotime($donation['expiry_date'])); ?></td>
                        <td><?php echo htmlspecialchars($donation['donor_name']); ?></td>
                        <td><span class="status-badge status-<?php echo $donation['status']; ?>"><?php echo ucfirst($donation['status']); ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($donation['status'] === 'pending'): ?>
                                    <button class="btn-small btn-approve" onclick="updateStatus(<?php echo $donation['donation_id']; ?>, 'approved')">Approve</button>
                                <?php elseif ($donation['status'] === 'approved'): ?>
                                    <button class="btn-small btn-collect" onclick="updateStatus(<?php echo $donation['donation_id']; ?>, 'collected')">Collect</button>
                                <?php elseif ($donation['status'] === 'collected'): ?>
                                    <button class="btn-small btn-distribute" onclick="updateStatus(<?php echo $donation['donation_id']; ?>, 'distributed')">Distribute</button>
                                <?php endif; ?>
                                <?php if (in_array($donation['status'], ['pending', 'approved'])): ?>
                                    <button class="btn-small btn-expire" onclick="updateStatus(<?php echo $donation['donation_id']; ?>, 'expired')">Expire</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Expiring Medicines -->
        <?php if (!empty($expiringMedicines)): ?>
        <div class="admin-section">
            <h2>Medicines Expiring Soon (Next 30 Days)</h2>
            <table class="donations-table">
                <thead>
                    <tr>
                        <th>Medicine Name</th>
                        <th>Quantity</th>
                        <th>Expiry Date</th>
                        <th>Days Left</th>
                        <th>Donor</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expiringMedicines as $medicine): ?>
                    <tr class="expiring-soon">
                        <td><?php echo htmlspecialchars($medicine['medicine_name']); ?></td>
                        <td><?php echo $medicine['quantity']; ?></td>
                        <td><?php echo date('Y-m-d', strtotime($medicine['expiry_date'])); ?></td>
                        <td><?php echo $medicine['days_until_expiry']; ?></td>
                        <td><?php echo htmlspecialchars($medicine['donor_name']); ?></td>
                        <td><span class="status-badge status-approved">Approved</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Status Chart
        const ctx = document.getElementById('statusChart').getContext('2d');
        const statusData = <?php echo json_encode($statusCounts); ?>;
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(item => item.status),
                datasets: [{
                    data: statusData.map(item => item.count),
                    backgroundColor: [
                        '#ffc107', // pending - yellow
                        '#17a2b8', // approved - cyan
                        '#28a745', // collected - green
                        '#6c757d', // distributed - gray
                        '#dc3545'  // expired - red
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Update donation status
        function updateStatus(donationId, newStatus) {
            if (!confirm(`Are you sure you want to mark this donation as ${newStatus}?`)) {
                return;
            }

            fetch('update_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    donation_id: donationId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Status updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the status.');
            });
        }

        // Logout function
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                fetch('logout.php')
                .then(() => {
                    window.location.href = 'index.html';
                })
                .catch(error => {
                    console.error('Error:', error);
                    window.location.href = 'index.html';
                });
            }
        }
    </script>
</body>
</html>