
<?php require_once __DIR__ . '/../../includes/header.php'; require_role('owner');
$uid = current_user()['id'];
$stmt = $pdo->prepare("SELECT * FROM properties WHERE owner_id=? ORDER BY created_at DESC");
$stmt->execute([$uid]); $rows = $stmt->fetchAll();
?>
<div class="card">
  <h2>My Properties</h2>
  <a class="btn primary" href="/owner/add_property.php">Add New</a>
</div>
<?php foreach($rows as $r): ?>
  <div class="card">
    <h3><?= htmlspecialchars($r['title']) ?></h3>
    <div><?= htmlspecialchars($r['city']) ?> — <strong><?= number_format($r['price']) ?></strong> SAR</div>
    <div><?= (int)$r['rooms'] ?> rooms · <?= (int)$r['area'] ?> m²</div>
    <a class="btn" href="/owner/edit_property.php?id=<?= $r['id'] ?>">Edit</a>
  </div>
<?php endforeach; if(!$rows): ?>
  <div class="card">No properties yet.</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
