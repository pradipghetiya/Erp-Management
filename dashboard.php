<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Get stock summary for dashboard
try {
    $stockQuery = "
        SELECT 
            s.area,
            COUNT(DISTINCT s.item_id) as item_count,
            SUM(s.quantity) as total_quantity,
            SUM(s.total_weight) as total_weight
        FROM stock s 
        WHERE s.quantity > 0 
        GROUP BY s.area
    ";
    $stockStmt = $pdo->query($stockQuery);
    $stockSummary = $stockStmt->fetchAll();
    
    // Get recent transfers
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
        LIMIT 10
    ";
    $transferStmt = $pdo->query($transferQuery);
    $recentTransfers = $transferStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stockSummary = [];
    $recentTransfers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP Management System - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/corporate.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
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
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .area-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .area-card.inward { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .area-card.checking { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .area-card.assembly { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .area-card.packing { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); color: #333; }
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse" id="sidebarMenu">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-industry fa-2x mb-2"></i>
                        <h5>ERP System</h5>
                        <small>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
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
                            <a class="nav-link" href="reports.php">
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
                        <button class="btn btn-outline-primary d-lg-none me-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h4 class="mb-0">Dashboard</h4>
                        <div class="d-flex">
                            <span class="badge bg-primary me-2"><?php echo ucfirst($_SESSION['role']); ?></span>
                            <small class="text-muted"><?php echo date('Y-m-d H:i:s'); ?></small>
                        </div>
                    </div>
                </nav>

                <!-- Area Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card area-card inward">
                            <div class="card-body text-center">
                                <i class="fas fa-arrow-down stat-icon"></i>
                                <h5 class="card-title">Inward</h5>
                                <p class="card-text">
                                    <?php 
                                    $inwardData = array_filter($stockSummary, fn($s) => $s['area'] === 'inward');
                                    if (!empty($inwardData)) {
                                        $data = array_values($inwardData)[0];
                                        echo $data['item_count'] . ' Items<br>' . $data['total_quantity'] . ' PCS<br>' . $data['total_weight'] . ' KG';
                                    } else {
                                        echo '0 Items<br>0 PCS<br>0 KG';
                                    }
                                    ?>
                                </p>
                                <a href="inward.php" class="btn btn-light btn-sm">View Details</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card area-card checking">
                            <div class="card-body text-center">
                                <i class="fas fa-search stat-icon"></i>
                                <h5 class="card-title">Checking</h5>
                                <p class="card-text">
                                    <?php 
                                    $checkingData = array_filter($stockSummary, fn($s) => $s['area'] === 'checking');
                                    if (!empty($checkingData)) {
                                        $data = array_values($checkingData)[0];
                                        echo $data['item_count'] . ' Items<br>' . $data['total_quantity'] . ' PCS<br>' . $data['total_weight'] . ' KG';
                                    } else {
                                        echo '0 Items<br>0 PCS<br>0 KG';
                                    }
                                    ?>
                                </p>
                                <a href="checking.php" class="btn btn-light btn-sm">View Details</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card area-card assembly">
                            <div class="card-body text-center">
                                <i class="fas fa-cogs stat-icon"></i>
                                <h5 class="card-title">Assembly</h5>
                                <p class="card-text">
                                    <?php 
                                    $assemblyData = array_filter($stockSummary, fn($s) => $s['area'] === 'assembly');
                                    if (!empty($assemblyData)) {
                                        $data = array_values($assemblyData)[0];
                                        echo $data['item_count'] . ' Items<br>' . $data['total_quantity'] . ' PCS<br>' . $data['total_weight'] . ' KG';
                                    } else {
                                        echo '0 Items<br>0 PCS<br>0 KG';
                                    }
                                    ?>
                                </p>
                                <a href="assembly.php" class="btn btn-light btn-sm">View Details</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card area-card packing">
                            <div class="card-body text-center">
                                <i class="fas fa-box stat-icon"></i>
                                <h5 class="card-title">Packing</h5>
                                <p class="card-text">
                                    <?php 
                                    $packingData = array_filter($stockSummary, fn($s) => $s['area'] === 'packing');
                                    if (!empty($packingData)) {
                                        $data = array_values($packingData)[0];
                                        echo $data['item_count'] . ' Items<br>' . $data['total_quantity'] . ' PCS<br>' . $data['total_weight'] . ' KG';
                                    } else {
                                        echo '0 Items<br>0 PCS<br>0 KG';
                                    }
                                    ?>
                                </p>
                                <a href="packing.php" class="btn btn-light btn-sm">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Transfers -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>Recent Transfers</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recentTransfers)): ?>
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
                                                <?php foreach ($recentTransfers as $transfer): ?>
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
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No recent transfers found</p>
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
