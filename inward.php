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
            case 'receive_item':
                try {
                    $item_id = $_POST['item_id'];
                    $quantity = (int)$_POST['quantity'];
                    
                    if ($quantity <= 0) {
                        throw new Exception('Quantity must be greater than 0');
                    }
                    
                    // Get item details
                    $itemStmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
                    $itemStmt->execute([$item_id]);
                    $item = $itemStmt->fetch();
                    
                    if (!$item) {
                        throw new Exception('Item not found');
                    }
                    
                    $weight = ($quantity / 5) * $item['unit_weight']; // 5 PCS = unit_weight
                    
                    // Update or insert stock
                    $stockStmt = $pdo->prepare("
                        INSERT INTO stock (item_id, area, quantity, total_weight) 
                        VALUES (?, 'inward', ?, ?)
                        ON DUPLICATE KEY UPDATE 
                        quantity = quantity + VALUES(quantity),
                        total_weight = total_weight + VALUES(total_weight)
                    ");
                    $stockStmt->execute([$item_id, $quantity, $weight]);
                    
                    $message = "Successfully received {$quantity} PCS of {$item['item_name']} - {$item['part_name']}";
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
                break;
                
            case 'transfer_to_checking':
                try {
                    $item_id = $_POST['item_id'];
                    $quantity = (int)$_POST['transfer_quantity'];
                    
                    if ($quantity <= 0) {
                        throw new Exception('Transfer quantity must be greater than 0');
                    }
                    
                    // Check available stock
                    $stockStmt = $pdo->prepare("SELECT quantity, total_weight FROM stock WHERE item_id = ? AND area = 'inward'");
                    $stockStmt->execute([$item_id]);
                    $stock = $stockStmt->fetch();
                    
                    if (!$stock || $stock['quantity'] < $quantity) {
                        throw new Exception('Insufficient stock in inward area');
                    }
                    
                    // Get item details
                    $itemStmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
                    $itemStmt->execute([$item_id]);
                    $item = $itemStmt->fetch();
                    
                    $weight = ($quantity / 5) * $item['unit_weight'];
                    
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Update inward stock (decrease)
                    $updateInwardStmt = $pdo->prepare("
                        UPDATE stock 
                        SET quantity = quantity - ?, total_weight = total_weight - ?
                        WHERE item_id = ? AND area = 'inward'
                    ");
                    $updateInwardStmt->execute([$quantity, $weight, $item_id]);
                    
                    // Update or insert checking stock (increase)
                    $updateCheckingStmt = $pdo->prepare("
                        INSERT INTO stock (item_id, area, quantity, total_weight) 
                        VALUES (?, 'checking', ?, ?)
                        ON DUPLICATE KEY UPDATE 
                        quantity = quantity + VALUES(quantity),
                        total_weight = total_weight + VALUES(total_weight)
                    ");
                    $updateCheckingStmt->execute([$item_id, $quantity, $weight]);
                    
                    // Record transfer
                    $transferStmt = $pdo->prepare("
                        INSERT INTO transfers (item_id, from_area, to_area, quantity, weight, transferred_by, notes)
                        VALUES (?, 'inward', 'checking', ?, ?, ?, ?)
                    ");
                    $transferStmt->execute([$item_id, $quantity, $weight, $_SESSION['user_id'], $_POST['notes'] ?? '']);
                    
                    $pdo->commit();
                    $message = "Successfully transferred {$quantity} PCS to checking area";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = $e->getMessage();
                }
                break;
        }
    }
}

// Get inward stock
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
        WHERE s.area = 'inward' AND s.quantity > 0
        ORDER BY i.item_name, i.part_name
    ";
    $stockStmt = $pdo->query($stockQuery);
    $inwardStock = $stockStmt->fetchAll();
    
    // Get all items for dropdown
    $itemsQuery = "SELECT * FROM items WHERE status = 'active' ORDER BY item_name, part_name";
    $itemsStmt = $pdo->query($itemsQuery);
    $items = $itemsStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Inward page error: " . $e->getMessage());
    $inwardStock = [];
    $items = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Inward Area</title>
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
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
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
                            <a class="nav-link active" href="inward.php">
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
                        <h4 class="mb-0"><i class="fas fa-arrow-down me-2"></i>Inward Area</h4>
                        <div class="d-flex">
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

                <!-- Receive Items -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header area-header">
                                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Receive Items</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="receiveForm">
                                    <input type="hidden" name="action" value="receive_item">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label for="item_id" class="form-label">Select Item</label>
                                            <select class="form-select" id="item_id" name="item_id" required>
                                                <option value="">Choose item...</option>
                                                <?php foreach ($items as $item): ?>
                                                    <option value="<?php echo $item['id']; ?>" data-weight="<?php echo $item['unit_weight']; ?>">
                                                        <?php echo htmlspecialchars($item['item_name'] . ' - ' . $item['part_name'] . ' (' . $item['item_code'] . ')'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="quantity" class="form-label">Quantity (PCS)</label>
                                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="calculated_weight" class="form-label">Calculated Weight (KG)</label>
                                            <input type="text" class="form-control" id="calculated_weight" readonly>
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <label class="form-label">&nbsp;</label>
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-plus me-2"></i>Receive
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Stock -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header area-header">
                                <h5 class="mb-0"><i class="fas fa-warehouse me-2"></i>Current Inward Stock</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($inwardStock)): ?>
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
                                                <?php foreach ($inwardStock as $stock): ?>
                                                    <tr>
                                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($stock['item_code']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($stock['item_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($stock['part_name']); ?></td>
                                                        <td><strong><?php echo $stock['quantity']; ?></strong></td>
                                                        <td><?php echo number_format($stock['total_weight'], 3); ?></td>
                                                        <td><?php echo $stock['unit_weight']; ?> KG/5PCS</td>
                                                        <td><?php echo date('M d, Y H:i', strtotime($stock['last_updated'])); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#transferModal" 
                                                                    data-item-id="<?php echo $stock['item_id']; ?>"
                                                                    data-item-name="<?php echo htmlspecialchars($stock['item_name'] . ' - ' . $stock['part_name']); ?>"
                                                                    data-max-quantity="<?php echo $stock['quantity']; ?>">
                                                                <i class="fas fa-arrow-right me-1"></i>Transfer to Checking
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
                                        <p>No items in inward stock</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Transfer Modal -->
    <div class="modal fade" id="transferModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Transfer to Checking Area</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="transferForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="transfer_to_checking">
                        <input type="hidden" name="item_id" id="transfer_item_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Item</label>
                            <input type="text" class="form-control" id="transfer_item_name" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="transfer_quantity" class="form-label">Transfer Quantity (PCS)</label>
                            <input type="number" class="form-control" id="transfer_quantity" name="transfer_quantity" min="1" required>
                            <div class="form-text">Maximum: <span id="max_quantity">0</span> PCS</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-arrow-right me-2"></i>Transfer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Calculate weight when quantity changes
        document.getElementById('quantity').addEventListener('input', function() {
            const itemSelect = document.getElementById('item_id');
            const quantity = parseInt(this.value) || 0;
            const unitWeight = parseFloat(itemSelect.selectedOptions[0]?.dataset.weight) || 0;
            const calculatedWeight = (quantity / 5) * unitWeight;
            document.getElementById('calculated_weight').value = calculatedWeight.toFixed(3);
        });

        // Transfer modal setup
        document.getElementById('transferModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const itemId = button.dataset.itemId;
            const itemName = button.dataset.itemName;
            const maxQuantity = button.dataset.maxQuantity;
            
            document.getElementById('transfer_item_id').value = itemId;
            document.getElementById('transfer_item_name').value = itemName;
            document.getElementById('max_quantity').textContent = maxQuantity;
            document.getElementById('transfer_quantity').max = maxQuantity;
            document.getElementById('transfer_quantity').value = '';
        });

        // Transfer form validation
        document.getElementById('transferForm').addEventListener('submit', function(e) {
            const quantity = parseInt(document.getElementById('transfer_quantity').value);
            const maxQuantity = parseInt(document.getElementById('max_quantity').textContent);
            
            if (quantity > maxQuantity) {
                e.preventDefault();
                alert('Transfer quantity cannot exceed available stock');
            }
        });
    </script>
</body>
</html>
