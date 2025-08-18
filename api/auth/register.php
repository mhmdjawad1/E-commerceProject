<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_response(["message" => "Method not allowed"], 405);
}

/* Accept JSON or form bodies */
$ctype = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($ctype, 'application/json') !== false) {
  $d = json_input();                 // reads php://input
} else {
  $d = $_POST;                       // fallback for form clients
}

$name     = trim($d['name'] ?? '');
$email    = trim($d['email'] ?? '');
$password = (string)($d['password'] ?? '');

if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
  json_response(["message" => "Validation failed: send name/email/password"], 400);
}

/* Check duplicate (PDO uses ? placeholders) */
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
  json_response(["message" => "Email already used"], 409);
}

/* Insert user */
$hash = password_hash($password, PASSWORD_BCRYPT);
$ins  = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?) RETURNING id");
$ins->execute([$name, $email, $hash]);
$id = (int)$ins->fetchColumn();

/* Make a simple JWT (dev secret—change it) */
$secret  = 'change_this_super_secret';
$payload = ["id" => $id, "email" => $email, "role" => "USER", "exp" => time() + 7*24*60*60];
$token   = jwt_sign($payload, $secret);

json_response(["id"=>$id, "name"=>$name, "email"=>$email, "role"=>"USER", "token"=>$token], 201);
