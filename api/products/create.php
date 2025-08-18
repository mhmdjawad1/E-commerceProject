<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(["message"=>"Method not allowed"], 405);
$user = require_auth();
if (!is_admin($user)) json_response(["message"=>"Admin only"], 403);

$d = json_input();
$name = trim($d['name'] ?? '');
$price = (float)($d['price'] ?? 0);
$stock = (int)($d['stock'] ?? 0);
$category_id = (int)($d['category_id'] ?? 0);
$description = $d['description'] ?? null;
$images = $d['images'] ?? [];

if ($name === '' || $price < 0 || $category_id <= 0) json_response(["message"=>"Invalid input"], 400);

try {
  $pdo->beginTransaction();
  $ins = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id) VALUES ($1,$2,$3,$4,$5) RETURNING id");
  $ins->execute([$name, $description, $price, $stock, $category_id]);
  $pid = (int)$ins->fetchColumn();

  if (is_array($images)) {
    $imgIns = $pdo->prepare("INSERT INTO product_images (product_id, image_url, is_primary) VALUES ($1,$2,$3)");
    foreach ($images as $img) {
      $url = $img['image_url'] ?? '';
      if ($url !== '') $imgIns->execute([$pid, $url, !empty($img['is_primary'])]);
    }
  }
  $pdo->commit();
  json_response(["id"=>$pid], 201);
} catch (Exception $e) {
  $pdo->rollBack();
  json_response(["message"=>"Create failed","error"=>$e->getMessage()], 400);
}
