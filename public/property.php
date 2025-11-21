<?php
// تحميل الإعدادات والدوال
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// تأكد من تسجيل الدخول
require_login();
$u = current_user();

// جلب رقم العقار من الـ URL
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  flash('العقار غير موجود.');
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

// جلب بيانات العقار + صاحب العقار
$stmt = $pdo->prepare("
  SELECT p.*, u.name AS owner_name, u.email AS owner_email
  FROM properties p
  JOIN users u ON u.id = p.owner_id
  WHERE p.id = ?
");
$stmt->execute([$id]);
$prop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prop) {
  flash('العقار غير موجود.');
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

// جلب تقييمات العقار
$revStmt = $pdo->prepare("
  SELECT r.*, u.name AS user_name
  FROM property_reviews r
  JOIN users u ON u.id = r.user_id
  WHERE r.property_id = ?
  ORDER BY r.created_at DESC
");
$revStmt->execute([$id]);
$reviews = $revStmt->fetchAll(PDO::FETCH_ASSOC);

// منع المالك من إرسال طلب زيارة أو الحجز
$isOwner  = ($u['id'] == $prop['owner_id']);
$isSeeker = (($u['role'] ?? '') === 'seeker');

// طلب زيارة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isSeeker && !$isOwner) {

  if (isset($_POST['visit_request'])) {
    $date  = $_POST['visit_date'] ?? '';
    $time  = $_POST['visit_time'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (!$date || !$time) {
      flash('الرجاء اختيار تاريخ ووقت للزيارة.');
    } else {
      $st = $pdo->prepare("
        INSERT INTO appointments (property_id, seeker_id, owner_id, visit_date, visit_time, notes)
        VALUES (?,?,?,?,?,?)
      ");
      $st->execute([
        $prop['id'],
        $u['id'],
        $prop['owner_id'],
        $date,
        $time,
        $notes
      ]);

      flash('تم إرسال طلب الزيارة لصاحب العقار.');
      header('Location: ' . BASE_URL . '/property.php?id=' . $prop['id']);
      exit;
    }
  }
}

require_once __DIR__ . '/../includes/header.php';

// جلب الصور
$imgs = $pdo->prepare("SELECT file_path FROM property_photos WHERE property_id = ?");
$imgs->execute([$id]);
$photos = $imgs->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="card">
  <h2><?= htmlspecialchars($prop['title']) ?></h2>

  <div class="meta" style="margin-bottom:4px">
    <?= htmlspecialchars($prop['city']) ?> —
    <strong><?= number_format((int)$prop['price']) ?></strong> ر.س
  </div>

  <div class="meta" style="margin-bottom:8px">
    غرف: <?= (int)$prop['rooms'] ?>
    · حمّامات: <?= (int)$prop['bathrooms'] ?>
    · مطابخ: <?= (int)$prop['kitchens'] ?>
    · مساحة: <?= (int)$prop['area'] ?> م²
  </div>

  <p><?= nl2br(htmlspecialchars($prop['description'])) ?></p>

  <?php if ($photos): ?>
    <div class="row" style="margin-top:10px;flex-wrap:wrap;gap:12px;">
      <?php foreach ($photos as $p):
        $src = BASE_URL . '/' . ltrim($p, '/');
      ?>
        <img src="<?= htmlspecialchars($src) ?>"
             style="width:260px;height:190px;object-fit:cover;
                    border-radius:10px;border:1px solid rgba(255,255,255,.08)">
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php if ($isSeeker && !$isOwner): ?>

  <!-- دردشة -->
  <div class="card" style="margin-top:16px;max-width:520px">
    <div class="row" style="justify-content:space-between;align-items:center">
      <div>
        <h3 style="margin:0 0 6px">التواصل مع المالك</h3>
        <div class="meta">مالك العقار: <?= htmlspecialchars($prop['owner_name']) ?></div>
      </div>
      <a class="btn primary"
         href="<?= BASE_URL ?>/chat.php?property_id=<?= (int)$prop['id'] ?>">
        دردشة مع المالك
      </a>
    </div>
  </div>

  <!-- الدفع -->
  <div class="card" style="margin-top:16px;max-width:520px">
    <h3>حجز هذا العقار</h3>
    <p class="meta" style="margin:8px 0 12px;">
      سيتم حفظ الحجز في ملفك الشخصي ويمكنك تقييم العقار لاحقًا.
    </p>
    <a class="btn primary"
       href="<?= BASE_URL ?>/book_property.php?property_id=<?= (int)$prop['id'] ?>">
      الانتقال إلى صفحة الدفع
    </a>
  </div>

  <!-- طلب زيارة -->
  <div class="card" style="margin-top:16px;max-width:520px">
    <h3>طلب زيارة للعقار</h3>
    <details style="margin-top:4px;">
      <summary class="btn primary" style="cursor:pointer;">طلب زيارة</summary>

      <div style="margin-top:12px;">
        <form method="post" class="grid" style="gap:10px">
          <div>
            <label>تاريخ الزيارة</label>
            <input class="input" type="date" name="visit_date" required>
          </div>
          <div>
            <label>وقت الزيارة</label>
            <input class="input" type="time" name="visit_time" required>
          </div>
          <div>
            <label>ملاحظات (اختياري)</label>
            <textarea class="input" name="notes" rows="3"></textarea>
          </div>
          <button class="btn primary" type="submit" name="visit_request">تأكيد طلب الزيارة</button>
        </form>
      </div>
    </details>
  </div>

<?php endif; ?>

<!-- تقييم العقار -->
<div class="card" style="margin-top:16px;max-width:720px;">
  <h3 style="margin-bottom:8px">تقييمات المستأجرين</h3>

  <?php if ($reviews): ?>
    <?php foreach ($reviews as $r): ?>
      <div style="padding:8px 0;border-bottom:1px solid rgba(148,163,184,.3);">
        <div class="meta" style="margin-bottom:4px;">
          <?= htmlspecialchars($r['user_name']) ?> · 
          <?= (int)$r['rating'] ?> ⭐ · 
          <?= htmlspecialchars($r['created_at']) ?>
        </div>

        <?php if (!empty($r['comment'])): ?>
          <div style="white-space:pre-line;">
            <?= nl2br(htmlspecialchars($r['comment'])) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="meta">لا توجد تقييمات بعد لهذا العقار.</div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
