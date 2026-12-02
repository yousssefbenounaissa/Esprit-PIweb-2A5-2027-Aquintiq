<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/PasswordResetController.php';

/** Paramètres du compte connecté : nom, téléphone, photo de profil. Utilisé par app/Views/pages/account.php. */
class AccountController extends Controller {

    private const MAX_BYTES = 2097152; // 2 Mo

    /**
     * Enregistre le profil. Lance une RuntimeException (message affichable) si une donnée est invalide.
     * Renvoie ['photoChanged' => bool, 'photo' => ?string] pour mettre la session à jour.
     */
    public function saveProfile(int $id, string $name, string $phone, ?array $file, bool $removePhoto): array {
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80)                    throw new RuntimeException('Entrez votre nom complet (2 à 80 caractères).');
        if ($phone !== '' && !preg_match('/^[0-9+()\s.\-]{6,20}$/', $phone))  throw new RuntimeException('Numéro de téléphone invalide.');

        $users = new UserController();
        $newFile = null; $photoChanged = false; $photo = null;
        $oldPhoto = $users->getUserById($id)['photo'] ?? null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newFile = $photo = $this->storePhoto($file, $id); $photoChanged = true;
        } elseif ($removePhoto) {
            $photoChanged = true;
        }
        try {
            $users->updateProfile($id, $name, $phone !== '' ? $phone : null, $photoChanged, $photo);
        } catch (PDOException $e) {
            if ($newFile) $this->deletePhoto($newFile);
            throw new RuntimeException('Enregistrement impossible. La colonne « photo » existe-t-elle ? Exécutez database/add_photo.sql.');
        }
        if ($photoChanged) $this->deletePhoto($oldPhoto);
        return ['photoChanged' => $photoChanged, 'photo' => $photo];
    }

    /** Vérifie l'image, la recadre en carré 256 px (si GD est disponible) et renvoie le nom du fichier créé. */
    private function storePhoto(array $f, int $id): string
    {
        $err = $f['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Image trop lourde (2 Mo maximum).');
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))   throw new RuntimeException('Échec du téléversement, réessayez.');
        if ($f['size'] > self::MAX_BYTES)                                   throw new RuntimeException('Image trop lourde (2 Mo maximum).');

        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $info  = @getimagesize($f['tmp_name']);
        if (!$info || !isset($types[$info[2]]))   throw new RuntimeException('Format non pris en charge (JPG, PNG ou WebP).');
        if ($info[0] * $info[1] > 25000000)       throw new RuntimeException('Image trop grande (25 mégapixels maximum).');

        $dir = dirname(__DIR__) . '/uploads/avatars';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Dossier uploads/avatars introuvable.');
        $base = 'u' . $id . '_' . bin2hex(random_bytes(6));   // le nom ne vient jamais de l'utilisateur

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
            if ($src) {
                $w = imagesx($src); $h = imagesy($src); $s = min($w, $h);
                $dst = imagecreatetruecolor(256, 256);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, intdiv($w - $s, 2), intdiv($h - $s, 2), 256, 256, $s, $s);
                $ok = imagejpeg($dst, "$dir/$base.jpg", 85);
                imagedestroy($src); imagedestroy($dst);
                if ($ok) return "$base.jpg";
            }
        }
        $name = $base . '.' . $types[$info[2]];
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Impossible d’enregistrer l’image.');
        return $name;
    }

    private function deletePhoto(?string $file): void
    {
        if ($file && preg_match('/^u\d+_[a-f0-9]{12}\.(jpg|png|webp)$/', $file)) {
            @unlink(dirname(__DIR__) . '/uploads/avatars/' . $file);
        }
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page « account » (vue : app/Views/pages/account.php) */
    public function index(): void {
        $me = requireAuth();
        $csrf = csrfToken();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // POST → Redirect → GET
            if (!csrfValid()) {
                flash('err', 'Session expirée, veuillez réessayer.');
            } else {
                try {
                    $r = (new AccountController())->saveProfile((int) $me['id'], trim((string) ($_POST['name'] ?? '')), trim((string) ($_POST['phone'] ?? '')), $_FILES['photo'] ?? null, !empty($_POST['remove_photo']));
                    $_SESSION['user']['name'] = trim((string) $_POST['name']);
                    if ($r['photoChanged']) $_SESSION['user']['photo'] = $r['photo'];
                    flash('ok', 'Modifications enregistrées.');
                } catch (RuntimeException $e) {
                    flash('err', $e->getMessage());
                }
            }
            redirect('account');
        }

        $flash = takeFlash();
        try { $u = (new UserController())->getUserById((int) $me['id']); } catch (PDOException $e) { $u = null; }
        $u ??= $me + ['phone' => null];
        $title = 'Mon compte | AQUINTIQ'; $currentPage = 'account';
        $this->render('account', get_defined_vars(), null, 'front');
    }

    /** Action « account-password » : changer son mot de passe (ancien mot de passe obligatoire, POST + jeton CSRF), puis retour sur « account ». */
    public function password(): void {
        $me = requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) {
                flash('err', 'Session expirée, veuillez réessayer.');
            } else {
                try {
                    $users = new UserController();
                    $u = $users->getUserById((int) $me['id']);
                    $current = (string) ($_POST['current'] ?? ''); $new = (string) ($_POST['password'] ?? '');
                    if (!$u || !password_verify($current, $u['password_hash']))      flash('err', 'Mot de passe actuel incorrect.');
                    elseif ($msg = PasswordResetController::passwordError($new, (string) ($_POST['confirm'] ?? ''))) flash('err', $msg);
                    elseif ($new === $current)                                        flash('err', 'Le nouveau mot de passe doit être différent de l’ancien.');
                    else {
                        $users->updatePassword((int) $me['id'], $new);
                        session_regenerate_id(true);
                        flash('ok', 'Mot de passe modifié.');
                    }
                } catch (PDOException $e) {
                    flash('err', 'Modification impossible (base de données).');
                }
            }
        }
        redirect('account');
    }
}
