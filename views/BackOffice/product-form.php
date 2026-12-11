<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un produit : même page, comme activite-form.php chez le prof. L'administrateur choisit le vendeur.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/UserController.php';

requireRole('Administrateur');
$productC = new ProductController();
$errors = []; $edit = null; $d = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $sellers = (new UserController())->getAllUsers();   // tout utilisateur peut vendre
    if ($id !== null) {
        $edit = $productC->getProductById($id);
        if (!$edit) { flash('err', 'Produit introuvable.'); redirect('admin-marketplace'); }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-product-form', $id ? ['id' => $id] : []); }
        $d = $productC->cleanInput($_POST);
        $errors = $productC->validate($d);
        $oldImage = $edit['image'] ?? null; $image = $oldImage;
        if (!$errors) {
            try { $image = $productC->resolveImage($_FILES['image'] ?? null, !empty($_POST['remove_image']), $oldImage); }
            catch (RuntimeException $ex) { $errors['image'] = $ex->getMessage(); }
        }
        if (!$errors) {
            $product = $productC->makeProduct($d, $image);
            try {
                if ($id === null) { $productC->addProduct($product); flash('ok', 'Produit créé.'); }
                else              { $productC->updateProduct($product, $id); flash('ok', 'Produit modifié.'); }
            } catch (PDOException $ex) { if ($image !== $oldImage) $productC->deleteImage($image); throw $ex; }
            if ($image !== $oldImage) $productC->deleteImage($oldImage);
            redirect('admin-marketplace');   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $sellers = $sellers ?? [];
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$defaults = ['category' => 'Légumes', 'unit' => 'kg', 'status' => 'Publié'];
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($defaults[$k] ?? ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' un produit | AQUINTIQ'; $currentPage = 'admin-marketplace';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('shop', 28) ?></span><div><h1><?= $edit ? 'Modifier le produit #' . (int) $edit['id'] : 'Ajouter un produit' ?></h1><p>Tous les champs sont vérifiés en JavaScript puis en PHP.</p></div></div>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier' : 'Nouveau produit' ?></h2>
    <a class="btn-sec" href="<?= e(url('admin-marketplace')) ?>">Retour à la liste</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-product-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" enctype="multipart/form-data" data-validate novalidate>
    <?= csrfField() ?>
    <label>Vendeur<select name="seller_id" required data-label="Le vendeur" class="<?= $cls('seller_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($sellers as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $f('seller_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e($u['email']) ?>)</option><?php endforeach; ?>
    </select><?= $err('seller_id') ?></label>
    <label>Nom du produit<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom du produit" data-min="2" data-max="80" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Catégorie<select name="category" required data-label="La catégorie" class="<?= $cls('category') ?>">
      <?php foreach (Product::CATEGORIES as $cat => $emo): ?><option value="<?= e($cat) ?>" <?= $f('category') === $cat ? 'selected' : '' ?>><?= $emo ?> <?= e($cat) ?></option><?php endforeach; ?>
    </select><?= $err('category') ?></label>
    <label>Statut<select name="status">
      <?php foreach (Product::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select></label>
    <label>Prix (DT)<input name="price_dt" inputmode="decimal" value="<?= e((string) $f('price_dt')) ?>" required data-label="Le prix" data-type="number" data-minval="0.001" data-maxval="100000" class="<?= $cls('price_dt') ?>"><?= $err('price_dt') ?></label>
    <label>Unité<select name="unit" required data-label="L’unité" class="<?= $cls('unit') ?>">
      <?php foreach (Product::UNITS as $u): ?><option value="<?= e($u) ?>" <?= $f('unit') === $u ? 'selected' : '' ?>>par <?= e($u) ?></option><?php endforeach; ?>
    </select><?= $err('unit') ?></label>
    <label>Quantité disponible<input name="stock" inputmode="numeric" value="<?= e((string) $f('stock')) ?>" required data-label="La quantité" data-type="number" data-int data-minval="0" data-maxval="1000000" class="<?= $cls('stock') ?>"><?= $err('stock') ?></label>
    <label>Description (facultatif)<input name="description" value="<?= e((string) $f('description')) ?>" data-label="La description" data-max="500" class="<?= $cls('description') ?>"><?= $err('description') ?></label>
    <label>Photo du produit (facultatif)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="<?= $cls('image') ?>"><?= $err('image') ?></label>
    <?php if (!empty($edit['image'])): ?><label>Photo actuelle<span class="mp-curimg"><?= productPhoto($edit) ?> <span><input type="checkbox" name="remove_image" value="1"> Retirer</span></span></label><?php endif; ?>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/marketplace.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
