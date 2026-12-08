<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$query = $_GET['q'] ?? '';

if (strlen($query) < 1) {
    echo json_encode(['success' => false, 'message' => 'Query too short']);
    exit();
}

$result = executeQuery(
    "SELECT id, name, sale_price, purchase_price, stock_quantity
     FROM products
     WHERE name LIKE ? AND stock_quantity > 0
     ORDER BY name ASC
     LIMIT 20",
    ['%' . $query . '%']
);

$products = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

echo json_encode([
    'success' => true,
    'products' => $products
]);
?>
