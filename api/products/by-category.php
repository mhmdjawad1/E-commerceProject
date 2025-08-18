<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message"=>"Method not allowed"], 405);
$cid = (int)($_GET['category_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE category_id = $1 AND is_active=TRUE ORDER BY id DESC");
$stmt->execute([$cid]);
json_response($stmt->fetchAll());
