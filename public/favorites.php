<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();
$u = current_user();

$sql = "
SELECT p.*,
  (SELECT ph.file_path FROM property_photos ph WHERE ph.property_id=p.id ORDER BY ph.id ASC LIMIT 1) AS cover_path
FROM favorites f
JOIN properties p ON p.id = f.property_id
WHERE f.user_id = ?
ORDER BY f.created_at DESC";
$rows = $pdo->prepare($sql); $rows->execute([$u['id']]);
$rows = $rows->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<section class="hero"><div class="container">
  <h1>المفضّلة</h1>
  <div class="subtitle">العقارات التي أعجبتك</div>
</div></section>

<div class="grid grid-4 container">
<?php if ($rows): foreach($rows as $r):
  $img = $r['cover_path'] ? (BASE_URL.'/'.$r['cover_path']) : ('https://picsum.photos/seed/'.($r['id']+77).'/640/440'); ?>
  <div class="card prop">
    <a href="<?= BASE_URL ?>/property.php?id=<?= (int)$r['id'] ?>">
      <img src="<?= htmlspecialchars($img) ?>" alt="">
    </a>
    <div class="row meta">
      <span class="tag"><?= htmlspecialchars($r['city'] ?: '—') ?> · <?= htmlspecialchars($r['location'] ?: '') ?></span>
      <span class="price"><?= number_format((int)$r['price']) ?> ر.س</span>
    </div>
    <div style="font-weight:700"><?= htmlspecialchars($r['title']) ?></div>
    <div class="meta">غرف: <?= (int)$r['rooms'] ?> · حمّامات: <?= (int)$r['bathrooms'] ?> · مطابخ: <?= (int)$r['kitchens'] ?> · مساحة: <?= (int)$r['area'] ?> م²</div>
    <div class="row" style="margin-top:10px">
      <a class="btn" href="<?= BASE_URL ?>/property.php?id=<?= (int)$r['id'] ?>">تفاصيل</a>
      <form method="post" action="<?= BASE_URL ?>/toggle_favorite.php">
        <input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="from" value="<?= BASE_URL ?>/favorites.php">
        <button class="btn" type="submit">إزالة من المفضّلة</button>
      </form>
    </div>
  </div>
<?php endforeach; else: ?>
  <div class="card">لا توجد عناصر في المفضّلة بعد.</div>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
