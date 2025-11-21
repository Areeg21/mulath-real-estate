<?php
// تحميل الإعدادات والدوال
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// تأكد من تسجيل الدخول قبل أي إخراج
require_login();
$u = current_user();

// استعلام واحد يجلب العقارات + أول صورة كغلاف (cover_path)
$sql = "
SELECT 
  p.*,
  u.name AS owner_name,
  (
    SELECT ph.file_path
    FROM property_photos ph
    WHERE ph.property_id = p.id
    ORDER BY ph.id ASC
    LIMIT 1
  ) AS cover_path
FROM properties p
JOIN users u ON u.id = p.owner_id
ORDER BY p.created_at DESC, p.id DESC
";
$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// بعد تجهيز البيانات اطبع الهيدر
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero"><div class="container">
  <h1>استكشف العقارات المتاحة</h1>
  <div class="subtitle">تصفّح العروض أو خَلّنا نرشّح لك الأقرب لمواصفاتك</div>
  <div class="row" style="margin-top:14px">
    <a class="btn primary" href="<?= BASE_URL ?>/match.php">اختر العقار اللي يناسبك</a>
  </div>
</div></section>

<div class="grid grid-4" style="margin-top:18px;">
<?php if ($rows): ?>
  <?php foreach ($rows as $r):

    $imgUrl = !empty($r['cover_path'])
      ? (BASE_URL . '/' . $r['cover_path'])
      : (BASE_URL . '/assets/img/placeholder.jpg');

    // حالة المفضّلة
    $liked = is_favorite($pdo, (int)$u['id'], (int)$r['id']);
    $back  = BASE_URL . '/index.php';

    // حالة المقارنة (قائمة في السيشن)
    $compareList = $_SESSION['compare'] ?? [];
    $inCompare   = in_array((int)$r['id'], $compareList, true);
  ?>
    <div class="card prop">
      <a href="<?= BASE_URL ?>/property.php?id=<?= (int)$r['id'] ?>">
        <img 
          src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>" 
          alt="صورة العقار"
          style="width:100%;height:200px;object-fit:cover;border-radius:14px;">
      </a>

      <div class="row meta">
        <span class="tag">
          <?= htmlspecialchars($r['city'] ?: '—') ?> · <?= htmlspecialchars($r['location'] ?: '') ?>
        </span>
        <span class="price"><?= number_format((int)$r['price']) ?> ر.س</span>
      </div>

      <a style="font-weight:700" href="<?= BASE_URL ?>/property.php?id=<?= (int)$r['id'] ?>">
        <?= htmlspecialchars($r['title']) ?>
      </a>

      <div class="meta">
        غرف: <?= (int)$r['rooms'] ?> · حمّامات: <?= (int)$r['bathrooms'] ?> · مطابخ: <?= (int)$r['kitchens'] ?> · مساحة: <?= (int)$r['area'] ?> م²
      </div>

      <div class="row" style="margin-top:10px; gap:8px;">
        <a class="btn" href="<?= BASE_URL ?>/property.php?id=<?= (int)$r['id'] ?>">تفاصيل</a>


        <!-- زر المفضّلة -->
        <form method="post" action="<?= BASE_URL ?>/toggle_favorite.php">
          <input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
          <input type="hidden" name="from" value="<?= htmlspecialchars($back, ENT_QUOTES, 'UTF-8') ?>">
          <button class="btn" type="submit">
            <?= $liked ? 'إزالة من المفضّلة' : 'إضافة للمفضّلة' ?>
          </button>
        </form>

        <!-- زر المقارنة -->
        <form method="post" action="<?= BASE_URL ?>/toggle_compare.php">
          <input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
          <input type="hidden" name="from" value="<?= htmlspecialchars($back, ENT_QUOTES, 'UTF-8') ?>">
          <button class="btn" type="submit">
            <?= $inCompare ? 'إزالة من المقارنة' : 'إضافة للمقارنة' ?>
          </button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
<?php else: ?>
  <div class="card">لا توجد عقارات بعد.</div>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
