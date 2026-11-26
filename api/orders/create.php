

<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$user = authenticateUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (
    !is_array($data) ||
    !isset($data['items']) ||
    !is_array($data['items']) ||
    empty($data['items'])
) {
    http_response_code(400);
    echo json_encode(['message' => 'At least one product is required']);
    exit;
}

// Validate and combine duplicate products
$items = [];

foreach ($data['items'] as $item) {
    if (
        !is_array($item) ||
        !isset($item['product_id'], $item['quantity']) ||
        filter_var($item['product_id'], FILTER_VALIDATE_INT) === false ||
        filter_var($item['quantity'], FILTER_VALIDATE_INT) === false ||
        (int) $item['product_id'] <= 0 ||
        (int) $item['quantity'] <= 0
    ) {
        http_response_code(400);
        echo json_encode([
            'message' => 'Each item must have a valid product_id and quantity'
        ]);
        exit;
    }

    $productId = (int) $item['product_id'];
    $quantity = (int) $item['quantity'];

    if (!isset($items[$productId])) {
        $items[$productId] = 0;
    }

    if ($quantity > PHP_INT_MAX - $items[$productId]) {
        http_response_code(400);
        echo json_encode(['message' => 'Total quantity is too large']);
        exit;
    }

    $items[$productId] += $quantity;
}

ksort($items);

// Prepare request hash including coupon code
$couponCode = isset($data['coupon_code'])
    ? strtoupper(trim($data['coupon_code']))
    : null;

$requestJson = json_encode([
    'items' => $items,
    'coupon_code' => $couponCode
]);

if ($requestJson === false) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid request data']);
    exit;
}

$requestHash = hash('sha256', $requestJson);

// Get Idempotency-Key
$key = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';

if ($key === '' || strlen($key) > 255) {
    http_response_code(400);
    echo json_encode([
        'message' => 'Idempotency-Key header is required'
    ]);
    exit;
}

try {

    $pdo->beginTransaction();

    // Check previous request
    $check = $pdo->prepare(
        "SELECT request_hash, order_id, status, response_json
         FROM idempotency_records
         WHERE user_id = :user_id AND `key` = :key
         FOR UPDATE"
    );

    $check->execute([
        ':user_id' => (int) $user->user_id,
        ':key' => $key
    ]);

    $oldRequest = $check->fetch(PDO::FETCH_ASSOC);

    if ($oldRequest) {

        if (!hash_equals($oldRequest['request_hash'], $requestHash)) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode([
                'message' => 'This Idempotency-Key was already used with different data'
            ]);
            exit;
        }

        if (
            $oldRequest['status'] === 'completed' &&
            !empty($oldRequest['response_json'])
        ) {
            $pdo->commit();
            http_response_code(200);
            echo $oldRequest['response_json'];
            exit;
        }

        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            'message' => 'This request is already being processed'
        ]);
        exit;
    }

    $subtotal = 0;
    $orderItems = [];

    // Check products and stock
    foreach ($items as $productId => $quantity) {

        $stmt = $pdo->prepare(
            "SELECT id, name, price, stock
             FROM products
             WHERE id = :id
             FOR UPDATE"
        );

        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode([
                'message' => 'Product not found',
                'product_id' => $productId
            ]);
            exit;
        }

        if ($quantity > (int) $product['stock']) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode([
                'message' => 'Insufficient stock',
                'product_id' => $productId,
                'available_stock' => (int) $product['stock']
            ]);
            exit;
        }

        $price = (float) $product['price'];
        $subtotal += $price * $quantity;

        $orderItems[] = [
            'product_id' => (int) $productId,
            'quantity' => $quantity,
            'price' => $price
        ];

        $update = $pdo->prepare(
            "UPDATE products
             SET stock = stock - :quantity
             WHERE id = :id AND stock >= :quantity"
        );

        $update->execute([
            ':quantity' => $quantity,
            ':id' => $productId
        ]);

        if ($update->rowCount() !== 1) {
            throw new RuntimeException('Stock update failed');
        }
    }

    // Apply coupon
    $discount = 0;
    $couponId = null;

    if ($couponCode !== null && $couponCode !== '') {

        $couponStmt = $pdo->prepare(
            "SELECT *
             FROM coupons
             WHERE code = :code
             FOR UPDATE"
        );

        $couponStmt->execute([':code' => $couponCode]);
        $coupon = $couponStmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$coupon ||
            (int) $coupon['is_active'] !== 1 ||
            strtotime($coupon['starts_at']) > time() ||
            strtotime($coupon['ends_at']) < time()
        ) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode([
                'message' => 'Invalid or expired coupon'
            ]);
            exit;
        }

        if ($subtotal < (float) $coupon['min_order_total']) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode([
                'message' => 'Minimum order total not reached'
            ]);
            exit;
        }

        if ($coupon['type'] === 'percentage') {
            $discount = $subtotal * ((float) $coupon['value'] / 100);
        } elseif ($coupon['type'] === 'fixed') {
            $discount = (float) $coupon['value'];
        }

        $discount = min($discount, $subtotal);
        $couponId = (int) $coupon['id'];
    }

    $subtotal = round($subtotal, 2);
    $discount = round($discount, 2);
    $totalPrice = round($subtotal - $discount, 2);

    // Create order
    $stmt = $pdo->prepare(
        "INSERT INTO orders
         (user_id, subtotal, discount, coupon_id, total_price, status)
         VALUES
         (:user_id, :subtotal, :discount, :coupon_id, :total_price, :status)"
    );

    $stmt->execute([
        ':user_id' => (int) $user->user_id,
        ':subtotal' => $subtotal,
        ':discount' => $discount,
        ':coupon_id' => $couponId,
        ':total_price' => $totalPrice,
        ':status' => 'pending'
    ]);

    $orderId = (int) $pdo->lastInsertId();

    // Save order items
    $stmt = $pdo->prepare(
        "INSERT INTO order_items
         (order_id, product_id, quantity, unit_price, line_total)
         VALUES
         (:order_id, :product_id, :quantity, :unit_price, :line_total)"
    );

    foreach ($orderItems as $item) {
        $stmt->execute([
            ':order_id' => $orderId,
            ':product_id' => $item['product_id'],
            ':quantity' => $item['quantity'],
            ':unit_price' => $item['price'],
            ':line_total' => $item['price'] * $item['quantity']
        ]);
    }

    // Save initial order status
    $stmt = $pdo->prepare(
        "INSERT INTO order_status_history
         (order_id, actor_id, from_status, to_status)
         VALUES (:order_id, :actor_id, :from_status, :to_status)"
    );

    $stmt->execute([
        ':order_id' => $orderId,
        ':actor_id' => (int) $user->user_id,
        ':from_status' => null,
        ':to_status' => 'pending'
    ]);

    // Prepare response
    $response = [
        'message' => 'Order created successfully',
        'order_id' => $orderId,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'coupon_id' => $couponId,
        'total_price' => $totalPrice,
        'status' => 'pending',
        'items' => $orderItems
    ];

    $responseJson = json_encode($response);

    if ($responseJson === false) {
        throw new RuntimeException('Could not encode response');
    }

    // Save idempotency record
    $stmt = $pdo->prepare(
        "INSERT INTO idempotency_records
         (user_id, `key`, request_hash, order_id, status, response_json)
         VALUES
         (:user_id, :key, :request_hash, :order_id, :status, :response_json)"
    );

    $stmt->execute([
        ':user_id' => (int) $user->user_id,
        ':key' => $key,
        ':request_hash' => $requestHash,
        ':order_id' => $orderId,
        ':status' => 'completed',
        ':response_json' => $responseJson
    ]);

    $pdo->commit();

    http_response_code(201);
    echo $responseJson;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Order creation failed: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'message' => 'An error occurred while creating the order'
    ]);
}


