<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

$pid  = (int)($_POST['property_id'] ?? 0);
$from = $_POST['from'] ?? (BASE_URL . '/index.php');

if ($pid <= 0) {
  header('Location: ' . $from);
  exit;
}

if (!isset($_SESSION['compare']) || !is_array($_SESSION['compare'])) {
  $_SESSION['compare'] = [];
}

$compare = $_SESSION['compare'];
$pidInt  = (int)$pid;

if (in_array($pidInt, $compare, true)) {
  // إزالة من المقارنة
  $compare = array_values(array_diff($compare, [$pidInt]));
  $_SESSION['compare'] = $compare;
  flash('تمت إزالة العقار من قائمة المقارنة.');
} else {
  // حد أقصى 3 عقارات
  if (count($compare) >= 3) {
    flash('يمكنك مقارنة حتى 3 عقارات فقط في نفس الوقت.');
  } else {
    $compare[] = $pidInt;
    $_SESSION['compare'] = $compare;
    flash('تمت إضافة العقار إلى قائمة المقارنة.');
  }
}

header('Location: ' . $from);
exit;
