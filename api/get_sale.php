<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$sale_id = $_GET['id'] ?? 0;

if (!$sale_id) {
    echo json_encode(['success' => false, 'message' => 'Sale ID required']);
    exit();
}

$result = executeQuery("SELECT * FROM sales WHERE id = ?", [$sale_id]);

if ($result && $result->num_rows > 0) {
    $sale = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'sale' => $sale
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Sale not found']);
}
?>
