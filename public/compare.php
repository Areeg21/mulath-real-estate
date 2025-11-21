<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

$ids = $_SESSION['compare'] ?? [];
$ids = array_map('intval', $ids);
$ids = array_values(array_unique(array_filter($ids)));

$rows = [];

if ($ids) {
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $sql = "
    SELECT 
      p.*,
      (
        SELECT ph.file_path
        FROM property_photos ph
        WHERE ph.property_id = p.id
        ORDER BY ph.id ASC
        LIMIT 1
      ) AS cover_path
    FROM properties p
    WHERE p.id IN ($placeholders)
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($ids);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero"><div class="container">
  <h1>مقارنة العقارات</h1>
  <div class="subtitle">اختر حتى ثلاثة عقارات وقارن بينها جنبًا إلى جنب.</div>
</div></section>

<div class="container" style="margin-top:16px">
  <?php if (!$rows): ?>
    <div class="card">لا توجد عقارات في قائمة المقارنة بعد.</div>
  <?php else: ?>
    <div class="grid" style="grid-template-columns: repeat(<?= count($rows) ?>, minmax(0,1fr)); gap:16px;">
      <?php foreach ($rows as $r):
        $imgUrl = $r['cover_path']
          ? (BASE_URL . '/' . $r['cover_path'])
          : (BASE_URL . '/assets/img/placeholder.jpg');
      ?>
        <div class="card prop">
          <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
               alt="صورة العقار"
               style="width:100%;height:200px;object-fit:cover;border-radius:14px;">

          <div class="row meta">
            <span class="tag"><?= htmlspecialchars($r['city'] ?: '—') ?> · <?= htmlspecialchars($r['location'] ?: '') ?></span>
            <span class="price"><?= number_format((int)$r['price']) ?> ر.س</span>
          </div>

          <div style="font-weight:700;margin-bottom:4px">
            <?= htmlspecialchars($r['title']) ?>
          </div>

          <div class="meta" style="margin-bottom:8px">
            غرف: <?= (int)$r['rooms'] ?> · حمّامات: <?= (int)$r['bathrooms'] ?> · مطابخ: <?= (int)$r['kitchens'] ?> · مساحة: <?= (int)$r['area'] ?> م²
          </div>

          <div class="meta" style="font-size:13px;line-height:1.6;margin-bottom:8px;max-height:80px;overflow:auto;">
            <?= nl2br(htmlspecialchars($r['description'] ?: 'لا يوجد وصف')) ?>
          </div>

          <form method="post" action="<?= BASE_URL ?>/toggle_compare.php">
            <input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="from" value="<?= htmlspecialchars(BASE_URL . '/compare.php', ENT_QUOTES, 'UTF-8') ?>">
            <button class="btn" type="submit" style="width:100%">إزالة من المقارنة</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
