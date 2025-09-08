<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'edit_item':
            $id = (int)($_POST['id'] ?? 0);
            $item_code = trim($_POST['item_code'] ?? '');
            $item_name = trim($_POST['item_name'] ?? '');
            $part_name = trim($_POST['part_name'] ?? '');
            $unit_weight = (float)($_POST['unit_weight'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['status'] ?? 'active';
            if ($id <= 0 || !$item_code || !$item_name || !$part_name || $unit_weight <= 0) {
                throw new Exception('Invalid item data');
            }
            // Ensure unique item_code for others
            $chk = $pdo->prepare('SELECT id FROM items WHERE item_code = ? AND id <> ?');
            $chk->execute([$item_code, $id]);
            if ($chk->fetch()) {
                throw new Exception('Item code already in use');
            }
            $upd = $pdo->prepare('UPDATE items SET item_code = ?, item_name = ?, part_name = ?, unit_weight = ?, description = ?, status = ? WHERE id = ?');
            $upd->execute([$item_code, $item_name, $part_name, $unit_weight, $description, $status, $id]);
            header('Location: items.php');
            exit();

        case 'delete_item':
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new Exception('Invalid item');
            $del = $pdo->prepare('DELETE FROM items WHERE id = ?');
            $del->execute([$id]);
            header('Location: items.php');
            exit();

        case 'edit_bom':
            $id = (int)($_POST['id'] ?? 0);
            $qty = (int)($_POST['quantity_required'] ?? 0);
            if ($id <= 0 || $qty <= 0) throw new Exception('Invalid BOM data');
            $upd = $pdo->prepare('UPDATE bom SET quantity_required = ? WHERE id = ?');
            $upd->execute([$qty, $id]);
            header('Location: items.php');
            exit();

        case 'delete_bom':
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new Exception('Invalid BOM');
            $del = $pdo->prepare('DELETE FROM bom WHERE id = ?');
            $del->execute([$id]);
            header('Location: items.php');
            exit();
    }
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header('Location: items.php');
    exit();
}


