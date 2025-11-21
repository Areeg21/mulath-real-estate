<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>الخدمات</h1>
    <div class="subtitle">اختر الخدمة التي تناسب احتياجك</div>
  </div>
</section>

<div class="container" style="margin-top:18px">
  <div class="grid" style="grid-template-columns: repeat(3, minmax(0,1fr)); gap:16px;">

    <!-- خدمة 1: البحث عن عقار مناسب -->
    <div class="card">
      <h3 style="margin-bottom:6px">ابحث عن عقار مناسب</h3>
      <p class="meta" style="margin:8px 0 14px;">
        أدخل تفضيلاتك ودع النظام يرشّح لك العقارات الأنسب.
      </p>
      <a class="btn primary" href="<?= BASE_URL ?>/match.php">ابدأ الآن</a>
    </div>

    <!-- خدمة 2: مقارنة العقارات -->
    <div class="card">
      <h3 style="margin-bottom:6px">مقارنة العقارات</h3>
      <p class="meta" style="margin:8px 0 14px;">
        اختر حتى 3 عقارات من الصفحة الرئيسية ثم قارن بينها جنبًا إلى جنب.
      </p>
      <a class="btn primary" href="<?= BASE_URL ?>/compare.php">فتح صفحة المقارنة</a>
    </div>

    <!-- خدمة 3: التواصل مع مستشار عقاري — تم تفعيلها -->
    <div class="card">
      <h3 style="margin-bottom:6px">التواصل مع مستشار عقاري</h3>
      <p class="meta" style="margin:8px 0 14px;">
        أرسل طلب استشارة وحدد الميزانية ونوع العقار، وسيتم التواصل معك لاحقًا.
      </p>
      <a class="btn primary" href="<?= BASE_URL ?>/contact_advisor.php">تواصل الآن</a>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
