<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$error = '';
$areas = ['inward', 'checking', 'assembly', 'packing'];

// Handle transfer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $from_area = $_POST['from_area'] ?? '';
        $to_area = $_POST['to_area'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if ($item_id <= 0 || !in_array($from_area, $areas) || !in_array($to_area, $areas)) {
            throw new Exception('Invalid item or area');
        }
        if ($from_area === $to_area) {
            throw new Exception('From and To area cannot be same');
        }
        if ($quantity <= 0) {
            throw new Exception('Quantity must be greater than 0');
        }

        // Fetch item and stock
        $itemStmt = $pdo->prepare('SELECT id, unit_weight FROM items WHERE id = ?');
        $itemStmt->execute([$item_id]);
        $item = $itemStmt->fetch();
        if (!$item) throw new Exception('Item not found');

        $stockStmt = $pdo->prepare('SELECT quantity FROM stock WHERE item_id = ? AND area = ?');
        $stockStmt->execute([$item_id, $from_area]);
        $fromStock = $stockStmt->fetch();
        $available = $fromStock ? (int)$fromStock['quantity'] : 0;
        if ($available < $quantity) {
            throw new Exception('Insufficient stock in source area');
        }

        $weight = ($quantity / 5) * (float)$item['unit_weight'];

        $pdo->beginTransaction();

        // Decrease from source
        $decStmt = $pdo->prepare('UPDATE stock SET quantity = quantity - ?, total_weight = total_weight - ? WHERE item_id = ? AND area = ?');
        $decStmt->execute([$quantity, $weight, $item_id, $from_area]);

        // Increase to destination
        $incStmt = $pdo->prepare("INSERT INTO stock (item_id, area, quantity, total_weight) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity), total_weight = total_weight + VALUES(total_weight)");
        $incStmt->execute([$item_id, $to_area, $quantity, $weight]);

        // Log transfer
        $logStmt = $pdo->prepare('INSERT INTO transfers (item_id, from_area, to_area, quantity, weight, transferred_by, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $logStmt->execute([$item_id, $from_area, $to_area, $quantity, $weight, $_SESSION['user_id'], $notes]);

        $pdo->commit();
        $message = 'Transfer completed successfully';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $error = $e->getMessage();
    }
}

// Data for form: items with stock in any area
try {
    $itemsStmt = $pdo->query("SELECT DISTINCT i.id, i.item_code, i.item_name, i.part_name FROM items i JOIN stock s ON s.item_id = i.id ORDER BY i.item_name, i.part_name");
    $items = $itemsStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Transfer page items error: ' . $e->getMessage());
    $items = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Transfer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; color: white; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 8px; margin: 2px 0; transition: all .3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: rgba(255,255,255,0.1); }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
        .navbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .area-header { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #333; border-radius: 15px 15px 0 0; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-industry fa-2x mb-2"></i>
                        <h5>ERP System</h5>
                        <small>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="inward.php"><i class="fas fa-arrow-down me-2"></i>Inward</a></li>
                        <li class="nav-item"><a class="nav-link" href="checking.php"><i class="fas fa-search me-2"></i>Checking</a></li>
                        <li class="nav-item"><a class="nav-link" href="assembly.php"><i class="fas fa-cogs me-2"></i>Assembly</a></li>
                        <li class="nav-item"><a class="nav-link" href="packing.php"><i class="fas fa-box me-2"></i>Packing</a></li>
                        <li class="nav-item"><a class="nav-link" href="items.php"><i class="fas fa-list me-2"></i>Item Management</a></li>
                        <li class="nav-item"><a class="nav-link active" href="transfer.php"><i class="fas fa-exchange-alt me-2"></i>Transfer</a></li>
                        <li class="nav-item"><a class="nav-link" href="stock.php"><i class="fas fa-warehouse me-2"></i>Stock View</a></li>
                        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li>
                        <li class="nav-item mt-3"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </nav>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
                    <div class="container-fluid">
                        <h4 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>Transfer Stock (Any Area)</h4>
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
                            <span class="badge bg-primary"><?php echo ucfirst($_SESSION['role']); ?></span>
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

                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header area-header">
                                <h5 class="mb-0"><i class="fas fa-random me-2"></i>New Transfer</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="transferForm">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Item</label>
                                            <input type="text" class="form-control form-control-sm mb-2" id="item_filter" placeholder="Search item/part/code...">
                                            <select class="form-select" name="item_id" id="item_id" required>
                                                <option value="">Choose item...</option>
                                                <?php foreach ($items as $it): ?>
                                                    <option value="<?php echo $it['id']; ?>"><?php echo htmlspecialchars($it['item_name'] . ' - ' . $it['part_name'] . ' (' . $it['item_code'] . ')'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">From Area</label>
                                            <select class="form-select" name="from_area" id="from_area" required>
                                                <option value="">Choose...</option>
                                                <?php foreach ($areas as $ar): ?><option value="<?php echo $ar; ?>"><?php echo ucfirst($ar); ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">To Area</label>
                                            <select class="form-select" name="to_area" id="to_area" required>
                                                <option value="">Choose...</option>
                                                <?php foreach ($areas as $ar): ?><option value="<?php echo $ar; ?>"><?php echo ucfirst($ar); ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Quantity (PCS)</label>
                                            <input type="number" class="form-control" name="quantity" id="quantity" min="1" required>
                                            <div class="form-text">Available: <span id="available">0</span></div>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Notes (optional)</label>
                                            <input type="text" class="form-control" name="notes" placeholder="Transfer note...">
                                        </div>
                                        <div class="col-12 d-grid d-md-block">
                                            <button type="submit" class="btn btn-primary"><i class="fas fa-exchange-alt me-2"></i>Transfer</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header area-header">
                                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Transfers</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                    try {
                                        $trs = $pdo->query("SELECT t.*, i.item_code, i.item_name, i.part_name, u.username FROM transfers t JOIN items i ON t.item_id = i.id LEFT JOIN users u ON u.id = t.transferred_by ORDER BY t.transfer_date DESC LIMIT 25")->fetchAll();
                                    } catch (PDOException $e) { $trs = []; }
                                ?>
                                <?php if (!empty($trs)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover" id="transfersTable">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Item</th>
                                                    <th>From</th>
                                                    <th>To</th>
                                                    <th>Qty (PCS)</th>
                                                    <th>Weight (KG)</th>
                                                    <th>By</th>
                                                    <th>Notes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($trs as $t): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y H:i', strtotime($t['transfer_date'])); ?></td>
                                                    <td><?php echo htmlspecialchars($t['item_name'] . ' - ' . $t['part_name'] . ' (' . $t['item_code'] . ')'); ?></td>
                                                    <td><span class="badge bg-secondary text-uppercase"><?php echo htmlspecialchars($t['from_area']); ?></span></td>
                                                    <td><span class="badge bg-info text-uppercase"><?php echo htmlspecialchars($t['to_area']); ?></span></td>
                                                    <td><?php echo (int)$t['quantity']; ?></td>
                                                    <td><?php echo number_format((float)$t['weight'], 3); ?></td>
                                                    <td><?php echo htmlspecialchars($t['username'] ?? ''); ?></td>
                                                    <td><?php echo htmlspecialchars($t['notes']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No transfers yet</p>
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
        // Fetch available quantity in real-time for selected item + from_area
        async function fetchAvailable() {
            const itemId = document.getElementById('item_id').value;
            const fromArea = document.getElementById('from_area').value;
            if (!itemId || !fromArea) { document.getElementById('available').textContent = '0'; return; }
            try {
                const res = await fetch(`transfer_stock_available.php?item_id=${itemId}&area=${fromArea}`);
                const data = await res.json();
                document.getElementById('available').textContent = data.available ?? 0;
                document.getElementById('quantity').max = data.available ?? 0;
            } catch(e) {
                document.getElementById('available').textContent = '0';
            }
        }
        document.getElementById('item_id').addEventListener('change', fetchAvailable);
        // Client-side filter for item select
        (function(){
            const filter = document.getElementById('item_filter');
            const select = document.getElementById('item_id');
            const allOptions = Array.from(select.options).map(o => ({ value: o.value, text: o.textContent }));
            function applyFilter(){
                const q = (filter.value || '').toLowerCase();
                select.innerHTML = '';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Choose item...';
                select.appendChild(placeholder);
                allOptions.forEach(opt => {
                    if (!opt.value) return;
                    if (!q || opt.text.toLowerCase().includes(q)) {
                        const o = document.createElement('option');
                        o.value = opt.value;
                        o.textContent = opt.text;
                        select.appendChild(o);
                    }
                });
            }
            filter.addEventListener('input', applyFilter);
        })();
        document.getElementById('from_area').addEventListener('change', fetchAvailable);
        document.getElementById('to_area').addEventListener('change', function(){
            if (this.value && this.value === document.getElementById('from_area').value) {
                alert('From and To area cannot be the same');
                this.value = '';
            }
        });
    </script>
</body>
</html>


