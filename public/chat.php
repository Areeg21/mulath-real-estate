<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

// رقم العقار
$propertyId = (int)($_GET['property_id'] ?? 0);
if ($propertyId <= 0) {
  flash('العقار غير معروف.');
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

// جلب معلومات العقار + المالك
$st = $pdo->prepare("
  SELECT p.*, u.name AS owner_name, u.id AS owner_id
  FROM properties p
  JOIN users u ON u.id = p.owner_id
  WHERE p.id = ?
");
$st->execute([$propertyId]);
$prop = $st->fetch(PDO::FETCH_ASSOC);

if (!$prop) {
  flash('العقار غير موجود.');
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

// تحديد المالك والباحث
$ownerId  = (int)$prop['owner_id'];
$seekerId = 0;
$role     = $u['role'] ?? '';

if ($u['id'] == $ownerId) {
  // المالك داخل – لازم نعرف أي باحث يحاوره
  $seekerId = (int)($_GET['seeker_id'] ?? 0);
  if ($seekerId <= 0) {
    flash('اختر الباحث من صفحة الرسائل لفتح الدردشة.');
    header('Location: ' . BASE_URL . '/profile.php');
    exit;
  }
} else {
  // المستخدم باحث عن عقار
  $seekerId = (int)$u['id'];
}

// إرسال رسالة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $body = trim($_POST['body'] ?? '');
  if ($body !== '') {
    $fromRole = ($u['id'] == $ownerId) ? 'owner' : 'seeker';

    $ins = $pdo->prepare("
      INSERT INTO property_messages (property_id, owner_id, seeker_id, body, from_role)
      VALUES (?,?,?,?,?)
    ");
    $ins->execute([
      $propertyId,
      $ownerId,
      $seekerId,
      $body,
      $fromRole
    ]);
  }

  header('Location: ' . BASE_URL . '/chat.php?property_id=' . $propertyId .
          ($u['id'] == $ownerId ? '&seeker_id=' . $seekerId : ''));
  exit;
}

// جلب جميع رسائل هذه الدردشة
$msgStmt = $pdo->prepare("
  SELECT * FROM property_messages
  WHERE property_id = ? AND owner_id = ? AND seeker_id = ?
  ORDER BY created_at ASC, id ASC
");
$msgStmt->execute([$propertyId, $ownerId, $seekerId]);
$messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);

// جلب معلومات الباحث (لو المالك داخل)
$seeker = null;
if ($seekerId) {
  $uStmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
  $uStmt->execute([$seekerId]);
  $seeker = $uStmt->fetch(PDO::FETCH_ASSOC);
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>دردشة حول: <?= htmlspecialchars($prop['title']) ?></h1>
    <div class="subtitle">
      المالك: <?= htmlspecialchars($prop['owner_name']) ?>
      <?php if ($seeker && $u['id'] == $ownerId): ?>
        — الباحث: <?= htmlspecialchars($seeker['name'] ?: $seeker['email']) ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="card" style="max-width:720px;margin:16px auto;">
  <div style="max-height:380px;overflow-y:auto;padding:4px 0 10px;">
    <?php if ($messages): ?>
      <?php foreach ($messages as $m):
        $isOwner  = ($m['from_role'] === 'owner');
        $isMine   = ($isOwner && $u['id'] == $ownerId) || (!$isOwner && $u['id'] == $seekerId);
      ?>
        <div style="
          display:flex;
          justify-content:<?= $isMine ? 'flex-start' : 'flex-end' ?>;
          margin-bottom:8px;">
          <div style="
            max-width:70%;
            padding:8px 10px;
            border-radius:12px;
            background:<?= $isMine ? 'rgba(249,115,22,.18)' : 'rgba(255,255,255,.06)' ?>;
            border:1px solid rgba(255,255,255,.06);
            font-size:14px;">
            <div style="font-size:11px;color:#9ca3af;margin-bottom:2px;">
              <?= $isOwner ? 'المالك' : 'الباحث' ?>
              · <?= htmlspecialchars($m['created_at']) ?>
            </div>
            <div><?= nl2br(htmlspecialchars($m['body'])) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="meta">لا توجد رسائل بعد، ابدأ المحادثة الآن 👋</div>
    <?php endif; ?>
  </div>

  <form method="post" class="row" style="margin-top:10px;gap:8px;align-items:flex-end;">
    <textarea name="body" class="input" rows="2"
              placeholder="اكتب رسالتك هنا..."></textarea>
    <button class="btn primary" type="submit">إرسال</button>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
