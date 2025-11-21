<?php require_once __DIR__.'/../includes/header.php'; require_login();

$city = trim($_GET['city'] ?? '');
$loc  = trim($_GET['location'] ?? '');
$budget=(int)($_GET['budget'] ?? 0);
$rooms =(int)($_GET['rooms'] ?? 0);
$baths =(int)($_GET['bathrooms'] ?? 0);
$kits  =(int)($_GET['kitchens'] ?? 0);
$area  =(int)($_GET['area'] ?? 0);

$where=[]; $params=[];

if($city!==''){ $where[]="p.city LIKE ?";       $params[]='%'.$city.'%'; }
if($loc!==''){  $where[]="p.location LIKE ?";   $params[]='%'.$loc.'%'; }
if($rooms>0){   $where[]="p.rooms >= ?";        $params[]=$rooms; }
if($baths>0){   $where[]="p.bathrooms >= ?";    $params[]=$baths; }
if($kits>0){    $where[]="p.kitchens >= ?";     $params[]=$kits; }
if($area>0){    $where[]="p.area >= ?";         $params[]=$area; }
if($budget>0){  $where[]="p.price <= ?";        $params[]=$budget; }  // فلتر ميزانية مباشر

$sql = "SELECT p.* FROM properties p".
       ($where? " WHERE ".implode(" AND ",$where):"").
       " ORDER BY p.created_at DESC LIMIT 100";
$stmt=$pdo->prepare($sql);
$stmt->execute($params);
$rows=$stmt->fetchAll();

?>
<section class="hero"><div class="container"><h1>النتائج</h1></div></section>
<div class="grid grid-4">
<?php foreach($rows as $r):
  $p=$pdo->prepare("SELECT file_path FROM property_photos WHERE property_id=? LIMIT 1");
  $p->execute([$r['id']]); $photo=$p->fetchColumn() ?: 'https://picsum.photos/seed/'.($r['id']+77).'/640/440';
?>
  <div class="card prop">
    <a href="<?= BASE_URL ?>/property.php?id=<?= $r['id'] ?>"><img src="<?= htmlspecialchars($photo) ?>" alt=""></a>
    <div class="row meta">
      <span class="tag"><?= htmlspecialchars($r['city'] ?: '—') ?> · <?= htmlspecialchars($r['location'] ?: '') ?></span>
      <span class="price"><?= number_format($r['price']) ?> ر.س</span>
    </div>
    <a style="font-weight:700" href="<?= BASE_URL ?>/property.php?id=<?= $r['id'] ?>"><?= htmlspecialchars($r['title']) ?></a>
    <div class="meta">غرف: <?= (int)$r['rooms'] ?> · حمّامات: <?= (int)$r['bathrooms'] ?> · مطابخ: <?= (int)$r['kitchens'] ?> · <?= (int)$r['area'] ?> م²</div>
  </div>
<?php endforeach; if(!$rows): ?>
  <div class="card">ما لقينا نتائج مطابقة. جرّب تخفيف الشروط.</div>
<?php endif; ?>
</div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
