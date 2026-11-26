
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/auth.php';

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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

    $checkStmt = $pdo->prepare(
        "SELECT id FROM categories WHERE id = :id"
    );

    $checkStmt->execute([':id' => $categoryId]);

    if (!$checkStmt->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(404);
        echo json_encode(["message" => "Category not found"]);
        exit;
    }

    $stmt = $pdo->prepare(
        "DELETE FROM categories WHERE id = :id"
    );

    $stmt->execute([':id' => $categoryId]);

    echo json_encode([
        "message" => "Category deleted successfully",
        "category_id" => $categoryId
    ]);

} catch (PDOException $e) {

    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode([
            "message" => "Category cannot be deleted because it is related to other records"
        ]);
        exit;
    }

    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["message" => "Database error"]);
}
