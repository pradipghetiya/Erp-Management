<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['items' => []]);
    exit();
}

$q = trim($_GET['q'] ?? '');
$area = $_GET['area'] ?? '';
if (!$q || !in_array($area, ['inward','checking','assembly','packing'])) {
    echo json_encode(['items' => []]);
    exit();
}

try {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare("SELECT DISTINCT i.id, i.item_code, i.item_name, i.part_name FROM items i JOIN stock s ON s.item_id = i.id AND s.area = ? WHERE (i.item_name LIKE ? OR i.part_name LIKE ? OR i.item_code LIKE ?) AND s.quantity > 0 ORDER BY i.item_name, i.part_name LIMIT 25");
    $stmt->execute([$area, $like, $like, $like]);
    echo json_encode(['items' => $stmt->fetchAll()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['items' => []]);
}


