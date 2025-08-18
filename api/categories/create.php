<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_response(["message" => "Method not allowed"], 405);
}


$ctype = $_SERVER['CONTENT_TYPE'] ?? '';
$d = (stripos($ctype, 'application/json') !== false) ? json_input() : $_POST;

$name = trim($d['name'] ?? '');
$slug = trim($d['slug'] ?? '');


if ($name === '') {
  json_response(["message" => "name is required"], 400);
}


if ($slug === '') {
  $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
  $slug = trim($slug, '-');
  if ($slug === '') $slug = 'cat';
}


$check = $pdo->prepare("SELECT 1 FROM categories WHERE slug = ?");
$newSlug = $slug;
$i = 2;
while (true) {
  $check->execute([$newSlug]);
  if (!$check->fetch()) break;
  $newSlug = $slug . '-' . $i++;
}
$slug = $newSlug;


$ins = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?) RETURNING id, name, slug, parent_id");
$ins->execute([$name, $slug]);
$cat = $ins->fetch();

json_response(["message" => "created", "category" => $cat], 201);
