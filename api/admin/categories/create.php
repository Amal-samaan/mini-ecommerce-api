
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/auth.php';

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

    $data = json_decode(file_get_contents("php://input"));

    if (!is_object($data)) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid JSON body"]);
        exit;
    }

    // Validate name and slug types
    if (
        !isset($data->name, $data->slug) ||
        !is_string($data->name) ||
        !is_string($data->slug)
    ) {
        http_response_code(400);
        echo json_encode([
            "message" => "Name and slug must be strings"
        ]);
        exit;
    }

    $name = trim($data->name);
    $slug = trim($data->slug);

    if ($name === '' || $slug === '') {
        http_response_code(400);
        echo json_encode([
            "message" => "Name and slug are required"
        ]);
        exit;
    }

    if (strlen($name) > 100 || strlen($slug) > 120) {
        http_response_code(400);
        echo json_encode([
            "message" => "Name or slug is too long"
        ]);
        exit;
    }

    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        http_response_code(400);
        echo json_encode([
            "message" => "Slug must contain lowercase letters, numbers and hyphens only"
        ]);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO categories (name, slug)
         VALUES (:name, :slug)"
    );

    $stmt->execute([
        ':name' => $name,
        ':slug' => $slug
    ]);

    http_response_code(201);

    echo json_encode([
        "message" => "Category created successfully",
        "category_id" => $pdo->lastInsertId(),
        "name" => $name,
        "slug" => $slug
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
