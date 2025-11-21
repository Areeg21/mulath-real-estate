<?php
// public/advisor_reply.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

// لازم يكون مستشار
if (($u['role'] ?? '') !== 'advisor') {
  flash('غير مصرح لك بتنفيذ هذه العملية.');
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

$reqId  = (int)($_POST['request_id'] ?? 0);
$reply  = trim($_POST['advisor_reply'] ?? '');
$from   = $_POST['from'] ?? (BASE_URL . '/profile.php');

if ($reqId <= 0) {
  flash('طلب غير معروف.');
  header('Location: ' . $from);
  exit;
}

if ($reply === '') {
  flash('الرجاء كتابة الرد قبل الإرسال.');
  header('Location: ' . $from);
  exit;
}

// تأكد أن الطلب فعلاً يخص هذا المستشار
$check = $pdo->prepare("SELECT id FROM advisor_requests WHERE id = ? AND advisor_id = ?");
$check->execute([$reqId, $u['id']]);
if (!$check->fetchColumn()) {
  flash('لا يمكنك الرد على هذا الطلب.');
  header('Location: ' . $from);
  exit;
}

// تحديث الطلب بالرد
$upd = $pdo->prepare("
  UPDATE advisor_requests
  SET advisor_reply = ?, replied_at = NOW(), status = 'answered'
  WHERE id = ?
");
$upd->execute([$reply, $reqId]);

flash('تم حفظ ردك على طلب الاستشارة.');
header('Location: ' . $from);
exit;
