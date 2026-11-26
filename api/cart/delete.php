<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/api_helpers.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        jsonResponse(["message" => "Invalid request method"], 400);
    }

    $user = requireLogin();

    $productId = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);

    if (!$productId || $productId < 1) {
        jsonResponse(["message" => "Valid product_id is required"], 400);
    }

    $stmt = $pdo->prepare(
        "DELETE FROM cart_items
         WHERE user_id = :user_id AND product_id = :product_id"
    );

    $stmt->execute([
        ':user_id' => $user->id,
        ':product_id' => $productId
    ]);

    if ($stmt->rowCount() === 0) {
        jsonResponse(["message" => "Cart item not found"], 404);
    }

    jsonResponse(["message" => "Cart item deleted successfully"]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    jsonResponse(["message" => "Database error"], 500);
}