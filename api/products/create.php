
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$user = authenticateUser();

// السماح للـ Admin فقط
if (!$user || $user->role !== 'admin') {
    http_response_code(403);

    echo json_encode([
        'message' => 'Access denied. Admin only.'
    ]);

    exit;
}

// استقبال بيانات المنتج
$data = json_decode(file_get_contents('php://input'), true);

if (
    !is_array($data) ||
    empty($data['name']) ||
    !isset($data['price']) ||
    !isset($data['stock'])
) {
    http_response_code(400);

    echo json_encode([
        'message' => 'Name, price, and stock are required'
    ]);

    exit;
}

// التحقق من صحة السعر والمخزون
if (
    !is_numeric($data['price']) ||
    $data['price'] < 0 ||
    filter_var($data['stock'], FILTER_VALIDATE_INT) === false ||
    $data['stock'] < 0
) {
    http_response_code(400);

    echo json_encode([
        'message' => 'Invalid price or stock'
    ]);

    exit;
}

$name = trim($data['name']);
$description = $data['description'] ?? '';
$price = $data['price'];
$stock = (int) $data['stock'];
$category_id = $data['category_id'] ?? null;
$is_active = isset($data['is_active']) ? (int) $data['is_active'] : 1;

if ($name === '' || !in_array($is_active, [0, 1], true)) {
    http_response_code(400);

    echo json_encode([
        'message' => 'Invalid product name or status'
    ]);

    exit;
}

// إضافة المنتج إلى قاعدة البيانات
$sql = "INSERT INTO products
        (name, description, category_id, price, stock, is_active)
        VALUES
        (:name, :description, :category_id, :price, :stock, :is_active)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'name' => $name,
    'description' => $description,
    'category_id' => $category_id,
    'price' => $price,
    'stock' => $stock,
    'is_active' => $is_active
]);

http_response_code(201);

echo json_encode([
    'message' => 'Product created successfully',
    'product_id' => (int) $pdo->lastInsertId()
]);
