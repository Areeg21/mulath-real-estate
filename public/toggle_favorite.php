<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$u = current_user();
$pid = (int)($_POST['property_id'] ?? 0);
$from = $_POST['from'] ?? (BASE_URL . '/index.php'); // رجوع للمصدر

if ($pid <= 0) { flash('طلب غير صالح'); header('Location: ' . $from); exit; }

if (is_favorite($pdo, $u['id'], $pid)) {
  remove_favorite($pdo, $u['id'], $pid);
  flash('تمت الإزالة من المفضّلة.');
} else {
  add_favorite($pdo, $u['id'], $pid);
  flash('تمت الإضافة إلى المفضّلة.');
}

header('Location: ' . $from);
exit;
