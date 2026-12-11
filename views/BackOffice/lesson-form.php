<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un cours : vidéo importée (MP4/WebM ≤ 100 Mo) ou URL, article, ressources.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/CourseController.php';

requireRole('Administrateur');
$cC = new CourseController(); $fC = new FormationController();
$errors = []; $edit = null; $d = []; $formations = []; $curLinks = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $formations = $fC->searchFormations(new TrainingSearch(0), false);
    if ($id !== null) { $edit = $cC->getCourseById($id); if (!$edit) notFound(); $curLinks = $cC->getLinks([$id])[$id] ?? []; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-lesson-form', $id ? ['id' => $id] : []); }
        $file = $_FILES['video_file'] ?? null;
        $hasUpload = $file && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $remove = !empty($_POST['remove_video']);
        $d = $cC->cleanInput($_POST, $remove ? null : $edit, $hasUpload);
        $upErr = $hasUpload ? $cC->validateVideoUpload($file) : null;
        $errors = $cC->validate($d, (int) $id, $upErr, $hasUpload);
        if (!$errors) {
            $oldVideo = $edit['video_url'] ?? null; $stored = null;
            if ($hasUpload) { $stored = $cC->storeVideo($file); if ($stored === null) $errors['video_file'] = 'Impossible d’enregistrer la vidéo sur le serveur.'; else $d['video_url'] = $stored; }
            if (!$errors) {
                try {
                    $cC->saveWithLinks($cC->makeCourse($d), $cC->parseLinks($d['links']), (int) $id, (int) ($edit['formation_id'] ?? 0));
                } catch (PDOException $ex) { if ($stored) $cC->deleteVideo($stored); throw $ex; }
                if ($oldVideo && $oldVideo !== ($d['video_url'] ?: null)) $cC->deleteVideo($oldVideo);   // ancienne vidéo remplacée ou retirée
                flash('ok', $id === null ? 'Cours ajouté.' : 'Cours modifié.');
                redirect('admin-training');
            }
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/update-formations.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'sort_order' ? '1' : ''));
$linksText = $d['links'] ?? implode("\n", $curLinks);
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$isUp = !empty($edit['video_url']) && str_starts_with((string) $edit['video_url'], 'uploads/training/');
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' un cours | AQUINTIQ'; $currentPage = 'admin-training';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier le cours #' . (int) $edit['id'] : 'Ajouter un cours' ?></h2><a class="btn-sec" href="<?= e(url('admin-training')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-lesson-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" enctype="multipart/form-data" data-tvalidate novalidate>
    <?= csrfField() ?>
    <label>Formation<select name="formation_id" required data-label="La formation" class="<?= $cls('formation_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($formations as $fo): ?><option value="<?= (int) $fo['id'] ?>" <?= (string) $f('formation_id') === (string) $fo['id'] ? 'selected' : '' ?>><?= e($fo['title']) ?></option><?php endforeach; ?></select><?= $err('formation_id') ?></label>
    <label>Titre du cours<input name="title" value="<?= e((string) $f('title')) ?>" required data-label="Le titre" data-min="3" data-max="120" class="<?= $cls('title') ?>"><?= $err('title') ?></label>
    <label>Durée (heures)<input name="duration_h" inputmode="numeric" value="<?= e((string) $f('duration_h')) ?>" required data-label="La durée" data-int data-num-min="1" data-num-max="200" class="<?= $cls('duration_h') ?>"><?= $err('duration_h') ?></label>
    <label>Ordre<input name="sort_order" inputmode="numeric" value="<?= e((string) $f('sort_order')) ?>" required data-label="L’ordre" data-int data-num-min="1" data-num-max="999" class="<?= $cls('sort_order') ?>"><?= $err('sort_order') ?></label>
    <label class="span2">Résumé<textarea name="description" data-label="Le résumé" data-max="4000" class="<?= $cls('description') ?>"><?= e((string) $f('description')) ?></textarea><?= $err('description') ?></label>
    <label class="span2">Article<textarea name="article" rows="6" data-label="L’article" data-max="12000" class="<?= $cls('article') ?>"><?= e((string) $f('article')) ?></textarea><?= $err('article') ?></label>
    <label>Vidéo par URL (YouTube ou MP4/WebM)<input name="video_url" value="<?= e(str_starts_with((string) $f('video_url'), 'uploads/training/') ? '' : (string) $f('video_url')) ?>" data-label="L’URL vidéo" data-max="500" class="<?= $cls('video_url') ?>"><?= $err('video_url') ?></label>
    <label>…ou importer une vidéo (MP4/WebM, 100 Mo max)<input type="file" name="video_file" accept="video/mp4,video/webm" class="<?= $cls('video_file') ?>"><?= $err('video_file') ?></label>
    <?php if (!empty($edit['video_url'])): ?><div class="span2"><small>Vidéo actuelle : <?= $isUp ? 'fichier importé' : e((string) $edit['video_url']) ?></small> <label class="eq-check"><input type="checkbox" name="remove_video" value="1"> Retirer la vidéo actuelle</label></div><?php endif; ?>
    <label class="span2">Ressources (une URL par ligne, 10 maximum)<textarea name="links" rows="3" class="<?= $cls('links') ?>"><?= e((string) $linksText) ?></textarea><?= $err('links') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/training.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
