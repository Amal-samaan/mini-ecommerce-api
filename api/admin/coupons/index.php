
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/auth.php';

try {

    $user = authenticateUser();

    if (($user->role ?? null) !== 'admin') {
        http_response_code(403);
        echo json_encode(["message" => "Access denied. Admin only."]);
        exit;
    }

    $method = $_SERVER['REQUEST_METHOD'];

    // عرض جميع الكوبونات
    if ($method === 'GET') {

        $stmt = $pdo->query(
            "SELECT * FROM coupons ORDER BY id DESC"
        );

        $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "message" => "Coupons retrieved successfully",
            "count" => count($coupons),
            "coupons" => $coupons
        ]);

        exit;
    }

    // إنشاء كوبون جديد
    if ($method === 'POST') {

        $data = json_decode(file_get_contents("php://input"));

        if (!is_object($data)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid JSON body"]);
            exit;
        }

        $code = strtoupper(trim($data->code ?? ''));
        $type = $data->type ?? '';
        $value = $data->value ?? null;
        $minOrder = $data->min_order_total ?? 0;
        $startsAt = $data->starts_at ?? '';
        $endsAt = $data->ends_at ?? '';

        if (
            $code === '' ||
            !in_array($type, ['fixed', 'percentage'], true) ||
            !is_numeric($value) ||
            !is_numeric($minOrder) ||
            $value <= 0 ||
            $minOrder < 0 ||
            $startsAt === '' ||
            $endsAt === ''
        ) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid coupon data"]);
            exit;
        }

        if ($type === 'percentage' && $value > 100) {
            http_response_code(400);
            echo json_encode(["message" => "Percentage cannot exceed 100"]);
            exit;
        }

        if (strtotime($startsAt) === false ||
            strtotime($endsAt) === false ||
            strtotime($endsAt) <= strtotime($startsAt)) {

            http_response_code(400);
            echo json_encode(["message" => "Invalid coupon dates"]);
            exit;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO coupons
            (code, type, value, min_order_total, starts_at, ends_at, is_active)
            VALUES
            (:code, :type, :value, :min_order, :starts_at, :ends_at, 1)"
        );

        $stmt->execute([
            ':code' => $code,
            ':type' => $type,
            ':value' => $value,
            ':min_order' => $minOrder,
            ':starts_at' => $startsAt,
            ':ends_at' => $endsAt
        ]);

        http_response_code(201);

        echo json_encode([
            "message" => "Coupon created successfully",
            "coupon_id" => (int) $pdo->lastInsertId(),
            "code" => $code
        ]);

        exit;
    }

    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);

} catch (PDOException $e) {

    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(["message" => "Coupon code already exists"]);
        exit;
    }

    error_log($e->getMessage());

    http_response_code(500);
    echo json_encode(["message" => "Database error"]);
}
