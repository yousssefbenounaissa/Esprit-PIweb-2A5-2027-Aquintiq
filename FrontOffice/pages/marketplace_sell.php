<?php
/** Formulaire « Vendre un produit » (ajout) et « Modifier » (?id=). Même principe que activite-form.php + activite-traitement.php du prof. */
require_once __DIR__ . '/../../app/Controllers/ProductController.php';
require_once __DIR__ . '/../../app/Controllers/SellerController.php';

$productC = new ProductController();
$sellerC  = new SellerController();
$sellers  = $sellerC->getAllSellers();

$id   = (int) ($_GET['id'] ?? 0);
$edit = $id > 0;
$fromAdmin = ($_GET['back'] ?? '') === 'admin';   // venu du Back Office : on peut choisir le vendeur. Sinon : le vendeur est le compte connecté.

$mySeller = null;
if (!$fromAdmin) {
    if (empty($_SESSION['user'])) {
        echo '<section class="page-head mp-head slim"><div class="wrap"><h1>Vendre un produit</h1></div></section>';
        echo '<div class="wrap mp-wrap"><div class="mp-empty"><span>🔒</span><h3>Connectez-vous pour vendre un produit</h3><p>Vos produits sont liés à votre compte.</p><p><a class="btn btn-green" href="' . e(url('login')) . '">Se connecter</a></p></div></div>';
        return;
    }
    $mySeller = $sellerC->getSellerForUser($_SESSION['user']);
}

// Valeurs affichées dans le formulaire
$old = ['seller_id' => $mySeller ? $mySeller['id'] : '', 'name' => '', 'category' => 'Légumes', 'price_dt' => '', 'unit' => 'kg', 'stock' => '', 'description' => '', 'status' => 'Publié'];
if ($edit) {
    $found = $productC->getProductById($id);
    if (!$found) {
        http_response_code(404);
        echo '<div class="wrap mp-wrap"><h1>Produit introuvable</h1><p><a class="btn btn-green" href="' . e(url('marketplace')) . '">Retour au catalogue</a></p></div>';
        return;
    }
    // Un vendeur ne modifie que ses propres produits
    if (!$fromAdmin && (int) $found['seller_id'] !== (int) ($mySeller['id'] ?? 0)) {
        http_response_code(403);
        echo '<div class="wrap mp-wrap"><h1>Ce produit n’est pas à vous</h1><p><a class="btn btn-green" href="' . e(url('marketplace-mine')) . '">Mes produits</a></p></div>';
        return;
    }
    $old = array_merge($old, $found);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sellerId = $fromAdmin ? (int) ($_POST['seller_id'] ?? 0) : (int) ($mySeller['id'] ?? 0);
    $name     = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $unit     = trim($_POST['unit'] ?? '');
    $price    = str_replace(',', '.', trim($_POST['price_dt'] ?? ''));
    $stock    = trim($_POST['stock'] ?? '');
    $descr    = trim($_POST['description'] ?? '');
    $status   = ($_POST['status'] ?? '') === 'Brouillon' ? 'Brouillon' : 'Publié';

    if ($sellerId <= 0)                                   $errors[] = 'Choisissez le vendeur.';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80)    $errors[] = 'Le nom du produit doit contenir 2 à 80 caractères.';
    if (!isset(Product::CATEGORIES[$category]))           $errors[] = 'Choisissez une catégorie.';
    if (!in_array($unit, Product::UNITS, true))           $errors[] = 'Choisissez une unité (kg, L, pièce, botte).';
    if (!is_numeric($price) || (float) $price <= 0)       $errors[] = 'Le prix est obligatoire et doit être supérieur à 0 DT.';
    if ($stock === '' || !ctype_digit($stock))            $errors[] = 'La quantité doit être un nombre entier positif ou nul.';
    if (mb_strlen($descr) > 500)                          $errors[] = 'La description ne doit pas dépasser 500 caractères.';

    if (empty($errors)) {
        $product = new Product($sellerId, $name, $category, $descr !== '' ? $descr : null, (float) $price, $unit, (int) $stock, $status);

        if ($edit) $productC->updateProduct($product, $id);
        else       $productC->addProduct($product);

        header('Location: ' . url($fromAdmin ? 'admin-marketplace' : 'marketplace-mine'));
        exit;
    }
    $old = array_merge($old, $_POST);   // on garde ce que la personne a saisi
}
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><?= icon('leaf', 16) ?> Espace vendeur</p>
    <h1><?= $edit ? 'Modifier le produit' : 'Mettre un produit en vente' ?></h1>
    <p class="lead">Indiquez le produit, son prix et la quantité disponible.</p>
  </div>
</section>

<div class="wrap mp-wrap">
  <?php if ($errors): ?>
    <div class="flash err" role="alert"><ul class="mp-errors"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form class="form mp-form" method="post" action="" novalidate>
    <?php if ($fromAdmin): ?>
    <label>Vendeur
      <select name="seller_id">
        <option value="">-- Choisir le vendeur --</option>
        <?php foreach ($sellers as $s): ?>
          <option value="<?= (int) $s['id'] ?>" <?= (int) $old['seller_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['first_name'] . ' ' . $s['last_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php else: ?>
      <div class="mp-seller-line"><?= icon('users', 18) ?> Vendeur : <b><?= e(trim($mySeller['first_name'] . ' ' . $mySeller['last_name'])) ?></b></div>
    <?php endif; ?>

    <label>Nom du produit
      <input type="text" name="name" maxlength="80" value="<?= e((string) $old['name']) ?>" placeholder="Ex. Tomates bio, Bananes…">
    </label>

    <div class="mp-two">
      <label>Catégorie
        <select name="category">
          <?php foreach (Product::CATEGORIES as $cat => $emo): ?>
            <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= $emo ?> <?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Statut
        <select name="status">
          <option value="Publié" <?= $old['status'] === 'Publié' ? 'selected' : '' ?>>Publié (visible par tous)</option>
          <option value="Brouillon" <?= $old['status'] === 'Brouillon' ? 'selected' : '' ?>>Brouillon (caché)</option>
        </select>
      </label>
    </div>

    <div class="mp-three">
      <label>Prix (DT)
        <input type="number" name="price_dt" min="0.001" step="0.001" value="<?= e((string) $old['price_dt']) ?>" placeholder="2.500">
      </label>
      <label>Unité
        <select name="unit">
          <?php foreach (Product::UNITS as $u): ?><option value="<?= e($u) ?>" <?= $old['unit'] === $u ? 'selected' : '' ?>>par <?= e($u) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Quantité disponible
        <input type="number" name="stock" min="0" step="1" value="<?= e((string) $old['stock']) ?>" placeholder="120">
      </label>
    </div>

    <label>Description (facultatif)
      <textarea name="description" rows="4" maxlength="500" placeholder="Origine, variété, mode de culture…"><?= e((string) ($old['description'] ?? '')) ?></textarea>
    </label>

    <div class="mp-actions">
      <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Mettre en vente' ?></button>
      <a class="btn mp-outline" href="<?= e(url($fromAdmin ? 'admin-marketplace' : ($edit ? 'marketplace-mine' : 'marketplace'))) ?>">Annuler</a>
    </div>
  </form>
</div>
