<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message"=>"Method not allowed"], 405);
$id = (int)($_GET['id'] ?? 0);

$p = $pdo->prepare("SELECT p.*, c.name AS category_name
                    FROM products p
                    JOIN categories c ON c.id=p.category_id
                    WHERE p.id = $1");
$p->execute([$id]);
$product = $p->fetch();
if (!$product) json_response(["message"=>"Not found"], 404);

$imgs = $pdo->prepare("SELECT id, image_url, is_primary FROM product_images WHERE product_id=$1 ORDER BY is_primary DESC, id");
$imgs->execute([$id]);
$product['images'] = $imgs->fetchAll();

json_response($product);
