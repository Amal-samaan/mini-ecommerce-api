<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/api_helpers.php';

try {
    $pagination = paginationParams();

    $where = [];
    $params = [];

    if (!empty($_GET['search'])) {
        $where[] = "p.name LIKE :search";
        $params[':search'] = '%' . $_GET['search'] . '%';
    }

    if (isset($_GET['category_id']) && $_GET['category_id'] !== '') {
        $where[] = "p.category_id = :category_id";
        $params[':category_id'] = (int) $_GET['category_id'];
    }

    if (isset($_GET['min_price']) && is_numeric($_GET['min_price'])) {
        $where[] = "p.price >= :min_price";
        $params[':min_price'] = $_GET['min_price'];
    }

    if (isset($_GET['max_price']) && is_numeric($_GET['max_price'])) {
        $where[] = "p.price <= :max_price";
        $params[':max_price'] = $_GET['max_price'];
    }

    $allowedSort = ['name', 'price', 'created_at', 'id'];
    $sort = $_GET['sort'] ?? 'id';

    if (!in_array($sort, $allowedSort, true)) {
        $sort = 'id';
    }

    $order = strtoupper($_GET['order'] ?? 'DESC');

    if (!in_array($order, ['ASC', 'DESC'], true)) {
        $order = 'DESC';
    }

    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM products p $sqlWhere"
    );
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT p.* FROM products p
         $sqlWhere
         ORDER BY p.$sort $order, p.id DESC
         LIMIT :limit OFFSET :offset"
    );

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);

    $stmt->execute();

    jsonResponse([
        "message" => "Products retrieved successfully",
        "data" => $stmt->fetchAll(PDO::FETCH_ASSOC),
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