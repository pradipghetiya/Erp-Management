<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: packing.php');
    exit();
}

$slip_id = (int)$_GET['id'];

try {
    $slipQuery = "
        SELECT 
            ps.*,
            i.item_code,
            i.item_name,
            i.part_name,
            u.username
        FROM packing_slips ps
        JOIN items i ON ps.item_id = i.id
        JOIN users u ON ps.created_by = u.id
        WHERE ps.id = ?
    ";
    
    $stmt = $pdo->prepare($slipQuery);
    $stmt->execute([$slip_id]);
    $slip = $stmt->fetch();
    
    if (!$slip) {
        header('Location: packing.php');
        exit();
    }
    
} catch (PDOException $e) {
    error_log("Packing slip print error: " . $e->getMessage());
    header('Location: packing.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packing Slip - <?php echo htmlspecialchars($slip['slip_number']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .slip-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-name {
            font-size: 28px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 10px;
        }
        .slip-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 5px;
        }
        .slip-number {
            font-size: 18px;
            color: #666;
        }
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        .detail-section h3 {
            color: #007bff;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
        }
        .detail-label {
            font-weight: bold;
            color: #555;
        }
        .detail-value {
            color: #333;
        }
        .item-details {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .item-table th,
        .item-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .item-table th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }
        .item-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #007bff;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        .signature-section {
            text-align: center;
        }
        .signature-line {
            border-bottom: 1px solid #333;
            width: 200px;
            margin: 0 auto 5px;
            height: 40px;
        }
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .print-button:hover {
            background: #0056b3;
        }
        @media print {
            .print-button {
                display: none;
            }
            body {
                background-color: white;
            }
            .slip-container {
                box-shadow: none;
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">
        <i class="fas fa-print"></i> Print Slip
    </button>
    
    <div class="slip-container">
        <div class="header">
            <div class="company-name">CAB TECH</div>
            <div class="slip-title">PACKING SLIP</div>
            <div class="slip-number">Slip #: <?php echo htmlspecialchars($slip['slip_number']); ?></div>
        </div>
        
        <div class="details-grid">
            <div class="detail-section">
                <h3>Ship To</h3>
                <div class="detail-row">
                    <span class="detail-label">Customer Name:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($slip['customer_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">PO Number:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($slip['po_number'] ?? ''); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Address:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($slip['customer_address']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Dispatch Date:</span>
                    <span class="detail-value"><?php echo date('M d, Y', strtotime($slip['dispatch_date'])); ?></span>
                </div>
            </div>
            
            <div class="detail-section">
                <h3>Shipment Details</h3>
                <div class="detail-row">
                    <span class="detail-label">Slip Number:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($slip['slip_number']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Created Date:</span>
                    <span class="detail-value"><?php echo date('M d, Y H:i', strtotime($slip['created_at'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Created By:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($slip['username']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value">
                        <span style="color: <?php echo $slip['status'] === 'dispatched' ? 'green' : 'orange'; ?>; font-weight: bold;">
                            <?php echo strtoupper($slip['status']); ?>
                        </span>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="item-details">
            <h3>Item Details</h3>
            <table class="item-table">
                <thead>
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Part Name</th>
                        <th>Quantity</th>
                        <th>Weight (KG)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($slip['item_code']); ?></td>
                        <td><?php echo htmlspecialchars($slip['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($slip['part_name']); ?></td>
                        <td><?php echo $slip['quantity']; ?> PCS</td>
                        <td><?php echo number_format($slip['weight'], 3); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="footer">
            <div class="signature-section">
                <h4>Packed By</h4>
                <div class="signature-line"></div>
                <small>Signature & Date</small>
            </div>
            <div class="signature-section">
                <h4>Dispatched By</h4>
                <div class="signature-line"></div>
                <small>Signature & Date</small>
            </div>
        </div>
    </div>
    
    <script>
        // Auto print when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 1000);
        };
    </script>
</body>
</html>
