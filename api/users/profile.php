<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message"=>"Method not allowed"], 405);
$user = require_auth();

$stmt = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = $1");
$stmt->execute([$user['id']]);
json_response($stmt->fetch() ?: []);
