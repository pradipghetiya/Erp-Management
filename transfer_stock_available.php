<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['available' => 0]);
    exit();
}

$item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
$area = $_GET['area'] ?? '';

if ($item_id <= 0 || !in_array($area, ['inward','checking','assembly','packing'])) {
    http_response_code(400);
    echo json_encode(['available' => 0]);
    exit();
}

try {
    $stmt = $pdo->prepare('SELECT quantity FROM stock WHERE item_id = ? AND area = ?');
    $stmt->execute([$item_id, $area]);
    $row = $stmt->fetch();
    $available = $row ? (int)$row['quantity'] : 0;
    echo json_encode(['available' => $available]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['available' => 0]);
}


