<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(["message"=>"Method not allowed"], 405);
$stmt = $pdo->query("SELECT id, name, slug, parent_id FROM categories ORDER BY name");
json_response($stmt->fetchAll());
