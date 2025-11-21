
<?php require_once __DIR__ . '/../../includes/header.php'; require_role('advisor');
$uid = current_user()['id'];
$msgs = $pdo->prepare("SELECT am.*, u.name seeker_name, u.email seeker_email FROM advisor_messages am JOIN users u ON u.id=am.seeker_id WHERE am.advisor_id=? ORDER BY am.created_at DESC");
$msgs->execute([$uid]); $inbox = $msgs->fetchAll();

$prefs = $pdo->query("SELECT sp.*, u.name, u.email FROM seeker_preferences sp JOIN users u ON u.id=sp.seeker_id ORDER BY sp.updated_at DESC")->fetchAll();
?>
<div class="card">
  <h2>Advisor Inbox</h2>
  <?php foreach($inbox as $m): ?>
    <div class="card">
      <div><strong><?= htmlspecialchars($m['subject'] ?? '(no subject)') ?></strong></div>
      <div>From: <?= htmlspecialchars($m['seeker_name']) ?> (<?= htmlspecialchars($m['seeker_email']) ?>)</div>
      <p><?= nl2br(htmlspecialchars($m['message'])) ?></p>
      <div class="badge"><?= htmlspecialchars($m['created_at']) ?></div>
    </div>
  <?php endforeach; if(!$inbox): ?><div>No messages.</div><?php endif; ?>
</div>

<div class="card">
  <h2>Client Preferences</h2>
  <form class="row" method="get" action="/advisor/search_clients.php">
    <input class="input" name="city" placeholder="City">
    <input class="input" name="max_price" type="number" placeholder="Max Price">
    <input class="input" name="min_rooms" type="number" placeholder="Min Rooms">
    <button class="btn primary">Search clients</button>
  </form>
  <table class="table">
    <tr><th>Client</th><th>City</th><th>Price range</th><th>Min rooms</th><th>Min area</th></tr>
    <?php foreach($prefs as $p): ?>
      <tr>
        <td><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['email']) ?>)</td>
        <td><?= htmlspecialchars($p['city']) ?></td>
        <td><?= htmlspecialchars($p['min_price']) ?> - <?= htmlspecialchars($p['max_price']) ?></td>
        <td><?= (int)$p['min_rooms'] ?></td>
        <td><?= (int)$p['min_area'] ?></td>
      </tr>
    <?php endforeach; if(!$prefs): ?>
      <tr><td colspan="5">No preferences yet.</td></tr>
    <?php endif; ?>
  </table>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
