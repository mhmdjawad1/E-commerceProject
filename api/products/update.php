<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') json_response(["message"=>"Method not allowed"], 405);
$user = require_auth();
if (!is_admin($user)) json_response(["message"=>"Admin only"], 403);

$id = (int)($_GET['id'] ?? 0);
$d = json_input();

$upd = $pdo->prepare("
  UPDATE products SET
    name        = COALESCE($1, name),
    description = COALESCE($2, description),
    price       = COALESCE($3, price),
    stock       = COALESCE($4, stock),
    category_id = COALESCE($5, category_id),
    updated_at  = now()
  WHERE id = $6
");
$upd->execute([
  $d['name'] ?? null,
  $d['description'] ?? null,
  $d['price'] ?? null,
  $d['stock'] ?? null,
  $d['category_id'] ?? null,
  $id
]);
json_response(["id"=>$id]);
