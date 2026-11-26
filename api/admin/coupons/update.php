
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/auth.php';

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
        exit;
    }

    $user = authenticateUser();

    if (($user->role ?? null) !== 'admin') {
        http_response_code(403);
        echo json_encode(["message" => "Access denied. Admin only."]);
        exit;
    }

    $couponId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$couponId || $couponId < 1) {
        http_response_code(400);
        echo json_encode(["message" => "Valid coupon ID is required"]);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"));

    if (!is_object($data)) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid JSON body"]);
        exit;
    }

    $check = $pdo->prepare(
        "SELECT id FROM coupons WHERE id = :id"
    );

    $check->execute([':id' => $couponId]);

    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(404);
        echo json_encode(["message" => "Coupon not found"]);
        exit;
    }

    $fields = [];
    $params = [':id' => $couponId];

    if (isset($data->code)) {
        $code = strtoupper(trim($data->code));

        if ($code === '' || strlen($code) > 50) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid coupon code"]);
            exit;
        }

        $fields[] = "code = :code";
        $params[':code'] = $code;
    }

    if (isset($data->type)) {
        if (!in_array($data->type, ['fixed', 'percentage'], true)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid coupon type"]);
            exit;
        }

        $fields[] = "type = :type";
        $params[':type'] = $data->type;
    }

    if (isset($data->value)) {
        if (!is_numeric($data->value) || $data->value <= 0) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid coupon value"]);
            exit;
        }

        $fields[] = "value = :value";
        $params[':value'] = $data->value;
    }

    if (isset($data->min_order_total)) {
        if (!is_numeric($data->min_order_total) || $data->min_order_total < 0) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid minimum order total"]);
            exit;
        }

        $fields[] = "min_order_total = :min_order";
        $params[':min_order'] = $data->min_order_total;
    }

    if (isset($data->starts_at)) {
        if (strtotime($data->starts_at) === false) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid start date"]);
            exit;
        }

        $fields[] = "starts_at = :starts_at";
        $params[':starts_at'] = $data->starts_at;
    }

    if (isset($data->ends_at)) {
        if (strtotime($data->ends_at) === false) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid end date"]);
            exit;
        }

        $fields[] = "ends_at = :ends_at";
        $params[':ends_at'] = $data->ends_at;
    }

    if (isset($data->is_active)) {
        if (!in_array($data->is_active, [0, 1, true, false], true)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid active status"]);
            exit;
        }

        $fields[] = "is_active = :is_active";
        $params[':is_active'] = (int) $data->is_active;
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(["message" => "At least one field is required"]);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE coupons SET " . implode(", ", $fields) . " WHERE id = :id"
    );

    $stmt->execute($params);

    echo json_encode([
        "message" => "Coupon updated successfully",
        "coupon_id" => $couponId
    ]);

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
