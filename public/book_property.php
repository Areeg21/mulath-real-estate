<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$u = current_user();

// نخلي الدفع فقط للباحث عن عقار (تقدرين تشيلين الشرط لو تبين)
if (($u['role'] ?? '') !== 'seeker') {
  flash('الدفع متاح فقط للباحث عن عقار.');
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

// رقم العقار
$propertyId = (int)($_GET['property_id'] ?? 0);
if ($propertyId <= 0) {
  flash('العقار غير موجود.');
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

// جلب بيانات العقار
$stmt = $pdo->prepare("
  SELECT id, title, city, price
  FROM properties
  WHERE id = ?
");
$stmt->execute([$propertyId]);
$prop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prop) {
  flash('العقار غير موجود.');
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

// حساب السعر + الرسوم
$amount = (float)$prop['price'];
$fee    = round($amount * 0.025, 2);     // 2.5%
$total  = $amount + $fee;

// معالجة الفورم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $method     = $_POST['payment_method'] ?? '';
  $firstName  = trim($_POST['first_name'] ?? '');
  $lastName   = trim($_POST['last_name'] ?? '');
  $state      = trim($_POST['state'] ?? '');
  $city       = trim($_POST['city'] ?? '');
  $street     = trim($_POST['street'] ?? '');
  $postCode   = trim($_POST['post_code'] ?? '');
  $country    = trim($_POST['country'] ?? 'السعودية');

  if (!in_array($method, ['mada', 'visa_master'], true)) {
    flash('الرجاء اختيار طريقة الدفع.');
  } elseif ($firstName === '' || $lastName === '' || $city === '') {
    flash('الرجاء تعبئة بيانات الفوترة الأساسية.');
  } else {
    // حفظ الحجز في الداتابيس
    $ins = $pdo->prepare("
      INSERT INTO property_bookings
        (property_id, seeker_id, amount, fee, total, payment_method,
         first_name, last_name, state, city, street, post_code, country)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    $ins->execute([
      $propertyId,
      $u['id'],
      $amount,
      $fee,
      $total,
      $method,
      $firstName,
      $lastName,
      $state,
      $city,
      $street,
      $postCode,
      $country,
    ]);

    flash('تم حجز العقار بنجاح ✅');
    // ممكن ترجعيه لصفحة العقار أو الملف الشخصي
    header('Location: ' . BASE_URL . '/profile.php');
    exit;
  }
}

// بعد المعالجة نطبع الهيدر
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>إتمام حجز العقار</h1>
    <div class="subtitle">
      <?= htmlspecialchars($prop['title']) ?>
      — <?= htmlspecialchars($prop['city'] ?: 'غير محددة') ?>
    </div>
  </div>
</section>

<div class="container" style="margin-top:18px;max-width:720px">

  <div class="card" style="margin-bottom:18px">
    <h3 style="margin-bottom:10px">ملخص المبلغ</h3>

    <div class="row" style="justify-content:space-between;margin-bottom:6px">
      <span class="meta">السعر الأساسي</span>
      <span><?= number_format($amount, 2) ?> ر.س</span>
    </div>

    <div class="row" style="justify-content:space-between;margin-bottom:6px">
      <span class="meta">رسوم المعالجة (2.5%)</span>
      <span><?= number_format($fee, 2) ?> ر.س</span>
    </div>

    <hr style="border-color:rgba(148,163,184,.3);margin:10px 0">

    <div class="row" style="justify-content:space-between;font-weight:700">
      <span>المجموع الكلي</span>
      <span><?= number_format($total, 2) ?> ر.س</span>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-bottom:10px">معلومات الدفع والفوترة</h3>

    <form method="post" class="grid" style="gap:10px">

      <!-- طرق الدفع -->
      <div>
        <label class="meta" style="display:block;margin-bottom:6px;">طريقة الدفع</label>

        <label style="display:flex;align-items:center;gap:8px;margin-bottom:6px;cursor:pointer;">
          <input type="radio" name="payment_method" value="mada">
          <span>مدى (بطاقة خصم)</span>
        </label>

        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="radio" name="payment_method" value="visa_master">
          <span>Visa / MasterCard</span>
        </label>
      </div>

      <!-- الاسم -->
      <div class="row" style="gap:10px">
        <div style="flex:1">
          <label>الاسم الأول</label>
          <input class="input" type="text" name="first_name"
                 value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
        </div>
        <div style="flex:1">
          <label>اسم العائلة</label>
          <input class="input" type="text" name="last_name"
                 value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
        </div>
      </div>

      <!-- المنطقة / المدينة -->
      <div class="row" style="gap:10px">
        <div style="flex:1">
          <label>المنطقة</label>
          <input class="input" type="text" name="state"
                 value="<?= htmlspecialchars($_POST['state'] ?? '') ?>">
        </div>
        <div style="flex:1">
          <label>المدينة</label>
          <input class="input" type="text" name="city"
                 value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" required>
        </div>
      </div>

      <!-- الشارع / الرمز البريدي -->
      <div class="row" style="gap:10px">
        <div style="flex:1">
          <label>اسم الشارع</label>
          <input class="input" type="text" name="street"
                 value="<?= htmlspecialchars($_POST['street'] ?? '') ?>">
        </div>
        <div style="flex:1">
          <label>الرمز البريدي</label>
          <input class="input" type="text" name="post_code"
                 value="<?= htmlspecialchars($_POST['post_code'] ?? '') ?>">
        </div>
      </div>

      <!-- الدولة -->
      <div>
        <label>الدولة</label>
        <select class="input" name="country">
          <option value="السعودية"
            <?= (($_POST['country'] ?? 'السعودية') === 'السعودية') ? 'selected' : '' ?>>
            المملكة العربية السعودية
          </option>
          <option value="دولة أخرى">دولة أخرى</option>
        </select>
      </div>

      <button class="btn primary" type="submit" style="margin-top:8px">
        إتمام الحجز
      </button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
