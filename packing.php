<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_packing_slip':
                try {
                    $item_id = $_POST['item_id'];
                    $quantity = (int)$_POST['quantity'];
                    $customer_name = trim($_POST['customer_name']);
                    $customer_address = trim($_POST['customer_address']);
                    $dispatch_date = $_POST['dispatch_date'];
                    
                    if ($quantity <= 0) {
                        throw new Exception('Quantity must be greater than 0');
                    }
                    
                    if (empty($customer_name)) {
                        throw new Exception('Customer name is required');
                    }
                    
                    // Check available stock
                    $stockStmt = $pdo->prepare("SELECT quantity, total_weight FROM stock WHERE item_id = ? AND area = 'packing'");
                    $stockStmt->execute([$item_id]);
                    $stock = $stockStmt->fetch();
                    
                    if (!$stock || $stock['quantity'] < $quantity) {
                        throw new Exception('Insufficient stock in packing area');
                    }
                    
                    // Get item details
                    $itemStmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
                    $itemStmt->execute([$item_id]);
                    $item = $itemStmt->fetch();
                    
                    $weight = ($quantity / 5) * $item['unit_weight'];
                    
                    // Generate packing slip number
                    $slipNumber = 'PS' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Update packing stock (decrease)
                    $updatePackingStmt = $pdo->prepare("
                        UPDATE stock 
                        SET quantity = quantity - ?, total_weight = total_weight - ?
                        WHERE item_id = ? AND area = 'packing'
                    ");
                    $updatePackingStmt->execute([$quantity, $weight, $item_id]);
                    
                    // Create packing slip
                    $packingSlipStmt = $pdo->prepare("
                        INSERT INTO packing_slips (slip_number, item_id, quantity, weight, customer_name, customer_address, dispatch_date, created_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $packingSlipStmt->execute([$slipNumber, $item_id, $quantity, $weight, $customer_name, $customer_address, $dispatch_date, $_SESSION['user_id']]);
                    
                    $packingSlipId = $pdo->lastInsertId();
                    
                    $pdo->commit();
                    $message = "Successfully created packing slip #{$slipNumber}";
                    
                    // Redirect to print packing slip
                    header("Location: print_packing_slip.php?id={$packingSlipId}");
                    exit();
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = $e->getMessage();
                }
                break;
        }
    }
}

// Get packing stock
try {
    $stockQuery = "
        SELECT 
            s.*,
            i.item_code,
            i.item_name,
            i.part_name,
            i.unit_weight
        FROM stock s
        JOIN items i ON s.item_id = i.id
        WHERE s.area = 'packing' AND s.quantity > 0
        ORDER BY i.item_name, i.part_name
    ";
    $stockStmt = $pdo->query($stockQuery);
    $packingStock = $stockStmt->fetchAll();
    
    // Get recent packing slips
    $slipsQuery = "
        SELECT 
            ps.*,
            i.item_name,
            i.part_name,
            u.username
        FROM packing_slips ps
        JOIN items i ON ps.item_id = i.id
        JOIN users u ON ps.created_by = u.id
        ORDER BY ps.created_at DESC
        LIMIT 10
    ";
    $slipsStmt = $pdo->query($slipsQuery);
    $recentSlips = $slipsStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Packing page error: " . $e->getMessage());
    $packingStock = [];
    $recentSlips = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Packing Area</title>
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
        .area-header {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            color: #333;
            border-radius: 15px 15px 0 0;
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
                        <h5>CAB TECH</h5>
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
                            <a class="nav-link active" href="packing.php">
                                <i class="fas fa-box me-2"></i>Packing
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="items.php">
                                <i class="fas fa-list me-2"></i>Item Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transfer.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transfer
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
                        <h4 class="mb-0"><i class="fas fa-box me-2"></i>Packing Area</h4>
                        <div class="d-flex align-items-center gap-3">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-badge me-2"></i>Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                                </ul>
                            </div>
                            <span class="badge bg-primary me-2"><?php echo ucfirst($_SESSION['role']); ?></span>
                            <small class="text-muted"><?php echo date('Y-m-d H:i:s'); ?></small>
                        </div>
                    </div>
                </nav>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Current Stock -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header area-header">
                                <h5 class="mb-0"><i class="fas fa-warehouse me-2"></i>Current Packing Stock</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($packingStock)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Item Code</th>
                                                    <th>Item Name</th>
                                                    <th>Part Name</th>
                                                    <th>Quantity (PCS)</th>
                                                    <th>Weight (KG)</th>
                                                    <th>Unit Weight</th>
                                                    <th>Last Updated</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($packingStock as $stock): ?>
                                                    <tr>
                                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($stock['item_code']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($stock['item_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($stock['part_name']); ?></td>
                                                        <td><strong><?php echo $stock['quantity']; ?></strong></td>
                                                        <td><?php echo number_format($stock['total_weight'], 3); ?></td>
                                                        <td><?php echo $stock['unit_weight']; ?> KG/5PCS</td>
                                                        <td><?php echo date('M d, Y H:i', strtotime($stock['last_updated'])); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#packingSlipModal" 
                                                                    data-item-id="<?php echo $stock['item_id']; ?>"
                                                                    data-item-name="<?php echo htmlspecialchars($stock['item_name'] . ' - ' . $stock['part_name']); ?>"
                                                                    data-max-quantity="<?php echo $stock['quantity']; ?>">
                                                                <i class="fas fa-file-alt me-1"></i>Create Packing Slip
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No items in packing stock</p>
                                        <small>Items will appear here after being transferred from Assembly area</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Packing Slips -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header area-header">
                                <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>Recent Packing Slips</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recentSlips)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Slip Number</th>
                                                    <th>Item</th>
                                                    <th>Quantity</th>
                                                    <th>Weight</th>
                                                    <th>Customer</th>
                                                    <th>Dispatch Date</th>
                                                    <th>Status</th>
                                                    <th>Created By</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentSlips as $slip): ?>
                                                    <tr>
                                                        <td><span class="badge bg-info"><?php echo htmlspecialchars($slip['slip_number']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($slip['item_name'] . ' - ' . $slip['part_name']); ?></td>
                                                        <td><?php echo $slip['quantity']; ?> PCS</td>
                                                        <td><?php echo number_format($slip['weight'], 3); ?> KG</td>
                                                        <td><?php echo htmlspecialchars($slip['customer_name']); ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($slip['dispatch_date'])); ?></td>
                                                        <td>
                                                            <span class="badge bg-<?php echo $slip['status'] === 'dispatched' ? 'success' : 'warning'; ?>">
                                                                <?php echo ucfirst($slip['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($slip['username']); ?></td>
                                                        <td>
                                                            <a href="print_packing_slip.php?id=<?php echo $slip['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                                                <i class="fas fa-print me-1"></i>Print
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-file-alt fa-3x mb-3"></i>
                                        <p>No packing slips created yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Packing Slip Modal -->
    <div class="modal fade" id="packingSlipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Packing Slip</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="packingSlipForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_packing_slip">
                        <input type="hidden" name="item_id" id="slip_item_id">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Item</label>
                                <input type="text" class="form-control" id="slip_item_name" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="quantity" class="form-label">Quantity (PCS)</label>
                                <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                                <div class="form-text">Maximum: <span id="max_quantity">0</span> PCS</div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_name" class="form-label">Customer Name *</label>
                                <input type="text" class="form-control" id="customer_name" name="customer_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="dispatch_date" class="form-label">Dispatch Date</label>
                                <input type="date" class="form-control" id="dispatch_date" name="dispatch_date" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="customer_address" class="form-label">Customer Address</label>
                            <textarea class="form-control" id="customer_address" name="customer_address" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-file-alt me-2"></i>Create & Print Slip
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Packing slip modal setup
        document.getElementById('packingSlipModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const itemId = button.dataset.itemId;
            const itemName = button.dataset.itemName;
            const maxQuantity = button.dataset.maxQuantity;
            
            document.getElementById('slip_item_id').value = itemId;
            document.getElementById('slip_item_name').value = itemName;
            document.getElementById('max_quantity').textContent = maxQuantity;
            document.getElementById('quantity').max = maxQuantity;
            document.getElementById('quantity').value = '';
        });

        // Packing slip form validation
        document.getElementById('packingSlipForm').addEventListener('submit', function(e) {
            const quantity = parseInt(document.getElementById('quantity').value);
            const maxQuantity = parseInt(document.getElementById('max_quantity').textContent);
            
            if (quantity > maxQuantity) {
                e.preventDefault();
                alert('Quantity cannot exceed available stock');
            }
        });
    </script>
</body>
</html>
