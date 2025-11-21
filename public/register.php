<?php 
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php'; 
?>

<?php
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $name  = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $pass  = $_POST['password'] ?? '';
  $role  = $_POST['role'] ?? 'seeker';

  if(strlen($pass) < 8){
    flash('كلمة المرور يجب أن تكون 8 أحرف على الأقل.');
  } else {
    try {
      $hash = password_hash($pass, PASSWORD_BCRYPT);
      $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)");
      $stmt->execute([$name, $email, $hash, $role]);

      // ✅ رسالة نجاح
      flash('تم إنشاء الحساب بنجاح، الرجاء تسجيل الدخول.');

      // ✅ تحويل تلقائي إلى صفحة تسجيل الدخول
      header('Location: ' . BASE_URL . '/login.php');
      exit;

    } catch (PDOException $e){
      if (str_contains($e->getMessage(), 'Duplicate')) {
        flash('هذا البريد مسجل مسبقًا.');
      } else {
        flash('حدث خطأ أثناء إنشاء الحساب: ' . $e->getMessage());
      }
    }
  }
}
?>

<!-- ✅ مركز النموذج في منتصف الصفحة -->
<div class="center" style="height: calc(100vh - 160px);">
  <div class="card" style="width:420px; padding:24px;">
    <h2 style="text-align:center;">إنشاء حساب جديد</h2>

    <!-- عرض رسالة فلاش إن وُجدت -->
    <?php if($msg = flash()): ?>
      <div style="background:#d1fae5;color:#065f46;padding:10px;border-radius:8px;margin-bottom:10px;text-align:center;">
        <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <form method="post">
      <label>الاسم</label>
      <input class="input" type="text" name="name" required>

      <label>البريد الإلكتروني</label>
      <input class="input" type="email" name="email" required>

      <label>كلمة المرور</label>
      <input class="input" type="password" name="password" required>

      <label>الدور (Role)</label>
      <select name="role" class="input">
        <option value="seeker">باحث عن عقار</option>
        <option value="owner">صاحب عقار</option>
        <option value="advisor">مستشار عقاري</option>
      </select>

      <button class="btn primary" type="submit" style="width:100%;margin-top:10px;">إنشاء الحساب</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
