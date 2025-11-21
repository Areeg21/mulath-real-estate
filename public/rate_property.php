<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

// رقم الحجز القادم من رابط "قيّم هذا العقار"
$bookingId = (int)($_GET['booking_id'] ?? 0);
if ($bookingId <= 0) {
  flash('الحجز غير موجود.');
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

// جلب بيانات الحجز والتأكد أنه يخص هذا المستخدم
$sql = "
  SELECT
    b.id          AS booking_id,
    b.property_id AS property_id,
    b.created_at,
    p.title,
    p.city,
    p.location
  FROM property_bookings b
  JOIN properties p ON p.id = b.property_id
  WHERE b.id = ?      /* <-- هنا نستخدم b.id بدل booking_id */
    AND b.seeker_id = ? /* <-- مهم: b.seeker_id وليس seeker_id فقط */
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$bookingId, $u['id']]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
  flash('لا يمكنك تقييم هذا الحجز.');
  header('Location: ' . BASE_URL . '/profile.php');
  exit;
}

// عند حفظ التقييم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $rating  = (int)($_POST['rating'] ?? 0);
  $comment = trim($_POST['comment'] ?? '');

  if ($rating < 1 || $rating > 5) {
    flash('الرجاء اختيار تقييم من 1 إلى 5 نجوم.');
  } else {
    // (اختياري) لو حاب تمنع التكرار: تحديث التقييم لو موجود مسبقاً
    $check = $pdo->prepare("
      SELECT id FROM property_reviews
      WHERE property_id = ? AND user_id = ?
      LIMIT 1
    ");
    $check->execute([$booking['property_id'], $u['id']]);
    $existing = $check->fetchColumn();

    if ($existing) {
      $upd = $pdo->prepare("
        UPDATE property_reviews
        SET rating = ?, comment = ?, created_at = NOW()
        WHERE id = ?
      ");
      $upd->execute([$rating, $comment ?: null, $existing]);
    } else {
      $ins = $pdo->prepare("
        INSERT INTO property_reviews (property_id, user_id, rating, comment, created_at)
        VALUES (?,?,?,?,NOW())
      ");
      $ins->execute([
        $booking['property_id'],
        $u['id'],
        $rating,
        $comment ?: null,
      ]);
    }

    // بعد الحفظ رجّعه على صفحة الملف الشخصي مع رسالة نجاح
    flash('تم إرسال تقييمك للعقار بنجاح.');
    header('Location: ' . BASE_URL . '/profile.php');
    exit;
  }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>تقييم العقار</h1>
    <div class="subtitle">
      <?= htmlspecialchars($booking['title']) ?> — <?= htmlspecialchars($booking['city'] ?: 'غير محددة') ?>
    </div>
  </div>
</section>

<div class="container" style="margin-top:16px;max-width:640px;">
  <div class="card" style="margin-bottom:16px">
    <h3>تفاصيل الحجز</h3>
    <div class="meta">
      التاريخ: <?= htmlspecialchars($booking['created_at']) ?>
    </div>
    <div class="meta">
      الموقع: <?= htmlspecialchars($booking['location'] ?: 'غير محدد') ?>
    </div>
  </div>

  <div class="card">
    <h3>أضف تقييمك</h3>
    <form method="post" class="grid" style="gap:10px;margin-top:10px;">
      <div>
        <label>التقييم (من 1 إلى 5)</label>
        <select name="rating" class="input" required>
          <option value="">اختر التقييم</option>
          <option value="5">★★★★★ - ممتاز</option>
          <option value="4">★★★★☆ - جيد جداً</option>
          <option value="3">★★★☆☆ - جيد</option>
          <option value="2">★★☆☆☆ - مقبول</option>
          <option value="1">★☆☆☆☆ - سيء</option>
        </select>
      </div>

      <div>
        <label>تعليقك (اختياري)</label>
        <textarea
          name="comment"
          class="input"
          rows="4"
          placeholder="اكتب تجربتك مع العقار (النظافة، الموقع، المالك...)"></textarea>
      </div>

      <button class="btn primary" type="submit">حفظ التقييم</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
