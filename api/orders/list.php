<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message" => "Method not allowed"], 405);
$user = require_auth();

$stmt = $pdo->prepare("SELECT id, total_amount, status, created_at FROM orders WHERE user_id=$1 ORDER BY id DESC");
$stmt->execute([$user['id']]);
json_response($stmt->fetchAll());
