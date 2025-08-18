<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') json_response(["message"=>"Method not allowed"], 405);
$user = require_auth();
if (!is_admin($user)) json_response(["message"=>"Admin only"], 403);

$id = (int)($_GET['id'] ?? 0);
$pdo->prepare("DELETE FROM products WHERE id=$1")->execute([$id]);
http_response_code(204);
exit;
