<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'ERP System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; color: #fff; }
        .sidebar .nav-link { color: rgba(255,255,255,0.85); padding: 12px 20px; border-radius: 8px; margin: 2px 0; transition: all .3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: rgba(255,255,255,0.12); }
        .navbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .brand-gradient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .search-input { max-width: 360px; }
        @media (max-width: 991.98px) {
            .sidebar { min-height: unset; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-light bg-white sticky-top">
        <div class="container-fluid">
            <button class="btn btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu">
                <i class="fas fa-bars"></i>
            </button>
            <a class="navbar-brand fw-bold" href="dashboard.php"><span class="brand-gradient">ERP System</span></a>
            <form class="d-none d-md-flex align-items-center gap-2" role="search" method="GET" action="stock.php">
                <input class="form-control form-control-sm search-input" type="search" name="q" placeholder="Search items across areas..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
                <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-search"></i></button>
            </form>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary d-none d-sm-inline"><?php echo isset($_SESSION['role']) ? ucfirst($_SESSION['role']) : 'User'; ?></span>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-badge me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">Menu</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0">
            <div class="sidebar p-3">
                <div class="text-center mb-3">
                    <i class="fas fa-industry fa-2x mb-2"></i>
                    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></div>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="inward.php"><i class="fas fa-arrow-down me-2"></i>Inward</a></li>
                    <li class="nav-item"><a class="nav-link" href="checking.php"><i class="fas fa-search me-2"></i>Checking</a></li>
                    <li class="nav-item"><a class="nav-link" href="assembly.php"><i class="fas fa-cogs me-2"></i>Assembly</a></li>
                    <li class="nav-item"><a class="nav-link" href="packing.php"><i class="fas fa-box me-2"></i>Packing</a></li>
                    <li class="nav-item"><a class="nav-link" href="items.php"><i class="fas fa-list me-2"></i>Item Management</a></li>
                    <li class="nav-item"><a class="nav-link" href="stock.php"><i class="fas fa-warehouse me-2"></i>Stock View</a></li>
                    <li class="nav-item"><a class="nav-link" href="transfer.php"><i class="fas fa-exchange-alt me-2"></i>Transfer</a></li>
                    <li class="nav-item"><a class="nav-link" href="reports.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li>
                    <li class="nav-item mt-3"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <nav class="col-lg-2 d-none d-lg-block sidebar">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-industry fa-2x mb-2"></i>
                        <h5>ERP System</h5>
                        <small>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="inward.php"><i class="fas fa-arrow-down me-2"></i>Inward</a></li>
                        <li class="nav-item"><a class="nav-link" href="checking.php"><i class="fas fa-search me-2"></i>Checking</a></li>
                        <li class="nav-item"><a class="nav-link" href="assembly.php"><i class="fas fa-cogs me-2"></i>Assembly</a></li>
                        <li class="nav-item"><a class="nav-link" href="packing.php"><i class="fas fa-box me-2"></i>Packing</a></li>
                        <li class="nav-item"><a class="nav-link" href="items.php"><i class="fas fa-list me-2"></i>Item Management</a></li>
                        <li class="nav-item"><a class="nav-link" href="stock.php"><i class="fas fa-warehouse me-2"></i>Stock View</a></li>
                        <li class="nav-item"><a class="nav-link" href="transfer.php"><i class="fas fa-exchange-alt me-2"></i>Transfer</a></li>
                        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li>
                        <li class="nav-item mt-3"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </nav>
            <main class="col-lg-10 px-lg-4">

