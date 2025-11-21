<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

$apptId = (int)($_POST['appointment_id'] ?? 0);
$action = $_POST['action'] ?? '';
$from   = $_POST['from'] ?? (BASE_URL . '/profile.php');

if ($apptId <= 0) {
  flash('طلب غير صالح.');
  header('Location: ' . $from);
  exit;
}

// تأكد أن الموعد يخص هذا المالك
$st = $pdo->prepare("SELECT owner_id FROM appointments WHERE id = ?");
$st->execute([$apptId]);
$row = $st->fetch(PDO::FETCH_ASSOC);

if (!$row || (int)$row['owner_id'] !== (int)$u['id']) {
  flash('غير مصرح لك بالتعامل مع هذا الطلب.');
  header('Location: ' . $from);
  exit;
}

// تحديد الحالة الجديدة
$status = null;
if ($action === 'accept')      $status = 'accepted';
elseif ($action === 'reject')  $status = 'rejected';
elseif ($action === 'complete')$status = 'completed';

if ($status === null) {
  flash('إجراء غير معروف.');
  header('Location: ' . $from);
  exit;
}

// تحديث الحالة
$up = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
$up->execute([$status, $apptId]);

$msg = 'تم تحديث حالة طلب الزيارة.';
if ($status === 'accepted')  $msg = 'تم قبول طلب الزيارة.';
if ($status === 'rejected')  $msg = 'تم رفض طلب الزيارة.';
if ($status === 'completed') $msg = 'تم تعليم الزيارة كمكتملة.';

flash($msg);
header('Location: ' . $from);
exit;
