



<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed']);
    exit;
}

$user = authenticateUser();

if (($user->role ?? null) !== 'admin') {
    http_response_code(403);
    echo json_encode(['message' => 'Access denied. Admin only.']);
    exit;
}

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId < 1) {
    http_response_code(400);
    echo json_encode(['message' => 'Valid order ID is required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'));

if (!is_object($data)) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid JSON body']);
    exit;
}

$status = $data->status ?? null;

$allowedStatuses = [
    'confirmed',
    'shipped',
    'delivered',
    'cancelled'
];

if (!is_string($status) || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode([
        'message' => 'Invalid status',
        'allowed_statuses' => $allowedStatuses
    ]);
    exit;
}

try {

    $pdo->beginTransaction();

    // Get and lock the order
    $stmt = $pdo->prepare(
        "SELECT id, user_id, status
         FROM orders
         WHERE id = :id
         FOR UPDATE"
    );

    $stmt->execute([':id' => $orderId]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $pdo->rollBack();

        http_response_code(404);
        echo json_encode(['message' => 'Order not found']);
        exit;
    }

    $oldStatus = $order['status'];

    // Prevent duplicate history records
    if ($oldStatus === $status) {
        $pdo->commit();

        echo json_encode([
            'message' => 'Order status is already set',
            'order_id' => $orderId,
            'status' => $status
        ]);
        exit;
    }

    // Define allowed transitions
    $transitions = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => []
    ];

    if (!in_array($status, $transitions[$oldStatus] ?? [], true)) {
        $pdo->rollBack();

        http_response_code(400);
        echo json_encode([
            'message' => 'Invalid order status transition',
            'from_status' => $oldStatus,
            'to_status' => $status
        ]);
        exit;
    }

    // Restore product stock when cancelling
    if ($status === 'cancelled') {

        $itemsStmt = $pdo->prepare(
            "SELECT product_id, quantity
             FROM order_items
             WHERE order_id = :order_id"
        );

        $itemsStmt->execute([':order_id' => $orderId]);

        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as $item) {

            $stockStmt = $pdo->prepare(
                "UPDATE products
                 SET stock = stock + :quantity
                 WHERE id = :product_id"
            );

            $stockStmt->execute([
                ':quantity' => (int) $item['quantity'],
                ':product_id' => (int) $item['product_id']
            ]);

            if ($stockStmt->rowCount() !== 1) {
                throw new RuntimeException('Stock restoration failed');
            }
        }
    }

    // Update order status
    $updateStmt = $pdo->prepare(
        "UPDATE orders
         SET status = :status
         WHERE id = :order_id"
    );

    $updateStmt->execute([
        ':status' => $status,
        ':order_id' => $orderId
    ]);

    // Save status history once
    $historyStmt = $pdo->prepare(
        "INSERT INTO order_status_history
         (order_id, actor_id, from_status, to_status, created_at)
         VALUES
         (:order_id, :actor_id, :from_status, :to_status, NOW())"
    );

    $historyStmt->execute([
        ':order_id' => $orderId,
        ':actor_id' => (int) $user->user_id,
        ':from_status' => $oldStatus,
        ':to_status' => $status
    ]);

    $pdo->commit();

    echo json_encode([
        'message' => 'Order status updated successfully',
        'order_id' => $orderId,
        'old_status' => $oldStatus,
        'status' => $status
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Order status update failed: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'message' => 'Database error'
    ]);
}

