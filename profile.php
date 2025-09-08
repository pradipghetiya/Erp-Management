<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

try {
    $stmt = $pdo->prepare('SELECT id, username, email, role, status, created_at, last_login FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $user = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0"><i class="fas fa-id-badge me-2"></i>Profile</h4>
            <a href="dashboard.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
        </div>
        <div class="card">
            <div class="card-body">
                <?php if ($user): ?>
                    <div class="row g-3">
                        <div class="col-md-6"><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></div>
                        <div class="col-md-6"><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></div>
                        <div class="col-md-6"><strong>Role:</strong> <?php echo htmlspecialchars($user['role']); ?></div>
                        <div class="col-md-6"><strong>Status:</strong> <?php echo htmlspecialchars($user['status']); ?></div>
                        <div class="col-md-6"><strong>Created:</strong> <?php echo htmlspecialchars($user['created_at']); ?></div>
                        <div class="col-md-6"><strong>Last Login:</strong> <?php echo htmlspecialchars($user['last_login']); ?></div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">Unable to load profile.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>


