
<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php
$where = []; $params = [];
if(!empty($_GET['q'])){ $where[] = "title LIKE ?"; $params[] = '%' . $_GET['q'] . '%'; }
if(!empty($_GET['city'])){ $where[] = "city = ?"; $params[] = $_GET['city']; }
if(!empty($_GET['min_price'])){ $where[] = "price >= ?"; $params[] = $_GET['min_price']; }
if(!empty($_GET['max_price'])){ $where[] = "price <= ?"; $params[] = $_GET['max_price']; }
if(!empty($_GET['rooms'])){ $where[] = "rooms >= ?"; $params[] = $_GET['rooms']; }
if(!empty($_GET['area'])){ $where[] = "area >= ?"; $params[] = $_GET['area']; }
$sql = "SELECT p.*, u.name owner_name FROM properties p JOIN users u ON u.id=p.owner_id";
if($where){ $sql .= " WHERE " . implode(" AND ", $where); }
$sql .= " ORDER BY p.created_at DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="card">
  <form class="row" method="get">
    <input class="input" type="text" name="q" placeholder="Search title..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
    <input class="input" type="text" name="city" placeholder="City (e.g., Riyadh)" value="<?= htmlspecialchars($_GET['city'] ?? '') ?>">
    <input class="input" type="number" name="min_price" placeholder="Min Price" step="1000" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
    <input class="input" type="number" name="max_price" placeholder="Max Price" step="1000" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
    <input class="input" type="number" name="rooms" placeholder="Min Rooms" value="<?= htmlspecialchars($_GET['rooms'] ?? '') ?>">
    <input class="input" type="number" name="area" placeholder="Min Area (m²)" value="<?= htmlspecialchars($_GET['area'] ?? '') ?>">
    <button class="btn primary">Filter</button>
  </form>
</div>
<?php foreach($rows as $r): 
  $pstmt = $pdo->prepare("SELECT file_path FROM property_photos WHERE property_id=? LIMIT 1");
  $pstmt->execute([$r['id']]); $photo = $pstmt->fetchColumn();
  if(!$photo) $photo = 'https://picsum.photos/seed/' . $r['id'] . '/320/240';
?>
  <div class="card prop-card">
    <img src="<?= htmlspecialchars($photo) ?>" alt="photo">
    <div>
      <h3><a href="/property.php?id=<?= $r['id'] ?>"><?= htmlspecialchars($r['title']) ?></a></h3>
      <div><?= htmlspecialchars($r['city'] ?? '') ?> — <strong><?= number_format($r['price']) ?></strong> SAR</div>
      <div><?= (int)$r['rooms'] ?> rooms · <?= (int)$r['area'] ?> m²</div>
      <div class="badge">Owner: <?= htmlspecialchars($r['owner_name']) ?></div>
    </div>
  </div>
<?php endforeach; if(!$rows): ?>
  <div class="card">No properties found.</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
