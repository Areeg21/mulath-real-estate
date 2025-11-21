<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// إنهاء الجلسة (تسجيل الخروج)
session_start();
session_unset();
session_destroy();

// رسالة نجاح للمستخدم
session_start();
$_SESSION['flash'] = 'تم تسجيل الخروج بنجاح.';

// تحويل إلى صفحة تسجيل الدخول
header('Location: ' . BASE_URL . '/login.php');
exit;
