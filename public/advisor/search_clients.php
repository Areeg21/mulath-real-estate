
<?php require_once __DIR__ . '/../../includes/header.php'; require_role('advisor');
$where = []; $params = [];
if(!empty($_GET['city'])){ $where[] = "sp.city = ?"; $params[] = $_GET['city']; }
if(!empty($_GET['max_price'])){ $where[] = "sp.max_price <= ?"; $params[] = $_GET['max_price']; }
if(!empty($_GET['min_rooms'])){ $where[] = "sp.min_rooms >= ?"; $params[] = $_GET['min_rooms']; }
$sql = "SELECT sp.*, u.name, u.email FROM seeker_preferences sp JOIN users u ON u.id=sp.seeker_id";
if($where){ $sql .= " WHERE " . implode(" AND ", $where); }
$sql .= " ORDER BY sp.updated_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="card">
  <h2>Search Results</h2>
  <table class="table">
    <tr><th>Client</th><th>City</th><th>Price range</th><th>Min rooms</th><th>Min area</th></tr>
    <?php foreach($rows as $p): ?>
      <tr>
        <td><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['email']) ?>)</td>
        <td><?= htmlspecialchars($p['city']) ?></td>
        <td><?= htmlspecialchars($p['min_price']) ?> - <?= htmlspecialchars($p['max_price']) ?></td>
        <td><?= (int)$p['min_rooms'] ?></td>
        <td><?= (int)$p['min_area'] ?></td>
      </tr>
    <?php endforeach; if(!$rows): ?>
      <tr><td colspan="5">No matches.</td></tr>
    <?php endif; ?>
  </table>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
