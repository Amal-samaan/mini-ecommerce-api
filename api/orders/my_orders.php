
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/api_helpers.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(["message" => "Method not allowed"], 405);
    }

    $user = requireLogin();
    $userId = $user->user_id;

    $pagination = paginationParams();

    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM orders WHERE user_id = :user_id"
    );

    $countStmt->execute([':user_id' => $userId]);
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT id, subtotal, discount, coupon_id,
                   total_price, status, created_at
            FROM orders
            WHERE user_id = :user_id
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);

    $stmt->bindValue(':user_id', $userId);
    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);

    $stmt->execute();

    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    jsonResponse([
        "message" => "Orders retrieved successfully",
        "orders" => $orders,
        "pagination" => [
            "page" => $pagination['page'],
            "limit" => $pagination['limit'],
            "total" => $total,
            "total_pages" => (int) ceil($total / $pagination['limit'])
        ]
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    jsonResponse(["message" => "Database error"], 500);
}

