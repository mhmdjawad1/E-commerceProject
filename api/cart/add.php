<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(["message" => "Method not allowed"], 405);
$user = require_auth();

$d = json_input();
$productId = (int)($d['productId'] ?? 0);
$quantity  = (int)($d['quantity']  ?? 0);
if ($productId <= 0 || $quantity <= 0) json_response(["message" => "Bad input"], 400);

try {
  $pdo->beginTransaction();

  // Ensure ACTIVE cart (lock row to avoid race)
  $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = $1 AND status = 'ACTIVE' FOR UPDATE");
  $stmt->execute([$user['id']]);
  $cart = $stmt->fetch();
  if (!$cart) {
    $ins = $pdo->prepare("INSERT INTO carts (user_id) VALUES ($1) RETURNING id");
    $ins->execute([$user['id']]);
    $cartId = (int)$ins->fetchColumn();
  } else {
    $cartId = (int)$cart['id'];
  }

  // Lock product row; read stock & price
  $p = $pdo->prepare("SELECT price, stock FROM products WHERE id = $1 FOR UPDATE");
  $p->execute([$productId]);
  $prod = $p->fetch();
  if (!$prod) throw new Exception("Product not found");
  if ((int)$prod['stock'] < $quantity) throw new Exception("Insufficient stock");

  // Upsert cart item (lock item row if exists)
  $ciSel = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id=$1 AND product_id=$2 FOR UPDATE");
  $ciSel->execute([$cartId, $productId]);
  $ci = $ciSel->fetch();
  $unit = (float)$prod['price'];

  if ($ci) {
    $newQty = (int)$ci['quantity'] + $quantity;
    $upd = $pdo->prepare("UPDATE cart_items SET quantity=$1, unit_price=$2 WHERE id=$3");
    $upd->execute([$newQty, $unit, $ci['id']]);
  } else {
    $ins = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity, unit_price) VALUES ($1,$2,$3,$4)");
    $ins->execute([$cartId, $productId, $quantity, $unit]);
  }

  $pdo->commit();
  json_response(["cartId" => $cartId], 201);
} catch (Exception $e) {
  $pdo->rollBack();
  json_response(["message" => $e->getMessage()], 400);
}
