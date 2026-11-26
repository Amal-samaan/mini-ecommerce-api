

<?php

header("Content-Type: application/json");

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
        exit;
    }

    // التحقق من هوية المستخدم
    $user = authenticateUser();
    $userId = $user->user_id;

    $data = json_decode(file_get_contents("php://input"));

    if (!is_object($data)) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid JSON body"]);
        exit;
    }

    $orderId = $data->order_id ?? null;

    if (!is_int($orderId) || $orderId < 1) {
        http_response_code(400);
        echo json_encode(["message" => "Valid order ID is required"]);
        exit;
    }

    $pdo->beginTransaction();

    // البحث عن طلب العميل وقفل السجل أثناء التعديل
    $sql = "SELECT id, status
            FROM orders
            WHERE id = :order_id
              AND user_id = :user_id
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':order_id' => $orderId,
        ':user_id' => $userId
    ]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(["message" => "Order not found"]);
        exit;
    }

    // إلغاء الطلبات المعلقة فقط
    if ($order['status'] !== 'pending') {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode([
            "message" => "Only pending orders can be cancelled"
        ]);
        exit;
    }

     // إعادة المنتجات إلى المخزون
    $itemsStmt = $pdo->prepare(
     "SELECT product_id, quantity
      FROM order_items
      WHERE order_id = :order_id");

    $itemsStmt->execute([':order_id' => $orderId]);

    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    $stockStmt = $pdo->prepare(
      "UPDATE products
       SET stock = stock + :quantity
      WHERE id = :product_id");

foreach ($items as $item) {
    $stockStmt->execute([
        ':quantity' => (int) $item['quantity'],
        ':product_id' => (int) $item['product_id']
    ]);

    if ($stockStmt->rowCount() !== 1) {
        throw new RuntimeException('Stock restoration failed');
    }
}

    // تحديث حالة الطلب
    $updateSql = "UPDATE orders
                  SET status = 'cancelled'
                  WHERE id = :order_id
                    AND user_id = :user_id";

    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([
        ':order_id' => $orderId,
        ':user_id' => $userId
    ]);

    // تسجيل تغيير حالة الطلب
    $historySql = "INSERT INTO order_status_history
                   (order_id, actor_id, from_status, to_status, created_at)
                   VALUES
                   (:order_id, :actor_id, :from_status, :to_status, NOW())";

    $historyStmt = $pdo->prepare($historySql);
    $historyStmt->execute([
        ':order_id' => $orderId,
        ':actor_id' => $userId,
        ':from_status' => $order['status'],
        ':to_status' => 'cancelled'
    ]);

    $pdo->commit();

    echo json_encode([
        "message" => "Order cancelled successfully",
        "order_id" => $orderId,
        "status" => "cancelled"
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo json_encode([
        "message" => "An error occurred while cancelling the order"
    ]);
}
