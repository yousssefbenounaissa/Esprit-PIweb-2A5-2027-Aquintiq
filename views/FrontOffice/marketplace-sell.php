<?php
// « Vendre un produit » (ajout) et « Modifier » (?id=) : même page, comme activite-form.php chez le prof. Tout utilisateur connecté peut vendre.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

$me = requireAuth();
if (!canSell()) forbidden();   // le compte Acheteur ne vend pas
$productC = new ProductController();
$errors = []; $edit = null; $d = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    if ($id !== null) {
        $edit = $productC->getProductById($id);
        if (!$edit) notFound();
        if (!$productC->canEdit($edit, $me)) forbidden();   // un vendeur ne modifie que ses propres produits
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('marketplace-sell', $id ? ['id' => $id] : []); }
        $d = $productC->cleanInput($_POST);
        $d['seller_id'] = (int) $me['id'];   // le vendeur, c'est toujours le compte connecté
        $errors = $productC->validate($d);
        $oldImage = $edit['image'] ?? null; $image = $oldImage;
        if (!$errors) {
            try { $image = $productC->resolveImage($_FILES['image'] ?? null, !empty($_POST['remove_image']), $oldImage); }
            catch (RuntimeException $ex) { $errors['image'] = $ex->getMessage(); }
        }
        if (!$errors) {
            $product = $productC->makeProduct($d, $image);
            try {
                if ($id === null) { $productC->addProduct($product); flash('ok', 'Produit mis en vente.'); }
                else              { $productC->updateProduct($product, $id); flash('ok', 'Produit modifié.'); }
            } catch (PDOException $ex) { if ($image !== $oldImage) $productC->deleteImage($image); throw $ex; }
            if ($image !== $oldImage) $productC->deleteImage($oldImage);   // l'ancienne photo est remplacée
            redirect('marketplace-mine');   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$defaults = ['category' => 'Légumes', 'unit' => 'kg', 'status' => 'Publié'];
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($defaults[$k] ?? ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$title = ($edit ? 'Modifier le produit' : 'Vendre un produit') . ' | Marketplace'; $currentPage = 'marketplace';
require __DIR__ . '/includes/top.php';
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><?= icon('leaf', 16) ?> Espace vendeur</p>
    <h1><?= $edit ? 'Modifier le produit' : 'Mettre un produit en vente' ?></h1>
    <p class="lead">Indiquez le produit, son prix et la quantité disponible.</p>
  </div>
</section>

<div class="wrap mp-wrap">
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

  <form class="form mp-form" method="post" action="<?= e(url('marketplace-sell', $edit ? ['id' => (int) $edit['id']] : [])) ?>" enctype="multipart/form-data" data-validate novalidate>
    <?= csrfField() ?>
    <div class="mp-seller-line"><?= icon('users', 18) ?> Vendeur : <b><?= e($me['name']) ?></b></div>

    <label>Nom du produit
      <input type="text" name="name" maxlength="80" value="<?= e((string) $f('name')) ?>" placeholder="Ex. Tomates bio, Bananes…" required data-label="Le nom du produit" data-min="2" data-max="80" class="<?= $cls('name') ?>"><?= $err('name') ?>
    </label>

    <div class="mp-two">
      <label>Catégorie
        <select name="category" required data-label="La catégorie" class="<?= $cls('category') ?>">
          <?php foreach (Product::CATEGORIES as $cat => $emo): ?>
            <option value="<?= e($cat) ?>" <?= $f('category') === $cat ? 'selected' : '' ?>><?= $emo ?> <?= e($cat) ?></option>
          <?php endforeach; ?>
        </select><?= $err('category') ?>
      </label>
      <label>Statut
        <select name="status">
          <option value="Publié" <?= $f('status') === 'Publié' ? 'selected' : '' ?>>Publié (visible par tous)</option>
          <option value="Brouillon" <?= $f('status') === 'Brouillon' ? 'selected' : '' ?>>Brouillon (caché)</option>
        </select>
      </label>
    </div>

    <div class="mp-three">
      <label>Prix (DT)
        <input name="price_dt" inputmode="decimal" value="<?= e((string) $f('price_dt')) ?>" placeholder="2.500" required data-label="Le prix" data-type="number" data-minval="0.001" data-maxval="100000" class="<?= $cls('price_dt') ?>"><?= $err('price_dt') ?>
      </label>
      <label>Unité
        <select name="unit" required data-label="L’unité" class="<?= $cls('unit') ?>">
          <?php foreach (Product::UNITS as $u): ?><option value="<?= e($u) ?>" <?= $f('unit') === $u ? 'selected' : '' ?>>par <?= e($u) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Quantité disponible
        <input name="stock" inputmode="numeric" value="<?= e((string) $f('stock')) ?>" placeholder="120" required data-label="La quantité" data-type="number" data-int data-minval="0" data-maxval="1000000" class="<?= $cls('stock') ?>"><?= $err('stock') ?>
      </label>
    </div>

    <label>Description (facultatif)
      <textarea name="description" rows="4" maxlength="500" placeholder="Origine, variété, mode de culture…" data-label="La description" data-max="500" class="<?= $cls('description') ?>"><?= e((string) $f('description')) ?></textarea><?= $err('description') ?>
    </label>

    <label>Photo du produit (facultatif)
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="<?= $cls('image') ?>"><?= $err('image') ?>
      <small class="mp-hint">JPG, PNG ou WebP, 2 Mo maximum. Sans photo, une photo du produit est cherchée automatiquement sur Wikipédia (ou un emoji si elle n’est pas trouvée).</small>
    </label>
    <?php if (!empty($edit['image'])): ?>
      <div class="mp-curimg"><?= productPhoto($edit) ?> <label class="mp-check"><input type="checkbox" name="remove_image" value="1"> Retirer la photo actuelle</label></div>
    <?php endif; ?>

    <div class="mp-actions">
      <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Mettre en vente' ?></button>
      <a class="btn mp-outline" href="<?= e(url($edit ? 'marketplace-mine' : 'marketplace')) ?>">Annuler</a>
    </div>
  </form>
</div>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/marketplace.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
