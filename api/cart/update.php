<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/api_helpers.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    jsonResponse(["message" => "Invalid request method"], 400);
    }

    $user = requireLogin();
    $data = getJsonBody();

    $productId = filter_var($data->product_id ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($data->quantity ?? null, FILTER_VALIDATE_INT);

    if (!$productId || !$quantity || $quantity < 1) {
        jsonResponse(["message" => "Valid product_id and positive quantity are required"], 400);
    }

    $stmt = $pdo->prepare(
        "SELECT id, stock FROM products WHERE id = :id"
    );
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        jsonResponse(["message" => "Product not found"], 404);
    }

    if ($quantity > (int) $product['stock']) {
        jsonResponse(["message" => "Quantity exceeds available stock"], 400);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO cart_items (user_id, product_id, quantity)
         VALUES (:user_id, :product_id, :quantity)
         ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)"
    );

    $stmt->execute([
        ':user_id' => $user->id,
        ':product_id' => $productId,
        ':quantity' => $quantity
    ]);

    jsonResponse(["message" => "Cart updated successfully"]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    jsonResponse(["message" => "Database error"], 500);
}