<?php

function jsonResponse($data, $status = 200)
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data);
    exit;
}

function getJsonBody()
{
    $data = json_decode(file_get_contents("php://input"));

    if (!is_object($data)) {
        jsonResponse(["message" => "Invalid JSON body"], 400);
    }

    return $data;
}

function requireLogin()
{
    $user = authenticateUser();

    if (!$user || empty($user->id)) {
        jsonResponse(["message" => "Unauthorized"], 401);
    }

    return $user;
}

function requireAdmin()
{
    $user = requireLogin();

    if (($user->role ?? null) !== 'admin') {
        jsonResponse(["message" => "Access denied. Admin only."], 403);
    }

    return $user;
}

function paginationParams()
{
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
    $limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);

    $page = $page && $page > 0 ? $page : 1;
    $limit = $limit && $limit > 0 ? min($limit, 100) : 10;

    return [
        'page' => $page,
        'limit' => $limit,
        'offset' => ($page - 1) * $limit
    ];
}