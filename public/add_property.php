<?php
// 1) تحميل الإعدادات والدوال (بدون أي إخراج)
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// 2) إلزام تسجيل الدخول
require_login();

// 3) ترقية الدور تلقائياً لأول إضافة (اختياري)
$u = current_user();
if (($u['role'] ?? '') !== 'owner') {
  $pdo->prepare("UPDATE users SET role='owner' WHERE id=?")->execute([$u['id']]);
  $_SESSION['user']['role'] = 'owner';
}

// 4) معالجة الإرسال
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $title = trim($_POST['title'] ?? '');
  $desc  = trim($_POST['description'] ?? '');
  $price = (int)($_POST['price'] ?? 0);
  $city  = trim($_POST['city'] ?? '');
  $loc   = trim($_POST['location'] ?? '');
  $rooms = (int)($_POST['rooms'] ?? 1);
  $baths = (int)($_POST['bathrooms'] ?? 1);
  $kits  = (int)($_POST['kitchens'] ?? 1);
  $area  = (int)($_POST['area'] ?? 0);
  $tour  = trim($_POST['tour_url'] ?? '');

  $success = false;
  $errorMsg = '';
  $pid = null;
  $savedCount = 0;

  try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
      "INSERT INTO properties
       (owner_id,title,description,price,city,location,rooms,bathrooms,kitchens,area,tour_url)
       VALUES (?,?,?,?,?,?,?,?,?,?,?)"
    );
    $stmt->execute([$u['id'],$title,$desc,$price,$city,$loc,$rooms,$baths,$kits,$area,$tour]);

    $pid = (int)$pdo->lastInsertId();

    // رفع الصور (إن وُجدت) — الدالة تُسجل في جدول property_photos (عمود path)
    if (!empty($_FILES['photos']) && !empty($_FILES['photos']['name'][0])) {
      $savedCount = save_uploaded_photos($pdo, $pid, $_FILES['photos']); // ترجع عدد الصور المحفوظة
    }

    $pdo->commit();
    $success = true;

  } catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $errorMsg = $e->getMessage();
  }

  // 5) صفحة نتيجة (نجاح/فشل)
  ?>
  <!doctype html>
  <html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8">
    <title><?= $success ? 'تم إرسال العقار' : 'تعذّر إرسال العقار' ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
      body {font-family: system-ui, -apple-system, "Segoe UI", Tahoma, Arial; background:#f7f7f8; margin:0; padding:0;}
      .wrap {max-width: 560px; margin: 10vh auto; background:#fff; border-radius:16px; padding:28px; box-shadow:0 10px 30px rgba(0,0,0,.06);}
      .title {font-size:22px; margin-bottom:10px;}
      .msg {margin: 8px 0 20px; line-height:1.7;}
      .btns {display:flex; gap:10px; flex-wrap:wrap;}
      .btn {display:inline-block; padding:12px 18px; border-radius:12px; text-decoration:none; background:#111827; color:#fff;}
      .btn.secondary {background:#e5e7eb; color:#111827;}
      .code {background:#fff5f5; color:#b91c1c; padding:10px 12px; border-radius:10px; font-size:14px; overflow:auto; direction:ltr;}
    </style>
  </head>
  <body>
    <div class="wrap">
      <?php if ($success): ?>
        <div class="title">✅ تم إرسال العقار بنجاح</div>
        <div class="msg">
          تم حفظ بيانات العقار<?= $pid ? " (رقم #{$pid})" : '' ?><?= $savedCount ? " وحفظ {$savedCount} صورة." : " دون صور." ?>
        </div>
        <div class="btns">
          <a class="btn" href="<?= BASE_URL ?>/index.php">العودة للصفحة الرئيسية</a>
          <a class="btn secondary" href="<?= BASE_URL ?>/add_property.php">إضافة عقار آخر</a>
        </div>
      <?php else: ?>
        <div class="title">❌ تعذّر إرسال العقار</div>
        <div class="msg">حدث خطأ أثناء الحفظ. جرّب مرة أخرى أو تواصل مع الدعم.</div>
        <?php if (!empty($errorMsg)): ?>
          <div class="code"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <div class="btns">
          <a class="btn" href="<?= BASE_URL ?>/add_property.php">الرجوع</a>
          <a class="btn secondary" href="<?= BASE_URL ?>/index.php">الصفحة الرئيسية</a>
        </div>
      <?php endif; ?>
    </div>
  </body>
  </html>
  <?php
  exit;
}

// 6) واجهة النموذج (GET)
require_once __DIR__ . '/../includes/header.php';
?>
<section class="hero"><div class="container">
  <h1>إضافة عقار جديد</h1>
  <div class="subtitle">عبّئ الحقول التالية ثم ارفع الصور</div>
</div></section>

<div class="card" style="max-width:820px;margin:16px auto">
  <form class="grid" method="post" enctype="multipart/form-data">
    <label>العنوان</label>
    <input class="input" name="title" required>

    <label>الوصف</label>
    <textarea class="input" name="description" rows="3"></textarea>

    <div class="row">
      <div style="flex:1">
        <label>السعر (ر.س)</label>
        <input class="input" type="number" name="price" step="500" required>
      </div>
      <div style="flex:1">
        <label>المدينة</label>
        <input class="input" name="city" required>
      </div>
      <div style="flex:1">
        <label>الموقع (الحي/الشارع)</label>
        <input class="input" name="location" required>
      </div>
    </div>

    <div class="row">
      <div style="flex:1">
        <label>غرف</label>
        <input class="input" type="number" name="rooms" value="1" required>
      </div>
      <div style="flex:1">
        <label>حمّامات</label>
        <input class="input" type="number" name="bathrooms" value="1" required>
      </div>
      <div style="flex:1">
        <label>مطابخ</label>
        <input class="input" type="number" name="kitchens" value="1" required>
      </div>
      <div style="flex:1">
        <label>المساحة (م²)</label>
        <input class="input" type="number" name="area" value="0">
      </div>
    </div>

    <label>رابط جولة افتراضية (اختياري)</label>
    <input class="input" name="tour_url" placeholder="https://...">

    <label>صور العقار</label>
    <input type="file" name="photos[]" multiple accept="image/*">

    <button class="btn primary">حفظ العقار</button>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
