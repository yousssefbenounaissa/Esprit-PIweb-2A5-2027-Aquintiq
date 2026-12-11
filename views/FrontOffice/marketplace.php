<?php
// Catalogue du Marketplace (public) : produits publiés, recherche, filtres et tri.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

$productC = new ProductController();
// Filtres envoyés par le formulaire (GET)
$num = function ($v) { $v = str_replace(',', '.', trim((string) $v)); return is_numeric($v) && $v >= 0 ? $v : ''; };
$f = [
    'q'        => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
    'category' => (string) ($_GET['category'] ?? ''),
    'min'      => $num($_GET['min'] ?? ''),
    'max'      => $num($_GET['max'] ?? ''),
    'in_stock' => !empty($_GET['in_stock']),
    'sort'     => (string) ($_GET['sort'] ?? 'recent'),
];
if (!isset(Product::CATEGORIES[$f['category']])) $f['category'] = '';
try {
    $products = $productC->getPublishedProducts($f);
    $counts   = $productC->getCategoryCounts();
} catch (PDOException $e) {
    $products = $counts = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$total = array_sum($counts);
$flash = takeFlash();
$qs = fn(array $over) => url('marketplace', array_filter(array_merge($f, $over), fn($v) => $v !== '' && $v !== false && $v !== null));
$title = 'Marketplace | AQUINTIQ'; $currentPage = 'marketplace';
$extraScripts = '<script src="' . asset('js/marketplace.js') . '"></script>';
require __DIR__ . '/includes/top.php';
?>
<?php if (!empty($flash)): ?><div class="wrap"><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div></div><?php endif; ?>
<section class="page-head mp-head">
  <div class="wrap">
    <p class="kicker"><?= icon('shop', 16) ?> Marketplace</p>
    <h1>Du producteur à votre panier</h1>
    <p class="lead">Tomates, bananes, huile d’olive, dattes… achetez directement auprès des agriculteurs tunisiens.</p>
    <form class="mp-search" method="get" action="<?= e(url('marketplace')) ?>" id="mpFilters" role="search">
      <?= icon('search', 20) ?>
      <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher un produit ou un vendeur (ex. tomates, Ahmed…)" maxlength="60" aria-label="Rechercher">
      <button class="btn btn-lime" type="submit">Rechercher</button>
    </form>
  </div>
</section>

<div class="wrap mp-wrap">
  <nav class="mp-cats" aria-label="Catégories">
    <a class="<?= $f['category'] === '' ? 'on' : '' ?>" href="<?= e($qs(['category' => ''])) ?>"><span>🧺</span> Tous <b><?= (int) $total ?></b></a>
    <?php foreach (Product::CATEGORIES as $cat => $emo): ?>
      <a class="<?= $f['category'] === $cat ? 'on' : '' ?>" href="<?= e($qs(['category' => $cat])) ?>"><span><?= $emo ?></span> <?= e($cat) ?> <b><?= (int) ($counts[$cat] ?? 0) ?></b></a>
    <?php endforeach; ?>
  </nav>

  <div class="mp-layout">
    <aside class="mp-filters">
      <h2>Filtres</h2>
      <label>Catégorie
        <select name="category" form="mpFilters">
          <option value="">Toutes</option>
          <?php foreach (array_keys(Product::CATEGORIES) as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $f['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="mp-range">
        <label>Prix min (DT)<input type="number" name="min" form="mpFilters" min="0" step="0.1" value="<?= e($f['min']) ?>" placeholder="0"></label>
        <label>Prix max (DT)<input type="number" name="max" form="mpFilters" min="0" step="0.1" value="<?= e($f['max']) ?>" placeholder="∞"></label>
      </div>
      <label class="mp-check"><input type="checkbox" name="in_stock" value="1" form="mpFilters" <?= $f['in_stock'] ? 'checked' : '' ?>> Uniquement en stock</label>
      <button class="btn btn-green" type="submit" form="mpFilters">Appliquer</button>
      <a class="mp-reset" href="<?= e(url('marketplace')) ?>">Réinitialiser</a>
      <div class="mp-btns">
        <?php if (canSell()): ?>
        <a class="btn btn-lime" href="<?= e(url('marketplace-sell')) ?>"><?= icon('leaf', 18) ?> Vendre un produit</a>
        <a class="btn" href="<?= e(url('marketplace-mine')) ?>">Mes produits</a>
        <?php elseif (!empty($_SESSION['user'])): ?>
        <a class="btn" href="<?= e(url('marketplace-mine')) ?>">Mes commandes</a>
        <?php endif; ?>
      </div>
    </aside>

    <section>
      <div class="mp-bar">
        <p><b><?= count($products) ?></b> produit<?= count($products) > 1 ? 's' : '' ?><?= $f['q'] !== '' ? ' pour « ' . e($f['q']) . ' »' : '' ?></p>
        <label>Trier par
          <select name="sort" form="mpFilters" onchange="this.form.submit()">
            <?php foreach (['recent' => 'Plus récents', 'price_asc' => 'Prix croissant', 'price_desc' => 'Prix décroissant', 'name' => 'Nom (A–Z)', 'stock' => 'Plus grande quantité'] as $k => $l): ?>
              <option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <?php if (!$products): ?>
        <div class="mp-empty"><span>🔎</span><h3>Aucun produit trouvé</h3><p>Modifiez vos filtres ou <a href="<?= e(url('marketplace')) ?>">réinitialisez la recherche</a>.</p></div>
      <?php else: ?>
        <div class="mp-grid">
          <?php foreach ($products as $item): $card = $item; require __DIR__ . '/includes/product-card.php'; endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php
require __DIR__ . '/includes/bottom.php';
