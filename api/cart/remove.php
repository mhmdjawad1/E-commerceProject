<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') json_response(["message" => "Method not allowed"], 405);
$user = require_auth();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) json_response(["message" => "Bad id"], 400);

$sql = "
  DELETE FROM cart_items ci
  USING carts c
  WHERE ci.id = $1
    AND c.id = ci.cart_id
    AND c.user_id = $2
";
$pdo->prepare($sql)->execute([$id, $user['id']]);

http_response_code(204);
exit;
