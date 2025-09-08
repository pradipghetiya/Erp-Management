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
            case 'add_item':
                try {
                    $item_code = trim($_POST['item_code']);
                    $item_name = trim($_POST['item_name']);
                    $part_name = trim($_POST['part_name']);
                    $unit_weight = (float)$_POST['unit_weight'];
                    $description = trim($_POST['description']);
                    
                    if (empty($item_code) || empty($item_name) || empty($part_name)) {
                        throw new Exception('Item code, item name, and part name are required');
                    }
                    
                    if ($unit_weight <= 0) {
                        throw new Exception('Unit weight must be greater than 0');
                    }
                    
                    // Check if item code already exists
                    $checkStmt = $pdo->prepare("SELECT id FROM items WHERE item_code = ?");
                    $checkStmt->execute([$item_code]);
                    if ($checkStmt->fetch()) {
                        throw new Exception('Item code already exists');
                    }
                    
                    $insertStmt = $pdo->prepare("
                        INSERT INTO items (item_code, item_name, part_name, unit_weight, description) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $insertStmt->execute([$item_code, $item_name, $part_name, $unit_weight, $description]);
                    
                    $message = "Successfully added item: {$item_name} - {$part_name}";
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
                break;
                
            case 'create_assembly_bom':
                try {
                    $pdo->beginTransaction();

                    $assembly_mode = $_POST['assembly_mode'] ?? 'existing';
                    $assembly_item_id = null;

                    if ($assembly_mode === 'new') {
                        $new_item_code = trim($_POST['new_item_code'] ?? '');
                        $new_item_name = trim($_POST['new_item_name'] ?? '');
                        $new_part_name = trim($_POST['new_part_name'] ?? '');
                        $new_unit_weight = (float)($_POST['new_unit_weight'] ?? 0);
                        $new_description = trim($_POST['new_description'] ?? '');

                        if (empty($new_item_code) || empty($new_item_name) || empty($new_part_name)) {
                            throw new Exception('Item code, item name and part name are required for new assembly');
                        }
                        if ($new_unit_weight <= 0) {
                            throw new Exception('Unit weight must be greater than 0 for new assembly');
                        }
                        // unique code check
                        $check = $pdo->prepare("SELECT id FROM items WHERE item_code = ?");
                        $check->execute([$new_item_code]);
                        if ($check->fetch()) {
                            throw new Exception('Assembly item code already exists');
                        }
                        $ins = $pdo->prepare("INSERT INTO items (item_code, item_name, part_name, unit_weight, description) VALUES (?, ?, ?, ?, ?)");
                        $ins->execute([$new_item_code, $new_item_name, $new_part_name, $new_unit_weight, $new_description]);
                        $assembly_item_id = (int)$pdo->lastInsertId();
                    } else {
                        $assembly_item_id = (int)($_POST['assembly_item_id'] ?? 0);
                        if ($assembly_item_id <= 0) {
                            throw new Exception('Please select assembly item');
                        }
                    }

                    // Components arrays
                    $component_ids = $_POST['component_item_id'] ?? [];
                    $component_qtys = $_POST['quantity_required'] ?? [];

                    if (empty($component_ids) || empty($component_qtys)) {
                        throw new Exception('Please add at least one component');
                    }

                    $added = 0;
                    foreach ($component_ids as $idx => $cidRaw) {
                        $component_item_id = (int)$cidRaw;
                        $qty = isset($component_qtys[$idx]) ? (int)$component_qtys[$idx] : 0;
                        if ($component_item_id <= 0 || $qty <= 0) {
                            continue;
                        }
                        if ($assembly_item_id === $component_item_id) {
                            throw new Exception('Assembly item cannot be the same as a component');
                        }

                        // Upsert-like: if exists, update quantity, else insert
                    $checkStmt = $pdo->prepare("SELECT id FROM bom WHERE assembly_item_id = ? AND component_item_id = ?");
                    $checkStmt->execute([$assembly_item_id, $component_item_id]);
                        $existing = $checkStmt->fetch();
                        if ($existing) {
                            $upd = $pdo->prepare("UPDATE bom SET quantity_required = ? WHERE id = ?");
                            $upd->execute([$qty, $existing['id']]);
                        } else {
                            $insertStmt = $pdo->prepare("INSERT INTO bom (assembly_item_id, component_item_id, quantity_required) VALUES (?, ?, ?)");
                            $insertStmt->execute([$assembly_item_id, $component_item_id, $qty]);
                        }
                        $added++;
                    }

                    if ($added === 0) {
                        throw new Exception('No valid components provided');
                    }

                    $pdo->commit();
                    $message = $assembly_mode === 'new' ? 'Assembly created and BOM saved' : 'BOM saved';
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) { $pdo->rollBack(); }
                    $error = $e->getMessage();
                }
                break;
        }
    }
}

// Get all items
try {
    $itemsQuery = "SELECT * FROM items WHERE status = 'active' ORDER BY item_name, part_name";
    $itemsStmt = $pdo->query($itemsQuery);
    $items = $itemsStmt->fetchAll();
    
    // Get BOM data
    $bomQuery = "
        SELECT 
            b.*,
            ai.item_name as assembly_name,
            ai.part_name as assembly_part,
            ci.item_name as component_name,
            ci.part_name as component_part
        FROM bom b
        JOIN items ai ON b.assembly_item_id = ai.id
        JOIN items ci ON b.component_item_id = ci.id
        ORDER BY ai.item_name, ci.item_name
    ";
    $bomStmt = $pdo->query($bomQuery);
    $bomData = $bomStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Items page error: " . $e->getMessage());
    $items = [];
    $bomData = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Item Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/corporate.css" rel="stylesheet">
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
                            <a class="nav-link active" href="items.php">
                                <i class="fas fa-list me-2"></i>Item Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="stock.php">
                                <i class="fas fa-warehouse me-2"></i>Stock View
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
                        <button class="btn btn-outline-primary d-lg-none me-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h4 class="mb-0"><i class="fas fa-list me-2"></i>Item Management</h4>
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

                <!-- Add Item -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Add New Item</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="addItemForm">
                                    <input type="hidden" name="action" value="add_item">
                                    <div class="row">
                                        <div class="col-md-3 mb-3">
                                            <label for="item_code" class="form-label">Item Code *</label>
                                            <input type="text" class="form-control" id="item_code" name="item_code" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="item_name" class="form-label">Item Name *</label>
                                            <input type="text" class="form-control" id="item_name" name="item_name" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="part_name" class="form-label">Part Name *</label>
                                            <input type="text" class="form-control" id="part_name" name="part_name" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="unit_weight" class="form-label">Unit Weight (KG/5PCS) *</label>
                                            <input type="number" class="form-control" id="unit_weight" name="unit_weight" step="0.001" min="0.001" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-9 mb-3">
                                            <label for="description" class="form-label">Description</label>
                                            <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">&nbsp;</label>
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-plus me-2"></i>Add Item
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Create Assembly & BOM (Manual + Multi components) -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-sitemap me-2"></i>Create Assembly & BOM</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="addBOMForm">
                                    <input type="hidden" name="action" value="create_assembly_bom">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <div class="d-flex align-items-center flex-wrap gap-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="assembly_mode" id="mode_existing" value="existing" checked>
                                                    <label class="form-check-label" for="mode_existing">Use existing assembly</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="assembly_mode" id="mode_new" value="new">
                                                    <label class="form-check-label" for="mode_new">Create new assembly (manual)</label>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Existing assembly selector -->
                                        <div class="col-md-6 mb-2" id="existingAssemblyWrap">
                                            <label for="assembly_item_id" class="form-label">Assembly Item *</label>
                                            <select class="form-select" id="assembly_item_id" name="assembly_item_id">
                                                <option value="">Choose assembly item...</option>
                                                <?php foreach ($items as $item): ?>
                                                    <option value="<?php echo $item['id']; ?>">
                                                        <?php echo htmlspecialchars($item['item_name'] . ' - ' . $item['part_name'] . ' (' . $item['item_code'] . ')'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <!-- New assembly fields -->
                                        <div class="col-12" id="newAssemblyWrap" style="display:none;">
                                            <div class="row">
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label">Item Code *</label>
                                                    <input type="text" class="form-control" name="new_item_code" id="new_item_code">
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label">Item Name *</label>
                                                    <input type="text" class="form-control" name="new_item_name" id="new_item_name">
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label">Part Name *</label>
                                                    <input type="text" class="form-control" name="new_part_name" id="new_part_name">
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label">Unit Weight (KG/5PCS) *</label>
                                                    <input type="number" step="0.001" min="0.001" class="form-control" name="new_unit_weight" id="new_unit_weight">
                                                </div>
                                                <div class="col-12 mb-3">
                                                    <label class="form-label">Description</label>
                                                    <input type="text" class="form-control" name="new_description" id="new_description">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Components table -->
                                        <div class="col-12">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0">Components</h6>
                                                <button type="button" class="btn btn-sm btn-outline-primary" id="addComponentRow"><i class="fas fa-plus me-1"></i>Add Component</button>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle" id="componentsTable">
                                                    <thead>
                                                        <tr>
                                                            <th style="min-width:240px;">Component Item</th>
                                                            <th style="width:130px;">Quantity</th>
                                                            <th style="width:160px;">Unit Wt (KG/5PCS)</th>
                                                            <th style="width:160px;">Calc. Wt (KG)</th>
                                                            <th style="width:60px;"></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody></tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th colspan="3" class="text-end">Total Weight (KG)</th>
                                                            <th id="totalWeightCell">0.000</th>
                                                            <th></th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>

                                        <div class="col-12 d-grid d-md-block">
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-save me-2"></i>Save Assembly & BOM
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Items List -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Items</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($items)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Item Code</th>
                                                    <th>Item Name</th>
                                                    <th>Part Name</th>
                                                    <th>Unit Weight</th>
                                                    <th>Description</th>
                                                    <th>Created</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($items as $item): ?>
                                                    <tr>
                                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($item['item_code']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($item['part_name']); ?></td>
                                                        <td><?php echo $item['unit_weight']; ?> KG/5PCS</td>
                                                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($item['created_at'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No items found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BOM List -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header section-header">
                                <h5 class="mb-0"><i class="fas fa-sitemap me-2"></i>Bill of Materials (BOM)</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($bomData)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Assembly Item</th>
                                                    <th>Component Item</th>
                                                    <th>Quantity Required</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($bomData as $bom): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($bom['assembly_name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($bom['assembly_part']); ?></small>
                                                        </td>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($bom['component_name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($bom['component_part']); ?></small>
                                                        </td>
                                                        <td><span class="badge bg-info"><?php echo $bom['quantity_required']; ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-sitemap fa-3x mb-3"></i>
                                        <p>No BOM entries found</p>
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
    <script>
        // Form validation
        document.getElementById('addItemForm').addEventListener('submit', function(e) {
            const itemCode = document.getElementById('item_code').value.trim();
            const itemName = document.getElementById('item_name').value.trim();
            const partName = document.getElementById('part_name').value.trim();
            const unitWeight = parseFloat(document.getElementById('unit_weight').value);
            
            if (itemCode.length < 3) {
                e.preventDefault();
                alert('Item code must be at least 3 characters');
                return;
            }
            
            if (itemName.length < 2) {
                e.preventDefault();
                alert('Item name must be at least 2 characters');
                return;
            }
            
            if (partName.length < 2) {
                e.preventDefault();
                alert('Part name must be at least 2 characters');
                return;
            }
            
            if (unitWeight <= 0) {
                e.preventDefault();
                alert('Unit weight must be greater than 0');
                return;
            }
        });

        // Assembly mode toggle
        const modeExisting = document.getElementById('mode_existing');
        const modeNew = document.getElementById('mode_new');
        const existingWrap = document.getElementById('existingAssemblyWrap');
        const newWrap = document.getElementById('newAssemblyWrap');
        function updateModeUI() {
            if (modeNew.checked) {
                existingWrap.style.display = 'none';
                newWrap.style.display = '';
            } else {
                existingWrap.style.display = '';
                newWrap.style.display = 'none';
            }
        }
        modeExisting.addEventListener('change', updateModeUI);
        modeNew.addEventListener('change', updateModeUI);
        updateModeUI();

        // Components dynamic rows
        const itemsOptions = `<?php foreach ($items as $item): ?>
            <option value="<?php echo $item['id']; ?>" data-weight="<?php echo htmlspecialchars($item['unit_weight']); ?>">
                <?php echo htmlspecialchars($item['item_name'] . ' - ' . $item['part_name'] . ' (' . $item['item_code'] . ')'); ?>
            </option>
        <?php endforeach; ?>`;

        const tbody = document.querySelector('#componentsTable tbody');
        const totalCell = document.getElementById('totalWeightCell');
        function addRow() {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <select class="form-select form-select-sm component-select" name="component_item_id[]">
                        <option value="">Choose component...</option>
                        ${itemsOptions}
                    </select>
                </td>
                <td>
                    <input type="number" min="1" class="form-control form-control-sm qty-input" name="quantity_required[]" value="1">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm unit-wt" value="0.000" readonly>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm row-weight" value="0.000" readonly>
                </td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="fas fa-trash"></i></button>
                </td>
            `;
            tbody.appendChild(tr);
            bindRow(tr);
            recalcTotal();
        }
        function bindRow(tr) {
            const sel = tr.querySelector('.component-select');
            const qty = tr.querySelector('.qty-input');
            const unit = tr.querySelector('.unit-wt');
            const rowW = tr.querySelector('.row-weight');
            function updateRow() {
                const opt = sel.options[sel.selectedIndex];
                const unitW = parseFloat(opt?.dataset?.weight || '0');
                unit.value = unitW.toFixed(3);
                const q = parseInt(qty.value || '0');
                const calc = unitW > 0 && q > 0 ? (q / 5) * unitW : 0;
                rowW.value = calc.toFixed(3);
                recalcTotal();
            }
            sel.addEventListener('change', updateRow);
            qty.addEventListener('input', updateRow);
            tr.querySelector('.remove-row').addEventListener('click', function(){
                tr.remove();
                recalcTotal();
            });
            updateRow();
        }
        function recalcTotal() {
            let sum = 0;
            tbody.querySelectorAll('.row-weight').forEach(inp => { sum += parseFloat(inp.value || '0'); });
            totalCell.textContent = sum.toFixed(3);
        }
        document.getElementById('addComponentRow').addEventListener('click', addRow);
        // start with one row
        addRow();

        // Submit validation
        document.getElementById('addBOMForm').addEventListener('submit', function(e){
            const usingNew = modeNew.checked;
            if (usingNew) {
                if (!document.getElementById('new_item_code').value.trim() ||
                    !document.getElementById('new_item_name').value.trim() ||
                    !document.getElementById('new_part_name').value.trim() ||
                    parseFloat(document.getElementById('new_unit_weight').value || '0') <= 0) {
                    e.preventDefault();
                    alert('Please complete new assembly details with valid unit weight');
                    return;
                }
            } else {
                if (!document.getElementById('assembly_item_id').value) {
                e.preventDefault();
                    alert('Please select an assembly item');
                return;
                }
            }

            // Validate components
            let rowCount = 0;
            tbody.querySelectorAll('tr').forEach(tr => {
                const sel = tr.querySelector('.component-select');
                const qty = tr.querySelector('.qty-input');
                if (sel.value && parseInt(qty.value || '0') > 0) rowCount++;
            });
            if (rowCount === 0) {
                e.preventDefault();
                alert('Please add at least one valid component');
                return;
            }
        });
    </script>
</body>
</html>
