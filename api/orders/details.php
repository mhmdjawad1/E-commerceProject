<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message" => "Method not allowed"], 405);
$user = require_auth();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) json_response(["message" => "Bad id"], 400);

$o = $pdo->prepare("SELECT id, total_amount, status, created_at FROM orders WHERE id=$1 AND user_id=$2");
$o->execute([$id, $user['id']]);
$order = $o->fetch();
if (!$order) json_response(["message" => "Not found"], 404);

$items = $pdo->prepare("
  SELECT oi.product_id, p.name, oi.quantity, oi.unit_price,
         (oi.quantity * oi.unit_price) AS line_total
  FROM order_items oi
  JOIN products p ON p.id = oi.product_id
  WHERE oi.order_id = $1
");
$items->execute([$id]);
$order['items'] = $items->fetchAll();

json_response($order);
