<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message" => "Method not allowed"], 405);
$user = require_auth();

$stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id=$1 AND status='ACTIVE'");
$stmt->execute([$user['id']]);
$cart = $stmt->fetch();
if (!$cart) json_response(["cartId" => null, "items" => [], "total" => 0]);

$cid = (int)$cart['id'];
$items = $pdo->prepare("
  SELECT ci.id, ci.product_id, p.name, ci.quantity, ci.unit_price,
         (ci.quantity * ci.unit_price) AS line_total
  FROM cart_items ci
  JOIN products p ON p.id = ci.product_id
  WHERE ci.cart_id = $1
");
$items->execute([$cid]);
$rows = $items->fetchAll();

$total = 0.0;
foreach ($rows as $r) $total += (float)$r['line_total'];

json_response(["cartId" => $cid, "items" => $rows, "total" => $total]);
