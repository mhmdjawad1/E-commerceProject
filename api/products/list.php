<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message"=>"Method not allowed"], 405);
$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = max(1, min(100, (int)($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = TRUE
        ORDER BY p.created_at DESC
        LIMIT $1 OFFSET $2";
$stmt = $pdo->prepare($sql);
$stmt->execute([$limit, $offset]);
json_response($stmt->fetchAll());
