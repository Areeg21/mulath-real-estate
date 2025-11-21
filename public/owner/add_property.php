
<?php require_once __DIR__ . '/../../includes/header.php'; require_role('owner'); require_once __DIR__ . '/../../includes/functions.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $uid = current_user()['id'];
  $stmt = $pdo->prepare("INSERT INTO properties (owner_id, title, description, price, city, rooms, area, tour_url) VALUES (?,?,?,?,?,?,?,?)");
  $stmt->execute([$uid, $_POST['title'], $_POST['description'], $_POST['price'], $_POST['city'], $_POST['rooms'], $_POST['area'], $_POST['tour_url']]);
  $pid = $pdo->lastInsertId();
  if(isset($_FILES['photos'])){
    $paths = save_uploaded_photos($_FILES['photos'], $pid);
    $ins = $pdo->prepare("INSERT INTO property_photos (property_id, file_path) VALUES (?,?)");
    foreach($paths as $p){ $ins->execute([$pid, $p]); }
  }
  flash('Property created'); header('Location: /owner/my_properties.php'); exit;
}
?>
<div class="card">
  <h2>Add Property</h2>
  <form method="post" enctype="multipart/form-data" class="grid">
    <label>Title</label><input class="input" name="title" required>
    <label>Description</label><textarea class="input" name="description"></textarea>
    <div class="row" style="gap:12px">
      <div style="flex:1"><label>Price (SAR)</label><input class="input" type="number" name="price" step="1000" required></div>
      <div style="flex:1"><label>City</label><input class="input" name="city"></div>
    </div>
    <div class="row">
      <div style="flex:1"><label>Rooms</label><input class="input" type="number" name="rooms" value="1"></div>
      <div style="flex:1"><label>Area (m²)</label><input class="input" type="number" name="area" value="0"></div>
    </div>
    <label>Virtual Tour URL (iframe src or YouTube embed URL)</label><input class="input" name="tour_url" placeholder="https://www.youtube.com/embed/...">
    <label>Photos (you can select multiple)</label><input type="file" name="photos[]" multiple accept="image/*">
    <button class="btn primary">Save</button>
  </form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
