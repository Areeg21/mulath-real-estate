<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_login();

$u   = current_user();
$pid = (int)($_POST['id'] ?? 0);

if ($pid <= 0) { flash('طلب غير صالح'); header('Location: ' . BASE_URL . '/profile.php'); exit; }

if (!user_owns_property($pdo, (int)$u['id'], $pid)) {
  flash('ليس لديك صلاحية لحذف هذا العقار.');
  header('Location: ' . BASE_URL . '/profile.php'); exit;
}

// احذف صور القرص أولًا
delete_property_files($pdo, $pid);

// احذف من DB (سيحذف صور الع property_photos لو عندك ON DELETE CASCADE)
$pdo->prepare("DELETE FROM property_photos WHERE property_id=?")->execute([$pid]);
$pdo->prepare("DELETE FROM properties WHERE id=?")->execute([$pid]);

flash('تم حذف العقار بنجاح.');
header('Location: ' . BASE_URL . '/profile.php'); exit;
