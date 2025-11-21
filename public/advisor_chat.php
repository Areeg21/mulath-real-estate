<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

// رقم طلب الاستشارة من الرابط
$reqId = (int)($_GET['request_id'] ?? 0);
if ($reqId <= 0) {
  flash('طلب الاستشارة غير موجود.');
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

// جلب بيانات طلب الاستشارة + صاحب الطلب + المستشار
$sql = "
  SELECT 
    ar.*,
    u_req.id    AS requester_id,
    u_req.name  AS requester_name,
    u_req.email AS requester_email,
    u_adv.id    AS advisor_id,
    u_adv.name  AS advisor_name,
    u_adv.email AS advisor_email
  FROM advisor_requests ar
  JOIN users u_req ON u_req.id = ar.user_id
  JOIN users u_adv ON u_adv.id = ar.advisor_id
  WHERE ar.id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$reqId]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
  flash('طلب الاستشارة غير موجود.');
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

// تأكد أن المستخدم الحالي هو صاحب الطلب أو المستشار نفسه
if ($u['id'] != $request['requester_id'] && $u['id'] != $request['advisor_id']) {
  flash('لا تملك صلاحية الوصول لهذه المحادثة.');
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

// معالجة إرسال رسالة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $body = trim($_POST['body'] ?? '');

  if ($body === '') {
    flash('الرجاء كتابة رسالة قبل الإرسال.');
  } else {

    // نحدد الـ seeker_id و advisor_id من الطلب نفسه
    $seekerId  = $request['requester_id'];
    $advisorId = $request['advisor_id'];

    // نستخدم الأعمدة الموجودة في جدولك: message وليس body
    $ins = $pdo->prepare("
      INSERT INTO advisor_messages (request_id, sender_id, seeker_id, advisor_id, message)
      VALUES (?, ?, ?, ?, ?)
    ");
    $ins->execute([
      $reqId,
      $u['id'],     // اللي أرسل الرسالة (باحث أو مستشار)
      $seekerId,
      $advisorId,
      $body
    ]);

    header('Location: ' . BASE_URL . '/advisor_chat.php?request_id=' . $reqId);
    exit;
  }
}

// جلب كل رسائل هذه الاستشارة
$msgSql = "
  SELECT m.*, u.name AS sender_name
  FROM advisor_messages m
  JOIN users u ON u.id = m.sender_id
  WHERE m.request_id = ?
  ORDER BY m.created_at ASC, m.id ASC
";
$msgStmt = $pdo->prepare($msgSql);
$msgStmt->execute([$reqId]);
$messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);

// بعد كل شيء نطبع الهيدر
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>محادثة الاستشارة العقارية</h1>
    <div class="subtitle">
      بين
      <?= htmlspecialchars($request['requester_name']) ?>
      و
      <?= htmlspecialchars($request['advisor_name']) ?>
    </div>
  </div>
</section>

<div class="container" style="margin-top:16px;max-width:720px">
  <div class="card" style="margin-bottom:16px">
    <h3 style="margin-bottom:6px">تفاصيل مختصرة عن الطلب</h3>
    <div class="meta">
      المدينة: <?= htmlspecialchars($request['city'] ?: 'غير محددة') ?>
      <?php if (!empty($request['property_type'])): ?>
        · نوع العقار: <?= htmlspecialchars($request['property_type']) ?>
      <?php endif; ?>
    </div>
    <div class="meta">
      الميزانية:
      <?php if ($request['budget_min'] || $request['budget_max']): ?>
        من <?= $request['budget_min'] ? number_format((int)$request['budget_min']) : '—' ?>
        إلى <?= $request['budget_max'] ? number_format((int)$request['budget_max']) : '—' ?> ر.س
      <?php else: ?>
        غير محددة
      <?php endif; ?>
    </div>
    <?php if (!empty($request['message'])): ?>
      <div style="margin-top:8px;white-space:pre-line;">
        <span class="meta" style="font-weight:600;">نص الطلب:</span><br>
        <?= nl2br(htmlspecialchars($request['message'])) ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- الرسائل -->
  <div class="card" style="max-height:400px;overflow-y:auto;margin-bottom:16px;">
    <?php if ($messages): ?>
      <?php foreach ($messages as $m): ?>
        <?php $isMe = ($m['sender_id'] == $u['id']); ?>
        <div style="margin-bottom:10px;display:flex;<?= $isMe ? 'justify-content:flex-end;' : 'justify-content:flex-start;' ?>">
          <div style="
            max-width:80%;
            padding:8px 10px;
            border-radius:12px;
            background:<?= $isMe ? '#f97316' : 'rgba(15,23,42,.8)' ?>;
            color:#e5e7eb;
          ">
            <div class="meta" style="font-size:12px;margin-bottom:4px;">
              <?= htmlspecialchars($m['sender_name']) ?>
              · <?= htmlspecialchars($m['created_at']) ?>
            </div>
            <div style="white-space:pre-line;">
              <?= nl2br(htmlspecialchars($m['message'])) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="meta">لا توجد رسائل بعد، ابدأ المحادثة الآن.</div>
    <?php endif; ?>
  </div>

  <!-- فورم إرسال رسالة جديدة -->
  <div class="card">
    <form method="post" class="grid" style="gap:8px;">
      <textarea
        class="input"
        name="body"
        rows="3"
        placeholder="اكتب رسالتك هنا..."
        required
      ></textarea>
      <button class="btn primary" type="submit">إرسال</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
