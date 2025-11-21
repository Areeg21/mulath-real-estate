<?php require_once __DIR__.'/../includes/header.php'; require_login(); ?>
<section class="hero"><div class="container">
  <h1>ابحث حسب مواصفاتك</h1>
</div></section>

<div class="card" style="max-width:820px;margin:16px auto">
  <form class="grid" method="get" action="<?= BASE_URL ?>/match_results.php">
    <div class="row">
      <div style="flex:1"><label>المدينة</label><input class="input" name="city"></div>
      <div style="flex:1"><label>الموقع (حي/شارع)</label><input class="input" name="location"></div>
      <div style="flex:1"><label>الميزانية (ر.س)</label><input class="input" type="number" name="budget"></div>
    </div>
    <div class="row">
      <div style="flex:1"><label>غرف ≥</label><input class="input" type="number" name="rooms" value="0"></div>
      <div style="flex:1"><label>حمّامات ≥</label><input class="input" type="number" name="bathrooms" value="0"></div>
      <div style="flex:1"><label>مطابخ ≥</label><input class="input" type="number" name="kitchens" value="0"></div>
      <div style="flex:1"><label>مساحة ≥ (م²)</label><input class="input" type="number" name="area" value="0"></div>
    </div>
    <button class="btn primary" style="width:100%">اعرض النتائج</button>
  </form>
</div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
