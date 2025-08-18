<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(["message" => "Method not allowed"], 405);
$user = require_auth();

try {
  $pdo->beginTransaction();

  $c = $pdo->prepare("SELECT id FROM carts WHERE user_id=$1 AND status='ACTIVE' FOR UPDATE");
  $c->execute([$user['id']]);
  $cart = $c->fetch();
  if (!$cart) throw new Exception("Cart is empty");
  $cid = (int)$cart['id'];

  $q = $pdo->prepare("
    SELECT ci.product_id, ci.quantity, ci.unit_price, p.stock
    FROM cart_items ci
    JOIN products p ON p.id = ci.product_id
    WHERE ci.cart_id = $1
    FOR UPDATE
  ");
  $q->execute([$cid]);
  $rows = $q->fetchAll();
  if (!$rows) throw new Exception("Cart has no items");

  foreach ($rows as $it) {
    if ((int)$it['stock'] < (int)$it['quantity']) {
      throw new Exception("Insufficient stock for product " . $it['product_id']);
    }
  }

  $total = 0.0;
  foreach ($rows as $it) $total += (float)$it['unit_price'] * (int)$it['quantity'];

  $insOrder = $pdo->prepare("INSERT INTO orders (user_id, total_amount) VALUES ($1,$2) RETURNING id");
  $insOrder->execute([$user['id'], $total]);
  $orderId = (int)$insOrder->fetchColumn();

  $insItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES ($1,$2,$3,$4)");
  $decStock = $pdo->prepare("UPDATE products SET stock = stock - $1 WHERE id = $2");
  foreach ($rows as $it) {
    $insItem->execute([$orderId, $it['product_id'], $it['quantity'], $it['unit_price']]);
    $decStock->execute([$it['quantity'], $it['product_id']]);
  }

  $pdo->prepare("DELETE FROM cart_items WHERE cart_id=$1")->execute([$cid]);
  $pdo->prepare("UPDATE carts SET status='ORDERED' WHERE id=$1")->execute([$cid]);

  $pdo->commit();
  json_response(["orderId" => $orderId, "total_amount" => $total], 201);
} catch (Exception $e) {
  $pdo->rollBack();
  json_response(["message" => $e->getMessage()], 400);
}
