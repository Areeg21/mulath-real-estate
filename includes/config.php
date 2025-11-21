<?php
// ابدأ الجلسة مرة واحدة
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// عرّف BASE_URL مرة واحدة فقط (عدّل المسار لو اسم مجلدك غير aqari-php)
if (!defined('BASE_URL')) {
  define('BASE_URL', '/aqari-php/public');
}

// إعدادات الاتصال بقاعدة البيانات (تقرأ من المتغيرات البيئية لو وُجدت)
$DB_HOST = getenv('AQARI_DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('AQARI_DB_NAME') ?: 'aqari';
$DB_USER = getenv('AQARI_DB_USER') ?: 'root';
$DB_PASS = getenv('AQARI_DB_PASS') ?: '';

try {
  $pdo = new PDO(
    "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
    $DB_USER,
    $DB_PASS,
    [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    ]
  );
} catch (PDOException $e) {
  die('DB connection failed: ' . $e->getMessage());
}
