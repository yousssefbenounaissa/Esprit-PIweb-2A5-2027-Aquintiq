<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/PasswordResetController.php';

/** Paramètres du compte connecté : nom, téléphone, photo de profil. Utilisé par views/FrontOffice/account.php. */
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

    /** Changer son mot de passe : ancien mot de passe obligatoire. Renvoie un message d'erreur, ou null si le mot de passe a été changé. */
    public function changePassword(int $id, string $current, string $new, string $confirm): ?string {
        $users = new UserController();
        $u = $users->getUserById($id);
        if (!$u || !password_verify($current, $u['password_hash'])) return 'Mot de passe actuel incorrect.';
        if ($msg = PasswordResetController::passwordError($new, $confirm)) return $msg;
        if ($new === $current) return 'Le nouveau mot de passe doit être différent de l’ancien.';
        $users->updatePassword($id, $new);
        return null;
    }
}
