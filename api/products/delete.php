

<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

header("Content-Type: application/json");

$user = authenticateUser();

if ($user->role !== 'admin') {
    http_response_code(403);
    echo json_encode([
        "message" => "Access denied. Admin only"
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
    exit;
}

// قراءة رقم المنتج من الرابط
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["message" => "Valid product id is required"]);
    exit;
}

$id = (int) $_GET['id'];

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid product id"]);
    exit;
}

try {
    $check = $pdo->prepare("SELECT id FROM products WHERE id = :id");
    $check->execute([':id' => $id]);

    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(404);
        echo json_encode(["message" => "Product not found"]);
        exit;
    }

    // التحقق من ارتباط المنتج بطلب سابق
    $orderCheck = $pdo->prepare(
        "SELECT id FROM order_items WHERE product_id = :id LIMIT 1"
    );
    $orderCheck->execute([':id' => $id]);

    if ($orderCheck->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(409);
        echo json_encode([
            "message" => "Cannot delete product because it is used in existing orders"
        ]);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);

    echo json_encode([
        "message" => "Product deleted successfully",
        "id" => $id
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["message" => "Database error"]);
}
