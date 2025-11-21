<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// الهيدر الأساسي للموقع (فيه <html> + <head> + ربط الـ CSS)
require_once __DIR__ . '/../includes/header.php';
?>

<!-- نخفي النافبار الافتراضي في هذه الصفحة فقط -->
<style>
  .nav { display: none; }
</style>

<?php
// الهيدر الخاص بصفحة الهبوط (تصميم وتيد)
include __DIR__ . '/landing_header.php';
?>

<main class="landing container" dir="rtl">

  <!-- الهيرو -->
  <section class="hero hero-gradient">
    <div class="hero-wrap">

      <!-- الجزء النصّي -->
      <div class="hero-copy">
        <span class="hero-badge">Mulath · منصة عقارية ذكية</span>

        <h1>منصّة مُلاذ للعقارات</h1>

        <p>
          استكشف وقارن وتواصل بسهولة — تجربة موثوقة وذكية للبحث عن العقار المثالي،
          مع أدوات فعّالة للبحث المتقدم وتصفّح العقارات في دقائق.
        </p>

        <div class="cta">
          <a href="listings.php" class="btn primary">تصفح العقارات</a>
          <a href="login.php" class="btn ghost">تسجيل الدخول</a>
        </div>

        <div class="hero-tags">
          <span>بحث متقدّم</span>
          <span>تواصل مباشر</span>
          <span>تجربة موثوقة</span>
        </div>
      </div>

      <!-- صورة اللوقو -->
      <div class="hero-visual">
        <!-- غيّري الاسم لو عدلتي ملف الصورة -->
        <img class="hero-logo-main" src="assets/img/logo.png.png" alt="Mulath">
      </div>

    </div>
  </section>

  <!-- نبذة عن ملاذ -->
  <section class="about-brief">
    <h2>عن مُلاذ</h2>
    <p>
      مُلاذ هو تطبيق عقاري ذكي يساعدك على العثور على العقار المناسب بسهولة،
      ويقدّم لك تجربة استخدام سلسة وموثوقة باستخدام تقنيات متقدمة.
    </p>
    <a href="services.php" class="link">اقرأ المزيد</a>
  </section>

  <!-- الميزات -->
  <section class="features-section">
    <h2>الميزات</h2>
    <div class="features-cards">

      <article class="feature-card">
        <div class="icon">🔍</div>
        <h3>بحث متقدم</h3>
        <p>فلترة العقارات حسب المدينة، السعر، المساحة وعدد الغرف بطريقة سهلة.</p>
      </article>

      <article class="feature-card">
        <div class="icon">🏠</div>
        <h3>عقارات حديثة</h3>
        <p>عرض أحدث العقارات المضافة من المالكين والوكلاء في مختلف المناطق.</p>
      </article>

      <article class="feature-card">
        <div class="icon">📋</div>
        <h3>إدارة عقار المالك</h3>
        <p>صفحة تحكم سهلة للمالك لإدارة العقارات المضافة وتحديث بياناتها.</p>
      </article>

      <article class="feature-card">
        <div class="icon">💬</div>
        <h3>تواصل مباشر</h3>
        <p>التواصل مع المالك أو المستشار العقاري داخل المنصة بسهولة.</p>
      </article>

    </div>
  </section>

</main>

<!-- ===== فوتر صفحة الهبوط (شبيه وتيد) ===== -->
<footer class="landing-footer">
  <div class="foot-container">

    <!-- اللوقو -->
    <div class="foot-logo">
      <img src="assets/img/logo.png.png" alt="Mulath">
      <span>ملاذ</span>
    </div>

    <!-- الروابط -->
    <div class="foot-links">
      <a href="index.php">الصفحة الرئيسية</a>
      <a href="login.php">تسجيل الدخول</a>
      <a href="#">الشروط والأحكام</a>
      <a href="#">الخصوصية</a>
      <a href="#">تواصل معنا</a>
    </div>

    <!-- السوشيال -->
    <div class="foot-social">
      <span class="icon">X</span>
      <span class="icon">IG</span>
      <span class="icon">IN</span>
    </div>

  </div>

  <hr>

  <div class="foot-bottom">
    <p>© 2025 Mulath Co.</p>
    <p>support@mulath.app</p>
  </div>
</footer>

<?php
// فوتر المشروع الأساسي (غالباً فيه سكربتات + إغلاق body/html)
require_once __DIR__ . '/../includes/footer.php';
?>
