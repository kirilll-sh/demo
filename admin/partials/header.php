<?php
declare(strict_types=1);

$activeNav = $activeNav ?? '';
?>
<header class="admin-header">
  <div class="admin-container admin-header__inner">
    <a href="index.php" class="admin-brand">Монолит Кухни <span>CRM</span></a>
    <nav class="admin-nav">
      <a href="index.php" class="admin-nav__link <?= $activeNav === 'leads' ? 'is-active' : '' ?>">Заявки</a>
      <a href="pricing.php" class="admin-nav__link <?= $activeNav === 'pricing' ? 'is-active' : '' ?>">Цены и расчёт</a>
      <a href="content.php" class="admin-nav__link <?= $activeNav === 'content' ? 'is-active' : '' ?>">Проекты и условия</a>
      <a href="settings.php" class="admin-nav__link <?= $activeNav === 'settings' ? 'is-active' : '' ?>">Настройки</a>
    </nav>
    <div class="admin-user">
      <a href="../index.html" target="_blank" rel="noopener" class="admin-nav__link">На сайт</a>
      <span><?= e($_SESSION['admin_login'] ?? '') ?></span>
      <form method="POST" action="logout.php" style="margin:0;">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
        <button type="submit" class="btn btn--outline">Выйти</button>
      </form>
    </div>
  </div> 
</header>
