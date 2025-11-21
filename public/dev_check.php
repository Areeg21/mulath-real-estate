<?php
require_once __DIR__ . '/../includes/config.php';

$email = 'owner@aqari.local';
$pass  = '12345678';

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) { die("User not found"); }

echo "Found user: {$user['email']}<br>";

if (password_verify($pass, $user['password_hash'])) {
  echo "password_verify: OK";
} else {
  echo "password_verify: FAIL";
}
