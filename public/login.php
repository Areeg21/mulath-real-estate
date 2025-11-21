<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(trim($_POST['email'] ?? ''));
  $pass  = $_POST['password'] ?? '';

  // تحقّق بدائي
  if ($email === '' || $pass === '') {
    $error = 'رجاءً أدخل البريد وكلمة المرور';
  } else {
    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
      $_SESSION['user'] = [
        'id'    => $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
      ];
      header('Location: ' . BASE_URL . '/'); exit;
    } else {
      $error = 'بيانات الدخول غير صحيحة أو المستخدم غير موجود.';
    }
  }
}
?>
<section class="hero"><div class="container">
  <h1>تسجيل دخول</h1>
  <div class="subtitle">تحقّق من بياناتك ثم ادخل</div>
</div></section>

<div class="container" style="max-width:520px">
  <form class="card" method="post" novalidate>
    <?php if(!empty($error)): ?>
      <div class="card" style="background:#7f1d1d;border-color:#b91c1c;color:#fff;margin-bottom:12px">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <label>البريد الإلكتروني</label>
    <input class="input" type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

    <div style="height:8px"></div>
    <label>كلمة المرور</label>
    <input class="input" type="password" name="password" required>

    <div style="height:14px"></div>
    <button class="btn primary" style="width:100%">تسجيل دخول</button>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
