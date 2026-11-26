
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

    $categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$categoryId || $categoryId < 1) {
        http_response_code(400);
        echo json_encode(["message" => "Valid category ID is required"]);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"));

    if (!is_object($data)) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid JSON body"]);
        exit;
    }

    $checkStmt = $pdo->prepare(
        "SELECT id FROM categories WHERE id = :id"
    );

    $checkStmt->execute([':id' => $categoryId]);

    if (!$checkStmt->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(404);
        echo json_encode(["message" => "Category not found"]);
        exit;
    }

    $fields = [];
    $params = [':id' => $categoryId];

    if (isset($data->name)) {

        $name = trim($data->name);

        if ($name === '' || strlen($name) > 100) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid category name"]);
            exit;
        }

        $fields[] = "name = :name";
        $params[':name'] = $name;
    }

    if (isset($data->slug)) {

        $slug = trim($data->slug);

        if (
            $slug === '' ||
            strlen($slug) > 120 ||
            !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
        ) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid category slug"]);
            exit;
        }

        $fields[] = "slug = :slug";
        $params[':slug'] = $slug;
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode([
            "message" => "At least one field is required"
        ]);
        exit;
    }

    $sql = "UPDATE categories SET " .
           implode(", ", $fields) .
           " WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode([
        "message" => "Category updated successfully",
        "category_id" => $categoryId
    ]);

} catch (PDOException $e) {

    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode([
            "message" => "Category name or slug already exists"
        ]);
        exit;
    }

    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["message" => "Database error"]);
}
