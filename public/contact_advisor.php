<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

// جلب قائمة المستشارين (users.role = 'advisor')
$adStmt = $pdo->query("
  SELECT id, name, email
  FROM users
  WHERE role = 'advisor'
  ORDER BY name ASC
");
$advisors = $adStmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة الإرسال
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $advisor_id    = (int)($_POST['advisor_id'] ?? 0);
  $city          = trim($_POST['city'] ?? '');
  $budget_min    = $_POST['budget_min'] !== '' ? (int)$_POST['budget_min'] : null;
  $budget_max    = $_POST['budget_max'] !== '' ? (int)$_POST['budget_max'] : null;
  $property_type = trim($_POST['property_type'] ?? '');
  $message       = trim($_POST['message'] ?? '');

  if ($advisor_id <= 0) {
    flash('الرجاء اختيار مستشار عقاري.');
  } elseif ($city === '' && $property_type === '' && $message === '') {
    flash('رجاء اكتب على الأقل بعض التفاصيل عن العقار اللي تدور عليه.');
  } else {
    // حفظ الطلب في الجدول مع ربطه بالمستشار المحدد
    $stmt = $pdo->prepare("
      INSERT INTO advisor_requests (user_id, advisor_id, city, budget_min, budget_max, property_type, message)
      VALUES (?,?,?,?,?,?,?)
    ");
    $stmt->execute([
      $u['id'],
      $advisor_id,
      $city,
      $budget_min,
      $budget_max,
      $property_type,
      $message
    ]);

    flash('تم إرسال طلبك للمستشار العقاري، سيتم التواصل معك لاحقًا عبر البريد.');
    header('Location: ' . BASE_URL . '/contact_advisor.php');
    exit;
  }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>التواصل مع مستشار عقاري</h1>
    <div class="subtitle">اختر المستشار المناسب وأرسل له تفاصيل طلبك.</div>
  </div>
</section>

<div class="container" style="max-width:640px;margin-top:18px;">
  <div class="card">
    <h3>نموذج طلب استشارة</h3>

    <?php if ($msg = flash()): ?>
      <div class="card flash" style="margin-top:10px;margin-bottom:10px;">
        <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <?php if (!$advisors): ?>
      <p class="meta" style="margin-top:10px;">
        لا يوجد مستشارين عقاريين مسجّلين حاليًا. جرّب لاحقًا.
      </p>
    <?php else: ?>
      <form method="post" class="grid" style="gap:10px;margin-top:10px;">
        <div>
          <label>اختر المستشار</label>
          <select class="input" name="advisor_id" required>
            <option value="">— اختر مستشارًا —</option>
            <?php foreach ($advisors as $a): ?>
              <option value="<?= (int)$a['id'] ?>">
                <?= htmlspecialchars($a['name'] ?: $a['email']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>المدينة</label>
          <input class="input" type="text" name="city" placeholder="مثال: الرياض، جدة">
        </div>

        <div class="row" style="gap:10px;">
          <div style="flex:1;">
            <label>الميزانية الأدنى</label>
            <input class="input" type="number" name="budget_min" placeholder="مثال: 3000">
          </div>
          <div style="flex:1;">
            <label>الميزانية الأعلى</label>
            <input class="input" type="number" name="budget_max" placeholder="مثال: 6000">
          </div>
        </div>

        <div>
          <label>نوع العقار</label>
          <input class="input" type="text" name="property_type" placeholder="شقة، فيلا، استوديو ...">
        </div>

        <div>
          <label>تفاصيل إضافية</label>
          <textarea class="input" name="message" rows="4"
                    placeholder="عدد الغرف، الحي المفضل، ملاحظات أخرى ..."></textarea>
        </div>

        <button class="btn primary" type="submit">إرسال الطلب</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
