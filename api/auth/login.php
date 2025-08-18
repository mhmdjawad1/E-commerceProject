<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(["message"=>"Method not allowed"], 405);
$d = json_input();
$email = trim($d['email'] ?? '');
$password = $d['password'] ?? '';

$stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = $1");
$stmt->execute([$email]);
$u = $stmt->fetch();
if (!$u || !password_verify($password, $u['password_hash'])) {
  json_response(["message"=>"Invalid credentials"], 401);
}

$secret = 'change_this_super_secret';
$payload = ["id"=>(int)$u['id'], "email"=>$u['email'], "role"=>$u['role'], "exp"=> time() + 7*24*60*60];
$token = jwt_sign($payload, $secret);

json_response([
  "id"=>(int)$u['id'],
  "name"=>$u['name'],
  "email"=>$u['email'],
  "role"=>$u['role'],
  "token"=>$token
]);
