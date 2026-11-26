<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/api_helpers.php';

try {
    $user = requireLogin();

    $stmt = $pdo->prepare(
        "SELECT
            ci.product_id,
            p.name,
            p.price,
            ci.quantity,
            (p.price * ci.quantity) AS line_total
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = :user_id
         ORDER BY ci.id DESC"
    );
       
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(["message" => "Invalid request method"], 400);
}

    $stmt->execute([':user_id' => $user->id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = 0;

    foreach ($items as $item) {
        $total += (float) $item['line_total'];
    }

    jsonResponse([
        "message" => "Cart retrieved successfully",
        "items" => $items,
        "total" => round($total, 2)
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    jsonResponse(["message" => "Database error"], 500);
}