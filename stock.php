<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$areas = ['inward', 'checking', 'assembly', 'packing'];
$stocksByArea = [];

try {
    foreach ($areas as $area) {
        $stmt = $pdo->prepare("SELECT s.*, i.item_code, i.item_name, i.part_name, i.unit_weight FROM stock s JOIN items i ON s.item_id = i.id WHERE s.area = ? ORDER BY i.item_name, i.part_name");
        $stmt->execute([$area]);
        $stocksByArea[$area] = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log('Stock view error: ' . $e->getMessage());
    foreach ($areas as $area) { $stocksByArea[$area] = []; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Stock View</title>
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
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 8px; margin: 2px 0; transition: all .3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: rgba(255,255,255,0.1); }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
        .navbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .area-header { background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%); color: #fff; border-radius: 15px 15px 0 0; }
        .totals-row { background: #f0f6ff; }
        .search-input { max-width: 360px; }
    </style>
    <script>
        // Mobile responsiveness enhancements if needed later
    </script>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse" id="sidebarMenu">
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
                        <li class="nav-item"><a class="nav-link active" href="stock.php"><i class="fas fa-warehouse me-2"></i>Stock View</a></li>
                        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li>
                        <li class="nav-item mt-3"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </nav>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
                    <div class="container-fluid">
                        <button class="btn btn-outline-primary d-lg-none me-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h4 class="mb-0"><i class="fas fa-warehouse me-2"></i>Stock View</h4>
                        <div class="d-flex align-items-center gap-3">
                            <input type="text" class="form-control form-control-sm search-input" id="globalSearch" placeholder="Search item/part/code..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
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

                <?php foreach ($areas as $area): $rows = $stocksByArea[$area]; ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header area-header">
                                    <h5 class="mb-0 text-capitalize"><i class="fas fa-layer-group me-2"></i><?php echo htmlspecialchars($area); ?> Area</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($rows)): ?>
                                        <div class="d-flex justify-content-end my-2">
                                            <input type="text" class="form-control form-control-sm" style="max-width:260px" placeholder="Search in <?php echo htmlspecialchars(ucfirst($area)); ?>..." oninput="filterAreaTable('<?php echo $area; ?>', this.value)">
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-hover area-table" data-area="<?php echo htmlspecialchars($area); ?>">
                                                <thead>
                                                    <tr>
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
                                                    <?php foreach ($rows as $r): ?>
                                                    <tr>
                                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($r['item_code']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($r['item_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($r['part_name']); ?></td>
                                                        <td><strong><?php echo (int)$r['quantity']; ?></strong></td>
                                                        <td><?php echo number_format((float)$r['total_weight'], 3); ?></td>
                                                        <td><?php echo $r['unit_weight']; ?> KG/5PCS</td>
                                                        <td><?php echo date('M d, Y H:i', strtotime($r['last_updated'])); ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                                <tfoot>
                                                    <?php
                                                        $sumQty = 0; $sumWt = 0.0;
                                                        foreach ($rows as $r) { $sumQty += (int)$r['quantity']; $sumWt += (float)$r['total_weight']; }
                                                    ?>
                                                    <tr class="totals-row">
                                                        <th colspan="3" class="text-end">Area Total</th>
                                                        <th class="area-total-qty"><?php echo (int)$sumQty; ?></th>
                                                        <th class="area-total-wt"><?php echo number_format($sumWt, 3); ?></th>
                                                        <th colspan="2"></th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted py-4">
                                            <i class="fas fa-inbox fa-3x mb-3"></i>
                                            <p>No stock in this area</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global search across all area tables
        const searchInput = document.getElementById('globalSearch');
        const tables = Array.from(document.querySelectorAll('.area-table'));
        function filterTables() {
            const q = (searchInput.value || '').toLowerCase();
            tables.forEach(table => {
                let sumQty = 0; let sumWt = 0;
                table.querySelectorAll('tbody tr').forEach(tr => {
                    const text = tr.textContent.toLowerCase();
                    const match = text.includes(q);
                    tr.style.display = match ? '' : 'none';
                    if (match) {
                        const qty = parseInt(tr.children[3]?.textContent || '0');
                        const wt = parseFloat(tr.children[4]?.textContent || '0');
                        sumQty += isNaN(qty) ? 0 : qty;
                        sumWt += isNaN(wt) ? 0 : wt;
                    }
                });
                const footQty = table.querySelector('.area-total-qty');
                const footWt = table.querySelector('.area-total-wt');
                if (footQty) footQty.textContent = sumQty;
                if (footWt) footWt.textContent = sumWt.toFixed(3);
            });
        }
        searchInput.addEventListener('input', filterTables);

        // If q param is present, trigger initial filtering on load
        window.addEventListener('DOMContentLoaded', function() {
            if ((searchInput.value || '').trim().length > 0) {
                filterTables();
            }
        });

        // Per-area search function
        function filterAreaTable(area, query) {
            const table = document.querySelector(`table.area-table[data-area="${area}"]`);
            if (!table) return;
            const q = (query || '').toLowerCase();
            let sumQty = 0; let sumWt = 0;
            table.querySelectorAll('tbody tr').forEach(tr => {
                const text = tr.textContent.toLowerCase();
                const match = text.includes(q);
                tr.style.display = match ? '' : 'none';
                if (match) {
                    const qty = parseInt(tr.children[3]?.textContent || '0');
                    const wt = parseFloat(tr.children[4]?.textContent || '0');
                    sumQty += isNaN(qty) ? 0 : qty;
                    sumWt += isNaN(wt) ? 0 : wt;
                }
            });
            const footQty = table.querySelector('.area-total-qty');
            const footWt = table.querySelector('.area-total-wt');
            if (footQty) footQty.textContent = sumQty;
            if (footWt) footWt.textContent = sumWt.toFixed(3);
        }
    </script>
</body>
</html>


