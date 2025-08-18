<?php
function json_input() {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}
function json_response($data, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json');
  echo json_encode($data);
  exit;
}

// ======= Tiny HS256 JWT helper (dev) =======
function base64url($s) {
  return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}
function jwt_sign(array $payload, string $secret, string $alg = 'HS256') {
  $header = ['alg' => $alg, 'typ' => 'JWT'];
  $h = base64url(json_encode($header));
  $p = base64url(json_encode($payload));
  $sig = base64url(hash_hmac('sha256', "$h.$p", $secret, true));
  return "$h.$p.$sig";
}
function jwt_verify(string $token, string $secret) {
  $parts = explode('.', $token);
  if (count($parts) !== 3) throw new Exception('Malformed JWT');
  [$h, $p, $s] = $parts;
  $calc = base64url(hash_hmac('sha256', "$h.$p", $secret, true));
  if (!hash_equals($calc, $s)) throw new Exception('Bad signature');
  $payload = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
  if (!$payload) throw new Exception('Bad payload');
  if (isset($payload['exp']) && time() > $payload['exp']) throw new Exception('Expired');
  return $payload;
}

function require_auth() {
  $headers = getallheaders();
  $hdr = $headers['Authorization'] ?? $headers['authorization'] ?? '';
  if (stripos($hdr, 'Bearer ') !== 0) json_response(["message"=>"Missing token"], 401);
  $token = substr($hdr, 7);
  $secret = 'change_this_super_secret'; // move to env if you want
  try {
    return jwt_verify($token, $secret);
  } catch (Exception $e) {
    json_response(["message"=>"Invalid token","error"=>$e->getMessage()], 401);
  }
}
function is_admin($user) { return (($user['role'] ?? 'USER') === 'ADMIN'); }
