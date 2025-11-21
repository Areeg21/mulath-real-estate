<?php
// شغّل السيشن إذا ما كان شغّال
if (session_status() === PHP_SESSION_NONE) { session_start(); }

/** Flash message (set/get) */
function flash($msg = null){
  if ($msg !== null) { $_SESSION['flash'] = $msg; return; }
  $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}

/** Current user helpers */
function current_user(){ return $_SESSION['user'] ?? null; }
function is_logged_in(){ return !empty($_SESSION['user']); }

/** Require login / role */
function require_login(){
  if (!is_logged_in()){
    header('Location: ' . BASE_URL . '/login.php'); exit;
  }
}
function require_role($role){
  if (!is_logged_in() || (current_user()['role'] ?? null) !== $role){
    header('Location: ' . BASE_URL . '/login.php'); exit;
  }
}

/**
 * حفظ صور مرفوعة وربطها بعقار
 * - يحفظ داخل: public/uploads/properties/{property_id}/
 * - يسجل المسار النسبي في جدول property_photos (عمود: file_path)
 * @param PDO   $pdo
 * @param int   $property_id
 * @param array $files          $_FILES['photos']
 * @return int  عدد الصور التي تم حفظها
 */
function save_uploaded_photos(PDO $pdo, int $property_id, array $files): int {
  $saved = 0;

  // مجلد الرفع الأساسي + تأمينه
  $baseUploads = __DIR__ . '/../public/uploads';
  if (!is_dir($baseUploads)) { @mkdir($baseUploads, 0775, true); }
  $ht = $baseUploads . '/.htaccess';
  if (!file_exists($ht)) {
    @file_put_contents($ht, "Options -Indexes\nphp_flag engine off\n");
  }

  // مجلد خاص بكل عقار
  $propDir = $baseUploads . '/properties/' . (int)$property_id;
  if (!is_dir($propDir)) { @mkdir($propDir, 0775, true); }

  // الإعدادات
  $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
  $maxSize = 10 * 1024 * 1024; // 10MB

  $names  = $files['name']     ?? [];
  $tmps   = $files['tmp_name'] ?? [];
  $errs   = $files['error']    ?? [];
  $sizes  = $files['size']     ?? [];
  $types  = $files['type']     ?? [];
  $total  = is_array($names) ? count($names) : 0;

  for ($i = 0; $i < $total; $i++) {
    // تحقّق من حالة الرفع
    if (!isset($errs[$i]) || $errs[$i] !== UPLOAD_ERR_OK) continue;
    if (!isset($tmps[$i]) || !is_uploaded_file($tmps[$i])) continue;

    // نوع وحجم
    if (!empty($types[$i]) && !in_array($types[$i], $allowed)) continue;
    if (!empty($sizes[$i]) && $sizes[$i] > $maxSize) continue;

    // تأكيد أنها صورة
    $finfo = @getimagesize($tmps[$i]);
    if ($finfo === false) continue;

    // الامتداد واسم الملف
    $ext = image_type_to_extension($finfo[2], false) ?: 'jpg';
    $filename = 'p'.$property_id.'_'.bin2hex(random_bytes(6)).'.'.strtolower($ext);
    $destAbs  = $propDir . '/' . $filename;
    $destRel  = 'uploads/properties/' . $property_id . '/' . $filename; // يُخزن في DB

    if (move_uploaded_file($tmps[$i], $destAbs)) {
      // إدخال في جدول الصور (عمود file_path)
      try {
        $stmt = $pdo->prepare("INSERT INTO property_photos (property_id, file_path) VALUES (?, ?)");
        $stmt->execute([$property_id, $destRel]);
      } catch (\Throwable $e) {
        // لو الجدول غير موجود أو العمود مختلف، نتجاهل الإدراج لكن الملف محفوظ على القرص
      }
      $saved++;
    }
  }

  return $saved;
}

/**
 * إرجاع مسار صورة الغلاف (أول صورة) لعقار معيّن
 * @return string|null  مثال: uploads/properties/11/p11_xxx.jpeg
 */
function get_property_cover_path(PDO $pdo, int $propertyId): ?string {
  $stmt = $pdo->prepare("SELECT file_path FROM property_photos WHERE property_id = ? ORDER BY id ASC LIMIT 1");
  $stmt->execute([$propertyId]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  return $row['file_path'] ?? null;
}

// --- Favorites helpers ---
function is_favorite(PDO $pdo, int $userId, int $propertyId): bool {
  $st = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id=? AND property_id=? LIMIT 1");
  $st->execute([$userId, $propertyId]);
  return (bool)$st->fetchColumn();
}

function add_favorite(PDO $pdo, int $userId, int $propertyId): void {
  $st = $pdo->prepare("INSERT IGNORE INTO favorites (user_id, property_id) VALUES (?,?)");
  $st->execute([$userId, $propertyId]);
}

function remove_favorite(PDO $pdo, int $userId, int $propertyId): void {
  $st = $pdo->prepare("DELETE FROM favorites WHERE user_id=? AND property_id=?");
  $st->execute([$userId, $propertyId]);
}

/**
 * حذف جميع ملفات الصور لعقار معيّن من القرص
 * (يستخدم المسارات النسبية المخزنة في file_path داخل property_photos)
 */
function delete_property_files(PDO $pdo, int $propertyId): void {
  // اجلب كل المسارات النسبية للصور
  $st = $pdo->prepare("SELECT file_path FROM property_photos WHERE property_id = ?");
  $st->execute([$propertyId]);
  $paths = $st->fetchAll(PDO::FETCH_COLUMN);

  if (!$paths) return;

  $uploadsRoot = realpath(__DIR__ . '/../public/uploads');
  if (!$uploadsRoot) return;

  foreach ($paths as $rel) {
    if (!$rel) continue;

    // مسار مطلق للملف
    $abs = realpath(__DIR__ . '/../public/' . ltrim($rel, '/'));

    // أمان: تأكد أن الملف فعلاً داخل مجلد uploads
    if ($abs && str_starts_with($abs, $uploadsRoot) && is_file($abs)) {
      @unlink($abs);
    }
  }
}

/**
 * التحقق أن العقار مملوك للمستخدم الحالي (لمنع شخص من حذف عقار غيره)
 */
function user_owns_property(PDO $pdo, int $userId, int $propertyId): bool {
  $st = $pdo->prepare("SELECT 1 FROM properties WHERE id = ? AND owner_id = ? LIMIT 1");
  $st->execute([$propertyId, $userId]);
  return (bool)$st->fetchColumn();
}
