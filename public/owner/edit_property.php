<?php
// public/owner/edit_property.php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();

$u = current_user();
$propertyId = (int)($_GET['id'] ?? 0);

// 1) جلب العقار + التحقق من الملكية
$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->execute([$propertyId]);
$prop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prop) {
  flash('العقار غير موجود.');
  header('Location: ' . BASE_URL . '/profile.php'); exit;
}
if ((int)$prop['owner_id'] !== (int)$u['id']) {
  flash('غير مصرح لك بتعديل هذا العقار.');
  header('Location: ' . BASE_URL . '/profile.php'); exit;
}

// 2) معالجة الحفظ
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

  try {
    $pdo->beginTransaction();

    $upd = $pdo->prepare("
      UPDATE properties
      SET title=?, description=?, price=?, city=?, location=?, rooms=?, bathrooms=?, kitchens=?, area=?, tour_url=?, updated_at=NOW()
      WHERE id=? AND owner_id=?
    ");
    $upd->execute([$title,$desc,$price,$city,$loc,$rooms,$baths,$kits,$area,$tour,$propertyId,$u['id']]);

    // رفع صور إضافية (اختياري)
    if (!empty($_FILES['photos']) && !empty($_FILES['photos']['name'][0])) {
      // تستخدم دالتك التي تكتب في عمود file_path
      $savedCount = save_uploaded_photos($pdo, $propertyId, $_FILES['photos']);
    }

    $pdo->commit();
    flash('تم تحديث بيانات العقار بنجاح' . (isset($savedCount) && $savedCount ? " وإضافة {$savedCount} صورة" : ''));
    header('Location: ' . BASE_URL . '/profile.php'); exit;

  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('حدث خطأ أثناء التحديث: ' . $e->getMessage());
    header('Location: ' . BASE_URL . '/owner/edit_property.php?id=' . $propertyId); exit;
  }
}

// 3) جلب صور العقار الحالية (لعرضها فقط)
$photos = $pdo->prepare("SELECT id, file_path FROM property_photos WHERE property_id = ? ORDER BY id ASC");
$photos->execute([$propertyId]);
$photos = $photos->fetchAll(PDO::FETCH_ASSOC);

// الهيدر بعد التجهيز
require_once __DIR__ . '/../../includes/header.php';
?>
<section class="hero"><div class="container">
  <h1>تعديل العقار: <?= htmlspecialchars($prop['title']) ?></h1>
  <div class="subtitle">حدث بيانات عقارك وأضف صورًا جديدة إذا رغبت</div>
</div></section>

<div class="card" style="max-width:820px;margin:16px auto">
  <?php if($msg = flash()): ?>
    <div style="background:#fef3c7;color:#92400e;padding:10px;border-radius:8px;margin-bottom:10px;text-align:center;">
      <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <form class="grid" method="post" enctype="multipart/form-data">
    <label>العنوان</label>
    <input class="input" name="title" value="<?= htmlspecialchars($prop['title']) ?>" required>

    <label>الوصف</label>
    <textarea class="input" name="description" rows="3"><?= htmlspecialchars($prop['description']) ?></textarea>

    <div class="row">
      <div style="flex:1">
        <label>السعر (ر.س)</label>
        <input class="input" type="number" name="price" step="500" value="<?= (int)$prop['price'] ?>" required>
      </div>
      <div style="flex:1">
        <label>المدينة</label>
        <input class="input" name="city" value="<?= htmlspecialchars($prop['city']) ?>" required>
      </div>
      <div style="flex:1">
        <label>الموقع (الحي/الشارع)</label>
        <input class="input" name="location" value="<?= htmlspecialchars($prop['location']) ?>" required>
      </div>
    </div>

    <div class="row">
      <div style="flex:1">
        <label>غرف</label>
        <input class="input" type="number" name="rooms" value="<?= (int)$prop['rooms'] ?>" required>
      </div>
      <div style="flex:1">
        <label>حمّامات</label>
        <input class="input" type="number" name="bathrooms" value="<?= (int)$prop['bathrooms'] ?>" required>
      </div>
      <div style="flex:1">
        <label>مطابخ</label>
        <input class="input" type="number" name="kitchens" value="<?= (int)$prop['kitchens'] ?>" required>
      </div>
      <div style="flex:1">
        <label>المساحة (م²)</label>
        <input class="input" type="number" name="area" value="<?= (int)$prop['area'] ?>">
      </div>
    </div>

    <label>رابط جولة افتراضية (اختياري)</label>
    <input class="input" name="tour_url" value="<?= htmlspecialchars($prop['tour_url'] ?? '') ?>" placeholder="https://...">

    <hr style="border:none;height:1px;background:#e5e7eb;margin:16px 0">
    <label>أضف صورًا جديدة (اختياري)</label>
    <input type="file" name="photos[]" multiple accept="image/*">

    <button class="btn primary" type="submit">حفظ التغييرات</button>
    <a class="btn" href="<?= BASE_URL ?>/profile.php">رجوع</a>
  </form>
</div>

<?php if ($photos): ?>
<div class="card" style="max-width:820px;margin:16px auto">
  <h3>الصور الحالية</h3>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;">
    <?php foreach($photos as $ph):
      $img = BASE_URL . '/' . $ph['file_path'];
    ?>
      <div style="background:#0f172a;padding:8px;border-radius:10px;text-align:center;">
        <img src="<?= htmlspecialchars($img) ?>" style="width:100%;height:120px;object-fit:cover;border-radius:8px">
        <!-- بإمكاننا لاحقًا نضيف زر حذف للصورة -->
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
