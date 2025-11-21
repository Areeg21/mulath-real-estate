<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
?>


<!doctype html><html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>مُلاذ</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/styles.css">
  <style>
    .brand img {
      height: 50px;              /* حجم الشعار */
      vertical-align: middle;
      margin-left: 6px;
      transition: transform 0.2s ease;
    }
    .brand img:hover {
      transform: scale(1.05);    /* تكبير بسيط عند المرور عليه */
    }
    .brand span {
      font-weight: 900;
      font-size: 1.4rem;
      letter-spacing: 0.5px;
      vertical-align: middle;
    }
  </style>
</head>
<body>
  <nav class="nav">
    <div class="container wrap">
      <a class="brand" href="<?= BASE_URL ?>/">
        <img src="<?= BASE_URL ?>/assets/img/logo.png.png" alt="مُلاذ">
        <span>مُلاذ</span>
      </a>

      <?php if(is_logged_in()): ?>
        <div class="menu">
          <a href="<?= BASE_URL ?>/">الصفحة الرئيسية</a>
          <a href="<?= BASE_URL ?>/services.php">الخدمات</a>
          <a href="<?= BASE_URL ?>/favorites.php">المفضلة</a>
          <a href="<?= BASE_URL ?>/profile.php">الملف الشخصي</a>
        </div>
        <div class="actions">
          <a class="btn" href="<?= BASE_URL ?>/logout.php">تسجيل خروج</a>
        </div>
      <?php else: ?>
        <div class="menu">
          <a href="<?= BASE_URL ?>/login.php">تسجيل الدخول</a>
          <a href="<?= BASE_URL ?>/register.php">حساب جديد</a>
        </div>
      <?php endif; ?>
    </div>
  </nav>

  <div class="container">
  <?php if($f=flash()): ?><div class="card flash"><?= htmlspecialchars($f) ?></div><?php endif; ?>
