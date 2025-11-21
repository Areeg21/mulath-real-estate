
<?php require_once __DIR__ . '/../../includes/header.php'; require_role('seeker');
$uid = current_user()['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $exists = $pdo->prepare("SELECT id FROM seeker_preferences WHERE seeker_id=?");
  $exists->execute([$uid]); $pid = $exists->fetchColumn();
  if($pid){
    $upd = $pdo->prepare("UPDATE seeker_preferences SET city=?, min_price=?, max_price=?, min_rooms=?, min_area=? WHERE seeker_id=?");
    $upd->execute([$_POST['city'], $_POST['min_price'], $_POST['max_price'], $_POST['min_rooms'], $_POST['min_area'], $uid]);
  } else {
    $ins = $pdo->prepare("INSERT INTO seeker_preferences (seeker_id, city, min_price, max_price, min_rooms, min_area) VALUES (?,?,?,?,?,?)");
    $ins->execute([$uid, $_POST['city'], $_POST['min_price'], $_POST['max_price'], $_POST['min_rooms'], $_POST['min_area']]);
  }
  flash('Preferences saved');
}
$stmt = $pdo->prepare("SELECT * FROM seeker_preferences WHERE seeker_id=?");
$stmt->execute([$uid]); $pref = $stmt->fetch();
?>
<div class="card">
  <h2>My Preferences</h2>
  <form method="post" class="grid">
    <div class="row">
      <div style="flex:1"><label>City</label><input class="input" name="city" value="<?= htmlspecialchars($pref['city'] ?? '') ?>"></div>
      <div style="flex:1"><label>Min Price</label><input class="input" type="number" name="min_price" value="<?= htmlspecialchars($pref['min_price'] ?? '') ?>"></div>
      <div style="flex:1"><label>Max Price</label><input class="input" type="number" name="max_price" value="<?= htmlspecialchars($pref['max_price'] ?? '') ?>"></div>
    </div>
    <div class="row">
      <div style="flex:1"><label>Min Rooms</label><input class="input" type="number" name="min_rooms" value="<?= htmlspecialchars($pref['min_rooms'] ?? '') ?>"></div>
      <div style="flex:1"><label>Min Area (m²)</label><input class="input" type="number" name="min_area" value="<?= htmlspecialchars($pref['min_area'] ?? '') ?>"></div>
    </div>
    <button class="btn primary">Save</button>
  </form>
</div>

<div class="card">
  <h3>Contact an Advisor</h3>
  <form method="post" action="/seeker/send_message.php" class="grid">
    <label>Advisor Email</label><input class="input" name="advisor_email" placeholder="advisor@aqari.local" required>
    <label>Subject</label><input class="input" name="subject">
    <label>Message</label><textarea class="input" name="message" required></textarea>
    <button class="btn primary">Send</button>
  </form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
