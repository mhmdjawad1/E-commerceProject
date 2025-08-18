<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message"=>"Method not allowed"], 405);
$q = trim($_GET['q'] ?? '');
if ($q === '') json_response([]);

$sql = "
  SELECT id, name, price, stock, category_id
  FROM products
  WHERE to_tsvector('english', coalesce(name,'') || ' ' || coalesce(description,''))
        @@ plainto_tsquery('english', $1)
  LIMIT 50
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$q]);
json_response($stmt->fetchAll());
