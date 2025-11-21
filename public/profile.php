<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// تأكد من تسجيل الدخول قبل أي إخراج
require_login();
$u = current_user();

// عقارات المالك + أول صورة كغلاف
$sql = "
SELECT 
  p.*,
  (
    SELECT ph.file_path
    FROM property_photos ph
    WHERE ph.property_id = p.id
    ORDER BY ph.id ASC
    LIMIT 1
  ) AS cover_path
FROM properties p
WHERE p.owner_id = ?
ORDER BY p.created_at DESC, p.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$u['id']]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// طلبات الزيارة + رسائل الباحثين (للـ owner فقط)
$appointments = [];
$messages     = [];

if (($u['role'] ?? '') === 'owner') {
  // طلبات الزيارة
  $aSql = "
    SELECT 
      a.*,
      p.title AS property_title,
      p.city  AS property_city,
      u2.name  AS seeker_name,
      u2.email AS seeker_email
    FROM appointments a
    JOIN properties p ON p.id = a.property_id
    JOIN users u2     ON u2.id = a.seeker_id
    WHERE a.owner_id = ?
    ORDER BY 
      FIELD(a.status,'pending','accepted','completed','rejected'),
      a.visit_date ASC,
      a.visit_time ASC,
      a.id DESC
  ";
  $aStmt = $pdo->prepare($aSql);
  $aStmt->execute([$u['id']]);
  $appointments = $aStmt->fetchAll(PDO::FETCH_ASSOC);

  // رسائل الباحثين (لدعم الدردشة)
  $mSql = "
    SELECT 
      m.*,
      p.title AS property_title,
      u2.name  AS seeker_name,
      u2.email AS seeker_email
    FROM property_messages m
    JOIN properties p ON p.id = m.property_id
    JOIN users u2     ON u2.id = m.seeker_id
    WHERE m.owner_id = ?
    ORDER BY m.created_at DESC
  ";
  $mStmt = $pdo->prepare($mSql);
  $mStmt->execute([$u['id']]);
  $messages = $mStmt->fetchAll(PDO::FETCH_ASSOC);
}

// طلبات الاستشارة (للـ advisor فقط)
$advisorRequests = [];
if (($u['role'] ?? '') === 'advisor') {
  $arSql = "
    SELECT 
      ar.*,
      u2.name  AS requester_name,
      u2.email AS requester_email
    FROM advisor_requests ar
    JOIN users u2 ON u2.id = ar.user_id
    WHERE ar.advisor_id = ?
    ORDER BY ar.created_at DESC
  ";
  $arStmt = $pdo->prepare($arSql);
  $arStmt->execute([$u['id']]);
  $advisorRequests = $arStmt->fetchAll(PDO::FETCH_ASSOC);
}

// ✅ طلبات الاستشارة التي أرسلها المستخدم نفسه (سواء كان seeker أو غيره)
$myAdvisorRequests = [];
$myReqSql = "
  SELECT 
    ar.*,
    adv.name  AS advisor_name,
    adv.email AS advisor_email
  FROM advisor_requests ar
  JOIN users adv ON adv.id = ar.advisor_id
  WHERE ar.user_id = ?
  ORDER BY ar.created_at DESC
";
$myReqStmt = $pdo->prepare($myReqSql);
$myReqStmt->execute([$u['id']]);
$myAdvisorRequests = $myReqStmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ حجوزات الباحث عن عقار (لإظهار العقارات السابقة + التقييم)
$myBookings = [];
if (($u['role'] ?? '') === 'seeker') {
  $bSql = "
    SELECT 
      b.id AS booking_id,
      b.created_at,
      p.id   AS property_id,
      p.title,
      p.city,
      p.location,
      p.price
    FROM property_bookings b
    JOIN properties p ON p.id = b.property_id
    WHERE b.seeker_id = ?
    ORDER BY b.created_at DESC, b.id DESC
  ";
  $bStmt = $pdo->prepare($bSql);
  $bStmt->execute([$u['id']]);
  $myBookings = $bStmt->fetchAll(PDO::FETCH_ASSOC);
}

// بعد تجهيز البيانات اطبع الهيدر
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>الملف الشخصي</h1>
  </div>
</section>

<div class="grid" style="grid-template-columns: 1.2fr .8fr; gap:18px">
  <div class="card">
    <h3>لوحة التحكم</h3>
    <div class="row" style="margin-top:10px">
      <a class="btn primary" href="<?= BASE_URL ?>/add_property.php">+ أضف عقار</a>
      <a class="btn primary" href="<?= BASE_URL ?>/match.php">ابحث عن عقار مناسب</a>
      <a class="btn primary" href="<?= BASE_URL ?>/favorites.php">المفضّلة</a>
    </div>
  </div>

  <div class="card">
    <h3>بيانات الحساب</h3>
    <div class="row">
      <span class="tag">الاسم</span>
      <div><?= htmlspecialchars($u['name'] ?: '—') ?></div>
    </div>
    <div class="row">
      <span class="tag">البريد</span>
      <div><?= htmlspecialchars($u['email']) ?></div>
    </div>
    <div class="row">
      <span class="tag">الدور</span>
      <div><?= htmlspecialchars($u['role'] ?? '—') ?></div>
    </div>
  </div>
</div>

<div class="container" style="margin-top:12px">
  <h3 style="margin:8px 0">عقاراتي</h3>
  <div class="grid grid-4">
    <?php if ($properties): ?>
      <?php foreach ($properties as $r):

        $imgUrl = $r['cover_path']
          ? (BASE_URL . '/' . ltrim($r['cover_path'], '/'))
          : ('https://picsum.photos/seed/' . ((int)$r['id'] + 19) . '/640/440');

        // حالة المفضّلة لهذا المستخدم/العقار
        $liked = is_favorite($pdo, (int)$u['id'], (int)$r['id']);
        $back  = BASE_URL . '/profile.php';
      ?>
        <div class="card prop">
          <a href="<?= BASE_URL ?>/property.php?id=<?= (int)$r['id'] ?>">
            <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>" alt="صورة العقار"
                 style="width:100%;height:200px;object-fit:cover;border-radius:14px;">
          </a>

          <div class="row meta">
            <span class="tag">
              <?= htmlspecialchars($r['city'] ?: '—') ?> · <?= htmlspecialchars($r['location'] ?: '') ?>
            </span>
            <span class="price"><?= number_format((int)$r['price']) ?> ر.س</span>
          </div>

          <div style="font-weight:700"><?= htmlspecialchars($r['title']) ?></div>
          <div class="meta">
            غرف: <?= (int)$r['rooms'] ?> ·
            حمّامات: <?= (int)$r['bathrooms'] ?> ·
            مطابخ: <?= (int)$r['kitchens'] ?> ·
            مساحة: <?= (int)$r['area'] ?> م²
          </div>

          <div class="row" style="margin-top:10px; gap:8px; flex-wrap:wrap;">
            <!-- تفاصيل -->
            <a class="btn" href="<?= BASE_URL ?>/property.php?id=<?= (int)$r['id'] ?>">تفاصيل</a>

            <!-- تعديل -->
            <a class="btn" href="<?= BASE_URL ?>/owner/edit_property.php?id=<?= (int)$r['id'] ?>">تعديل</a>

            <!-- زر المفضّلة (تبديل إضافة/إزالة) -->
            <form method="post" action="<?= BASE_URL ?>/toggle_favorite.php">
              <input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="from" value="<?= htmlspecialchars($back, ENT_QUOTES, 'UTF-8') ?>">
              <button class="btn" type="submit">
                <?= $liked ? 'إزالة من المفضّلة' : 'إضافة للمفضّلة' ?>
              </button>
            </form>

            <!-- زر حذف العقار -->
            <form method="post"
                  action="<?= BASE_URL ?>/owner/delete_property.php"
                  onsubmit="return confirm('هل أنت متأكد من حذف هذا العقار؟ لا يمكن التراجع عن هذه العملية.');">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn" type="submit"
                      style="background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.4);">
                حذف
              </button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="card">لا توجد عقارات بعد.</div>
    <?php endif; ?>
  </div>
</div>

<?php if (($u['role'] ?? '') === 'owner'): ?>
  <!-- طلبات الزيارة -->
  <div class="container" style="margin-top:24px">
    <h3 style="margin:8px 0">طلبات الزيارة لعقاراتي</h3>

    <?php if ($appointments): ?>
      <div class="grid" style="grid-template-columns: 1fr; gap:12px;">
        <?php foreach ($appointments as $a):

          // ترجمة الحالة
          $statusText  = 'قيد الانتظار';
          $statusColor = '#fbbf24'; // أصفر
          if ($a['status'] === 'accepted') {
            $statusText  = 'مقبول';
            $statusColor = '#22c55e'; // أخضر
          } elseif ($a['status'] === 'rejected') {
            $statusText  = 'مرفوض';
            $statusColor = '#ef4444'; // أحمر
          } elseif ($a['status'] === 'completed') {
            $statusText  = 'تمت الزيارة';
            $statusColor = '#3b82f6'; // أزرق
          }
        ?>
          <div class="card">
            <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
              <div style="font-weight:600">
                <?= htmlspecialchars($a['property_title']) ?>
                <span class="meta">— <?= htmlspecialchars($a['property_city'] ?: '—') ?></span>
              </div>
              <span class="tag" style="border-color:transparent;background:<?= $statusColor ?>;color:#0b1220;">
                <?= $statusText ?>
              </span>
            </div>

            <div class="meta" style="margin-bottom:4px">
              التاريخ: <?= htmlspecialchars($a['visit_date']) ?>
              · الوقت: <?= htmlspecialchars(substr($a['visit_time'], 0, 5)) ?>
            </div>

            <div class="meta" style="margin-bottom:6px">
              الباحث: <?= htmlspecialchars($a['seeker_name'] ?: '—') ?>
              (<?= htmlspecialchars($a['seeker_email']) ?>)
            </div>

            <?php if (!empty($a['notes'])): ?>
              <div class="meta" style="margin-bottom:6px">
                ملاحظات: <?= nl2br(htmlspecialchars($a['notes'])) ?>
              </div>
            <?php endif; ?>

            <form method="post"
                  action="<?= BASE_URL ?>/appointment_action.php"
                  class="row"
                  style="margin-top:8px;gap:8px;flex-wrap:wrap">
              <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
              <input type="hidden" name="from" value="<?= BASE_URL ?>/profile.php">
              <button class="btn" type="submit" name="action" value="accept">قبول</button>
              <button class="btn" type="submit" name="action" value="reject">رفض</button>
              <button class="btn" type="submit" name="action" value="complete">تمت الزيارة</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card">لا توجد طلبات زيارة حاليًا.</div>
    <?php endif; ?>
  </div>

  <!-- رسائل الباحثين عن العقار (مع زر فتح الدردشة) -->
  <div class="container" style="margin-top:24px">
    <h3 style="margin:8px 0">رسائل الباحثين عن العقار</h3>

    <?php if ($messages): ?>
      <div class="grid" style="grid-template-columns: 1fr; gap:12px;">
        <?php foreach ($messages as $m): ?>
          <div class="card">
            <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
              <div style="font-weight:600">
                العقار: <?= htmlspecialchars($m['property_title']) ?>
              </div>
              <span class="meta">
                <?= htmlspecialchars($m['created_at']) ?>
              </span>
            </div>

            <div class="meta" style="margin-bottom:6px">
              من: <?= htmlspecialchars($m['seeker_name'] ?: '—') ?>
              (<?= htmlspecialchars($m['seeker_email']) ?>)
            </div>

            <div style="white-space:pre-line;margin-bottom:8px;">
              <?= nl2br(htmlspecialchars($m['body'])) ?>
            </div>

            <div class="row" style="justify-content:flex-end;gap:8px;">
              <a class="btn primary"
                 href="<?= BASE_URL ?>/chat.php?property_id=<?= (int)$m['property_id'] ?>&seeker_id=<?= (int)$m['seeker_id'] ?>">
                دردشة مع <?= htmlspecialchars($m['seeker_name'] ?: 'الباحث') ?>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card">لا توجد رسائل حتى الآن.</div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (($u['role'] ?? '') === 'advisor'): ?>
  <div class="container" style="margin-top:24px">
    <h3 style="margin:8px 0">طلبات الاستشارة</h3>

    <?php if ($advisorRequests): ?>
      <div class="grid" style="grid-template-columns:1fr;gap:12px;">
        <?php foreach ($advisorRequests as $r): ?>
          <div class="card">
            <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
              <div style="font-weight:600">
                طلب من: <?= htmlspecialchars($r['requester_name'] ?: 'مستخدم') ?>
              </div>
              <span class="meta">
                <?= htmlspecialchars($r['created_at']) ?>
              </span>
            </div>

            <div class="meta" style="margin-bottom:4px">
              البريد: <?= htmlspecialchars($r['requester_email']) ?>
            </div>

            <div class="meta" style="margin-bottom:4px">
              المدينة: <?= htmlspecialchars($r['city'] ?: 'غير محددة') ?>
              <?php if (!empty($r['property_type'])): ?>
                · نوع العقار: <?= htmlspecialchars($r['property_type']) ?>
              <?php endif; ?>
            </div>

            <div class="meta" style="margin-bottom:4px">
              الميزانية:
              <?php if ($r['budget_min'] || $r['budget_max']): ?>
                من <?= $r['budget_min'] ? number_format((int)$r['budget_min']) : '—' ?>
                إلى <?= $r['budget_max'] ? number_format((int)$r['budget_max']) : '—' ?> ر.س
              <?php else: ?>
                غير محددة
              <?php endif; ?>
            </div>

            <?php if (!empty($r['message'])): ?>
              <div style="margin-top:6px;white-space:pre-line;">
                <?= nl2br(htmlspecialchars($r['message'])) ?>
              </div>
            <?php endif; ?>

            <!-- حالة الرد بدون إظهار محتوى الرسالة -->
            <div class="meta" style="margin-top:8px;color:<?= !empty($r['advisor_reply']) ? '#22c55e' : '#fbbf24' ?>;">
              <?= !empty($r['advisor_reply']) ? 'تم الرد على هذا الطلب. افتح المحادثة لعرض الرسائل.' : 'لم تقم بالرد بعد على هذا الطلب.' ?>
            </div>

            <!-- زر فتح المحادثة مع صاحب الطلب -->
            <div class="row" style="margin-top:10px;justify-content:flex-end;gap:8px;">
              <a class="btn primary"
                 href="<?= BASE_URL ?>/advisor_chat.php?request_id=<?= (int)$r['id'] ?>">
                فتح المحادثة
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card">لا توجد طلبات استشارة حتى الآن.</div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($myAdvisorRequests): ?>
  <div class="container" style="margin-top:24px">
    <h3 style="margin:8px 0">استشاراتي العقارية</h3>

    <div class="grid" style="grid-template-columns:1fr;gap:12px;">
      <?php foreach ($myAdvisorRequests as $r): ?>
        <div class="card">
          <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
            <div style="font-weight:600">
              المستشار: <?= htmlspecialchars($r['advisor_name'] ?: 'مستشار عقاري') ?>
            </div>
            <span class="meta">
              <?= htmlspecialchars($r['created_at']) ?>
            </span>
          </div>

          <div class="meta" style="margin-bottom:4px">
            البريد: <?= htmlspecialchars($r['advisor_email']) ?>
          </div>

          <div class="meta" style="margin-bottom:4px">
            المدينة: <?= htmlspecialchars($r['city'] ?: 'غير محددة') ?>
            <?php if (!empty($r['property_type'])): ?>
              · نوع العقار: <?= htmlspecialchars($r['property_type']) ?>
            <?php endif; ?>
          </div>

          <div class="meta" style="margin-bottom:4px">
            الميزانية:
            <?php if ($r['budget_min'] || $r['budget_max']): ?>
              من <?= $r['budget_min'] ? number_format((int)$r['budget_min']) : '—' ?>
              إلى <?= $r['budget_max'] ? number_format((int)$r['budget_max']) : '—' ?> ر.س
            <?php else: ?>
              غير محددة
            <?php endif; ?>
          </div>

          <?php if (!empty($r['message'])): ?>
            <div style="margin-top:6px;white-space:pre-line;">
              <span class="meta" style="font-weight:600;">سؤالك:</span><br>
              <?= nl2br(htmlspecialchars($r['message'])) ?>
            </div>
          <?php endif; ?>

          <!-- حالة الرد فقط، مع تشجيع لفتح المحادثة -->
          <div style="margin-top:10px;padding:8px 10px;border-radius:8px;
                      background:rgba(15,23,42,.6);border:1px solid rgba(148,163,184,.4);">
            <?php if (!empty($r['advisor_reply'])): ?>
              <div class="meta" style="margin-bottom:4px;font-weight:600;color:#22c55e;">
                المستشار ردّ على استشارتك. افتح المحادثة لعرض الرسائل كاملة.
              </div>
            <?php else: ?>
              <div class="meta" style="color:#fbbf24;">
                بانتظار رد المستشار على هذه الاستشارة.
              </div>
            <?php endif; ?>
          </div>

          <!-- زر فتح المحادثة مع المستشار -->
          <div class="row" style="margin-top:10px;justify-content:flex-end;gap:8px;">
            <a class="btn primary"
               href="<?= BASE_URL ?>/advisor_chat.php?request_id=<?= (int)$r['id'] ?>">
              فتح المحادثة مع المستشار
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php if (($u['role'] ?? '') === 'seeker'): ?>
  <!-- حجوزات الباحث + التقييم -->
  <div class="container" style="margin-top:24px">
    <h3 style="margin:8px 0">حجوزاتي السابقة</h3>

    <?php if ($myBookings): ?>
      <div class="grid" style="grid-template-columns:1fr;gap:12px;">
        <?php foreach ($myBookings as $b): ?>
          <div class="card">
            <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
              <div style="font-weight:600">
                <?= htmlspecialchars($b['title']) ?>
                <span class="meta">— <?= htmlspecialchars($b['city'] ?: '—') ?></span>
              </div>
              <span class="meta">
                <?= htmlspecialchars($b['created_at']) ?>
              </span>
            </div>

            <div class="meta" style="margin-bottom:4px">
              الموقع: <?= htmlspecialchars($b['location'] ?: 'غير محدد') ?>
            </div>

            <div class="meta" style="margin-bottom:6px">
              المبلغ المدفوع: <?= number_format((float)$b['price'], 2) ?> ر.س
            </div>

            <div class="row" style="margin-top:8px;justify-content:flex-end;gap:8px;">
              <a class="btn"
                 href="<?= BASE_URL ?>/property.php?id=<?= (int)$b['property_id'] ?>">
                عرض تفاصيل العقار
              </a>

              <a class="btn primary"
                 href="<?= BASE_URL ?>/rate_property.php?booking_id=<?= (int)$b['booking_id'] ?>">
                قيّم هذا العقار
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card">ما عندك حجوزات سابقة حتى الآن.</div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
