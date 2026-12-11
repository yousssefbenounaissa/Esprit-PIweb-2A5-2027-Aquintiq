<?php
// Conversation d'un apprenant avec le formateur d'une formation (Back Office) : lire et répondre. ?formation=3&farmer=5
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/CourseChatController.php';

$me = requireRole('Administrateur');
$fid = (int) ($_GET['formation'] ?? $_POST['formation'] ?? 0); $farmer = (int) ($_GET['farmer'] ?? $_POST['farmer'] ?? 0);
$chat = new CourseChatController(); $f = null; $messages = [];
try {
    $f = (new FormationController())->getFormationById($fid);
    if (!$f || !$chat->hasThread($fid, $farmer)) notFound();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
        else { [$ok, $msg] = $chat->reply($me, $fid, $farmer, (string) ($_POST['body'] ?? '')); flash($ok ? 'ok' : 'err', $msg); }
        redirect('admin-training-chat', ['formation' => $fid, 'farmer' => $farmer]);
    }
    $chat->markReadByInstructor($fid, $farmer);
    $messages = $chat->getMessages($fid, $farmer);
} catch (PDOException $e) { flash('err', 'Base de données indisponible.'); redirect('admin-training'); }
$flash = takeFlash();
$title = 'Admin – Questions | AQUINTIQ'; $currentPage = 'admin-training';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2>Questions – <?= e($f['title']) ?></h2><a class="btn-sec" href="<?= e(url('admin-training')) ?>#questions">Retour</a></div>
  <div class="tr-admin-chat">
    <div class="tr-chat-messages"><?php foreach ($messages as $m) echo trBubble($m); ?></div>
    <form class="tr-chat-form" method="post" action="<?= e(url('admin-training-chat')) ?>" data-tvalidate novalidate><?= csrfField() ?>
      <input type="hidden" name="formation" value="<?= $fid ?>"><input type="hidden" name="farmer" value="<?= $farmer ?>">
      <label>Votre réponse<textarea name="body" required data-label="La réponse" data-max="2000"></textarea></label><button class="btn-add" type="submit">Répondre</button></form>
  </div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/training.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
