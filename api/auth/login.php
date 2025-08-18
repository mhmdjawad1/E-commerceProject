<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(["message"=>"Method not allowed"], 405);

$ctype = $_SERVER['CONTENT_TYPE'] ?? '';
$d = (stripos($ctype, 'application/json') !== false) ? json_input() : $_POST;

$email = trim($d['email'] ?? '');
$password = (string)($d['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
  json_response(["message"=>"Validation failed"], 400);
}

$stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ?");
$stmt->execute([$email]);
$u = $stmt->fetch();

if (!$u || !password_verify($password, $u['password_hash'])) {
  json_response(["message"=>"Invalid credentials"], 401);
}

$secret  = 'change_this_super_secret';
$payload = ["id"=>(int)$u['id'], "email"=>$u['email'], "role"=>$u['role'], "exp"=> time() + 7*24*60*60];
$token   = jwt_sign($payload, $secret);

json_response([
  "id"    => (int)$u['id'],
  "name"  => $u['name'],
  "email" => $u['email'],
  "role"  => $u['role'],
  "token" => $token
]);
