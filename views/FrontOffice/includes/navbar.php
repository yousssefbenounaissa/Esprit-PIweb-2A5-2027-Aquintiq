<?php
$currentPage = $currentPage ?? '';
$isBuyerOnly = ($_SESSION['user']['role'] ?? '') === 'Acheteur';   // l'acheteur n'a accès qu'au Marketplace
$frontModules = array_filter(modules(), fn($mod, $k) => $mod['front'] && (!$isBuyerOnly || $k === 'marketplace'), ARRAY_FILTER_USE_BOTH);
$inModules = array_key_exists($currentPage, $frontModules);
?>
<!-- Navbar Start -->
<header class="nav">
  <div class="wrap nav-in">
    <a class="brand" href="<?= url('home') ?>"><img src="<?= asset('img/logo.png') ?>" alt="AQUINTIQ"></a>
    <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
    <nav class="nav-links" id="navLinks">
      <a class="<?= navActive('home', $currentPage) ?>" href="<?= url('home') ?>">Accueil</a>
      <div class="has-sub">
        <a class="<?= $inModules ? 'active' : '' ?>" href="#" tabindex="0">Services <span class="caret">▾</span></a>
        <div class="sub">
          <?php foreach ($frontModules as $navKey => $navMod): ?>
            <a class="<?= navActive($navKey, $currentPage) ?>" href="<?= url($navKey) ?>"><?= icon($navMod['icon'], 18) ?><?= e($navMod['label']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <a class="<?= navActive('about', $currentPage) ?>" href="<?= url('about') ?>">À propos</a>
      <a class="<?= navActive('contact', $currentPage) ?>" href="<?= url('contact') ?>">Contact</a>
      <?php if (($_SESSION['user']['role'] ?? '') === 'Administrateur'): ?>
      <a class="nav-cta" href="<?= url('admin-dashboard') ?>">Espace admin</a>
      <?php endif; ?>
    </nav>
    <?php if (canBuy()): ?>
    <a class="nav-cart <?= navActive('cart', $currentPage) ?>" href="<?= url('cart') ?>" aria-label="Panier (<?= cartCount() ?> produit<?= cartCount() > 1 ? 's' : '' ?>)" title="Mon panier">
      <?= icon('cart', 24) ?><span class="cart-badge" <?= cartCount() ? '' : 'hidden' ?>><?= cartCount() ?></span>
    </a>
    <?php endif; ?>
    <?php require __DIR__ . '/avatar.php'; ?>
  </div>
</header>
<!-- Navbar End -->
