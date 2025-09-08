<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['assembly_item_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Assembly item ID required']);
    exit();
}

$assembly_item_id = (int)$_GET['assembly_item_id'];

try {
    $bomQuery = "
        SELECT 
            b.component_item_id,
            b.quantity_required,
            i.item_name,
            i.part_name,
            i.unit_weight,
            COALESCE(s.quantity, 0) as available
        FROM bom b
        JOIN items i ON b.component_item_id = i.id
        LEFT JOIN stock s ON b.component_item_id = s.item_id AND s.area = 'assembly'
        WHERE b.assembly_item_id = ?
        ORDER BY i.item_name, i.part_name
    ";
    
    $stmt = $pdo->prepare($bomQuery);
    $stmt->execute([$assembly_item_id]);
    $bom = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'bom' => $bom
    ]);
    
} catch (PDOException $e) {
    error_log("BOM fetch error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}
?>
