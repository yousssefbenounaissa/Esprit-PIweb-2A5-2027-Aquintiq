<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('users', 28) ?></span><div><h1>Utilisateurs</h1><p>Créer, modifier, supprimer les comptes et changer les rôles.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2>Liste des utilisateurs (<?= count($users) ?>)</h2>
    <a class="btn-add" href="<?= e(url('admin-user-form')) ?>">+ Ajouter</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Rôle</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): $self = (int) $u['id'] === (int) $me['id']; ?>
      <tr>
        <td><?= (int) $u['id'] ?></td>
        <td><?= e($u['name']) ?><?= $self ? ' <small>(vous)</small>' : '' ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['phone'] ?? '') ?></td>
        <td>
          <form class="inline-form" method="post" action="<?= e(url('admin-users')) ?>"><?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <select class="role-sel" name="role_id" aria-label="Rôle de <?= e($u['name']) ?>" data-autosubmit>
              <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (int) $u['role_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
            </select><noscript><button>OK</button></noscript>
          </form>
        </td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-user-form', ['id' => (int) $u['id']])) ?>">Modifier</a>
          <?php if (!$self): ?>
          <form class="inline-form" method="post" action="<?= e(url('admin-user-delete')) ?>" data-confirm="Supprimer <?= e($u['name']) ?> ?"><?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6">Aucun utilisateur.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
