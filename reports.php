<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Handle Excel export
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $area = $_GET['area'] ?? 'all';
    
    try {
        if ($area === 'all') {
            $query = "
                SELECT 
                    s.area,
                    i.item_code,
                    i.item_name,
                    i.part_name,
                    s.quantity,
                    s.total_weight,
                    i.unit_weight,
                    s.last_updated
                FROM stock s
                JOIN items i ON s.item_id = i.id
                WHERE s.quantity > 0
                ORDER BY s.area, i.item_name, i.part_name
            ";
        } else {
            $query = "
                SELECT 
                    s.area,
                    i.item_code,
                    i.item_name,
                    i.part_name,
                    s.quantity,
                    s.total_weight,
                    i.unit_weight,
                    s.last_updated
                FROM stock s
                JOIN items i ON s.item_id = i.id
                WHERE s.area = ? AND s.quantity > 0
                ORDER BY i.item_name, i.part_name
            ";
        }
        
        $stmt = $pdo->prepare($query);
        if ($area !== 'all') {
            $stmt->execute([$area]);
        } else {
            $stmt->execute();
        }
        $stockData = $stmt->fetchAll();
        
        // Set headers for Excel download
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="stock_report_' . $area . '_' . date('Y-m-d') . '.xls"');
        
        echo "Area\tItem Code\tItem Name\tPart Name\tQuantity (PCS)\tWeight (KG)\tUnit Weight\tLast Updated\n";
        
        foreach ($stockData as $row) {
            echo $row['area'] . "\t";
            echo $row['item_code'] . "\t";
            echo $row['item_name'] . "\t";
            echo $row['part_name'] . "\t";
            echo $row['quantity'] . "\t";
            echo number_format($row['total_weight'], 3) . "\t";
            echo $row['unit_weight'] . "\t";
            echo date('Y-m-d H:i:s', strtotime($row['last_updated'])) . "\n";
        }
        exit();
        
    } catch (PDOException $e) {
        error_log("Excel export error: " . $e->getMessage());
        header('Location: reports.php?error=Export failed');
        exit();
    }
}

// Get stock summary
try {
    // Overall stock summary
    $summaryQuery = "
        SELECT 
            s.area,
            COUNT(DISTINCT s.item_id) as item_count,
            SUM(s.quantity) as total_quantity,
            SUM(s.total_weight) as total_weight
        FROM stock s 
        WHERE s.quantity > 0 
        GROUP BY s.area
        ORDER BY s.area
    ";
    $summaryStmt = $pdo->query($summaryQuery);
    $stockSummary = $summaryStmt->fetchAll();
    
    // Detailed stock by area
    $detailedQuery = "
        SELECT 
            s.area,
            i.item_code,
            i.item_name,
            i.part_name,
            s.quantity,
            s.total_weight,
            i.unit_weight,
            s.last_updated
        FROM stock s
        JOIN items i ON s.item_id = i.id
        WHERE s.quantity > 0
        ORDER BY s.area, i.item_name, i.part_name
    ";
    $detailedStmt = $pdo->query($detailedQuery);
    $detailedStock = $detailedStmt->fetchAll();
    
    // Transfer history
    $transferQuery = "
        SELECT 
            t.*,
            i.item_name,
            i.part_name,
            u.username
        FROM transfers t
        JOIN items i ON t.item_id = i.id
        JOIN users u ON t.transferred_by = u.id
        ORDER BY t.transfer_date DESC
        LIMIT 50
    ";
    $transferStmt = $pdo->query($transferQuery);
    $transferHistory = $transferStmt->fetchAll();
    
    // Assembly operations
    $assemblyQuery = "
        SELECT 
            ao.*,
            i.item_name,
            i.part_name,
            u.username
        FROM assembly_operations ao
        JOIN items i ON ao.assembly_item_id = i.id
        JOIN users u ON ao.assembled_by = u.id
        ORDER BY ao.assembly_date DESC
        LIMIT 20
    ";
    $assemblyStmt = $pdo->query($assemblyQuery);
    $assemblyHistory = $assemblyStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Reports page error: " . $e->getMessage());
    $stockSummary = [];
    $detailedStock = [];
    $transferHistory = [];
    $assemblyHistory = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 0;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        .export-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
        }
        .export-btn:hover {
            background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-industry fa-2x mb-2"></i>
                        <h5>ERP System</h5>
                        <small>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inward.php">
                                <i class="fas fa-arrow-down me-2"></i>Inward
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="checking.php">
                                <i class="fas fa-search me-2"></i>Checking
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assembly.php">
                                <i class="fas fa-cogs me-2"></i>Assembly
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="packing.php">
                                <i class="fas fa-box me-2"></i>Packing
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="items.php">
                                <i class="fas fa-list me-2"></i>Item Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Top Navigation -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
                    <div class="container-fluid">
                        <h4 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h4>
                        <div class="d-flex">
                            <span class="badge bg-primary me-2"><?php echo ucfirst($_SESSION['role']); ?></span>
                            <small class="text-muted"><?php echo date('Y-m-d H:i:s'); ?></small>
                        </div>
                    </div>
                </nav>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Export Options -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-download me-2"></i>Export to Excel</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 mb-2">
                                        <a href="?export=excel&area=all" class="btn export-btn w-100">
                                            <i class="fas fa-file-excel me-2"></i>All Areas
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="?export=excel&area=inward" class="btn export-btn w-100">
                                            <i class="fas fa-file-excel me-2"></i>Inward Stock
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="?export=excel&area=checking" class="btn export-btn w-100">
                                            <i class="fas fa-file-excel me-2"></i>Checking Stock
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="?export=excel&area=assembly" class="btn export-btn w-100">
                                            <i class="fas fa-file-excel me-2"></i>Assembly Stock
                                        </a>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 mb-2">
                                        <a href="?export=excel&area=packing" class="btn export-btn w-100">
                                            <i class="fas fa-file-excel me-2"></i>Packing Stock
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stock Summary -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Stock Summary by Area</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($stockSummary)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Area</th>
                                                    <th>Item Count</th>
                                                    <th>Total Quantity (PCS)</th>
                                                    <th>Total Weight (KG)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($stockSummary as $summary): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge bg-<?php 
                                                                echo $summary['area'] === 'inward' ? 'info' : 
                                                                    ($summary['area'] === 'checking' ? 'success' : 
                                                                    ($summary['area'] === 'assembly' ? 'warning' : 'primary')); 
                                                            ?>">
                                                                <?php echo ucfirst($summary['area']); ?>
                                                            </span>
                                                        </td>
                                                        <td><strong><?php echo $summary['item_count']; ?></strong></td>
                                                        <td><strong><?php echo number_format($summary['total_quantity']); ?></strong></td>
                                                        <td><strong><?php echo number_format($summary['total_weight'], 3); ?></strong></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-chart-pie fa-3x mb-3"></i>
                                        <p>No stock data available</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Stock -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-warehouse me-2"></i>Detailed Stock Report</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($detailedStock)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Area</th>
                                                    <th>Item Code</th>
                                                    <th>Item Name</th>
                                                    <th>Part Name</th>
                                                    <th>Quantity (PCS)</th>
                                                    <th>Weight (KG)</th>
                                                    <th>Unit Weight</th>
                                                    <th>Last Updated</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($detailedStock as $stock): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge bg-<?php 
                                                                echo $stock['area'] === 'inward' ? 'info' : 
                                                                    ($stock['area'] === 'checking' ? 'success' : 
                                                                    ($stock['area'] === 'assembly' ? 'warning' : 'primary')); 
                                                            ?>">
                                                                <?php echo ucfirst($stock['area']); ?>
                                                            </span>
                                                        </td>
                                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($stock['item_code']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($stock['item_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($stock['part_name']); ?></td>
                                                        <td><strong><?php echo $stock['quantity']; ?></strong></td>
                                                        <td><?php echo number_format($stock['total_weight'], 3); ?></td>
                                                        <td><?php echo $stock['unit_weight']; ?> KG/5PCS</td>
                                                        <td><?php echo date('M d, Y H:i', strtotime($stock['last_updated'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-warehouse fa-3x mb-3"></i>
                                        <p>No detailed stock data available</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transfer History -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>Recent Transfer History</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($transferHistory)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Item</th>
                                                    <th>From</th>
                                                    <th>To</th>
                                                    <th>Quantity</th>
                                                    <th>Weight</th>
                                                    <th>By</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($transferHistory as $transfer): ?>
                                                    <tr>
                                                        <td><?php echo date('M d, Y H:i', strtotime($transfer['transfer_date'])); ?></td>
                                                        <td><?php echo htmlspecialchars($transfer['item_name'] . ' - ' . $transfer['part_name']); ?></td>
                                                        <td><span class="badge bg-info"><?php echo ucfirst($transfer['from_area']); ?></span></td>
                                                        <td><span class="badge bg-success"><?php echo ucfirst($transfer['to_area']); ?></span></td>
                                                        <td><?php echo $transfer['quantity']; ?> PCS</td>
                                                        <td><?php echo $transfer['weight']; ?> KG</td>
                                                        <td><?php echo htmlspecialchars($transfer['username']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-exchange-alt fa-3x mb-3"></i>
                                        <p>No transfer history available</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assembly History -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>Recent Assembly Operations</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($assemblyHistory)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Assembly Item</th>
                                                    <th>Quantity Assembled</th>
                                                    <th>Weight</th>
                                                    <th>Assembled By</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($assemblyHistory as $assembly): ?>
                                                    <tr>
                                                        <td><?php echo date('M d, Y H:i', strtotime($assembly['assembly_date'])); ?></td>
                                                        <td><?php echo htmlspecialchars($assembly['item_name'] . ' - ' . $assembly['part_name']); ?></td>
                                                        <td><strong><?php echo $assembly['quantity_assembled']; ?> PCS</strong></td>
                                                        <td><?php echo number_format($assembly['total_weight'], 3); ?> KG</td>
                                                        <td><?php echo htmlspecialchars($assembly['username']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-cogs fa-3x mb-3"></i>
                                        <p>No assembly operations found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
