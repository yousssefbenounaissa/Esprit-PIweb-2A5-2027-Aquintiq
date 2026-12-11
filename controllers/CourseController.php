<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/FormationController.php';

/** Accès à la table `course` (cours = leçons d'une formation), à `course_link` (ressources) et règles métier : vidéo importée, liens, progression des inscrits. */
class CourseController extends Controller {

    public function addCourse(Course $c): int {
        $sql = "INSERT INTO `course` (`formation_id`, `title`, `description`, `article`, `video_url`, `duration_h`, `sort_order`) VALUES (:formation_id, :title, :description, :article, :video_url, :duration_h, :sort_order)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($c));
        return (int) $db->lastInsertId();
    }

    public function updateCourse(Course $c, int $id): void {
        $sql = "UPDATE `course` SET `formation_id` = :formation_id, `title` = :title, `description` = :description, `article` = :article, `video_url` = :video_url, `duration_h` = :duration_h, `sort_order` = :sort_order WHERE id = :id";
        $query = config::getConnexion()->prepare($sql);
        $query->execute($this->params($c) + ['id' => $id]);
    }

    public function getCourseById(int $id): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `course` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function params(Course $c): array {
        return ['formation_id' => $c->getFormationId(), 'title' => $c->getTitle(), 'description' => $c->getDescription(), 'article' => $c->getArticle(),
                'video_url' => $c->getVideoUrl(), 'duration_h' => $c->getDurationH(), 'sort_order' => $c->getSortOrder()];
    }

    /** Tous les cours avec le titre de leur formation (Back Office). */
    public function getAllCourses(): array {
        return config::getConnexion()->query("SELECT c.*, f.title AS formation_title FROM `course` c JOIN `formation` f ON f.id = c.formation_id ORDER BY f.title, c.sort_order, c.id")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Cours regroupés par formation, dans l'ordre. */
    public function getCoursesByFormationIds(array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
        if (!$ids) return [];
        $query = config::getConnexion()->prepare("SELECT c.* FROM `course` c WHERE c.formation_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY c.formation_id, c.sort_order, c.id");
        $query->execute($ids);
        $out = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $out[(int) $row['formation_id']][] = $row;
        return $out;
    }

    // ---------- Ressources (liens) ----------
    public function getLinks(array $courseIds): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $courseIds), fn($i) => $i > 0)));
        if (!$ids) return [];
        $query = config::getConnexion()->prepare("SELECT course_id, url FROM `course_link` WHERE course_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY id");
        $query->execute($ids);
        $out = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $out[(int) $row['course_id']][] = $row['url'];
        return $out;
    }

    public function replaceLinks(int $courseId, array $urls): void {
        $db = config::getConnexion();
        $db->prepare("DELETE FROM `course_link` WHERE course_id = ?")->execute([$courseId]);
        $ins = $db->prepare("INSERT INTO `course_link` (`course_id`, `url`) VALUES (?, ?)");
        foreach ($urls as $url) $ins->execute([$courseId, $url]);
    }

    public function titleExists(int $formationId, string $title, int $exceptId = 0): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `course` WHERE formation_id = ? AND LOWER(title) = LOWER(?) AND id <> ?");
        $query->execute([$formationId, $title, $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    // ---------- Règles métier ----------
    /** Saisie du formulaire : $current = cours existant (pour garder sa vidéo si rien n'est saisi). */
    public function cleanInput(array $post, ?array $current = null, bool $hasUpload = false): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        $video = $g('video_url');
        if (!$hasUpload && $video === '' && $current) $video = (string) ($current['video_url'] ?? '');
        return ['formation_id' => $g('formation_id'), 'title' => $g('title'), 'description' => $g('description'), 'article' => $g('article'),
                'video_url' => $video, 'duration_h' => $g('duration_h'), 'sort_order' => $g('sort_order') !== '' ? $g('sort_order') : '1', 'links' => $g('links')];
    }

    /** Lignes de liens : sans doublons ni lignes vides. */
    public function parseLinks(string $raw): array {
        $lines = preg_split('/\R/u', $raw) ?: [];
        return array_values(array_unique(array_filter(array_map('trim', $lines), fn($l) => $l !== '')));
    }

    /** Validation PHP (identique au JavaScript). $uploadError : message de validateVideoUpload() ou null. */
    public function validate(array $d, int $id = 0, ?string $uploadError = null, bool $hasUpload = false): array {
        $e = [];
        $len = mb_strlen($d['title']);
        if ($len < 3 || $len > 120) $e['title'] = 'Titre : 3 à 120 caractères.';
        if (mb_strlen($d['description']) > 4000) $e['description'] = 'Description : 4000 caractères maximum.';
        if (mb_strlen($d['article']) > 12000) $e['article'] = 'Article : 12000 caractères maximum.';
        if ($hasUpload) { if ($uploadError !== null) $e['video_file'] = $uploadError; }
        elseif (mb_strlen($d['video_url']) > 500) $e['video_url'] = 'URL vidéo : 500 caractères maximum.';
        elseif ($d['video_url'] !== '' && Course::videoSource($d['video_url']) === null) $e['video_url'] = 'Utilisez une URL YouTube valide ou une URL de vidéo MP4/WebM.';
        $links = $this->parseLinks($d['links']);
        if (count($links) > 10) $e['links'] = '10 liens maximum.';
        foreach ($links as $l) { if (mb_strlen($l) > 2048 || !Course::validWebUrl($l)) { $e['links'] = 'Chaque ligne doit contenir une URL HTTP ou HTTPS valide de 2048 caractères maximum.'; break; } }
        if (FormationController::intIn($d['duration_h'], 1, 200) === null) $e['duration_h'] = 'Durée : un entier entre 1 et 200 heures.';
        if (FormationController::intIn($d['sort_order'], 1, 999) === null) $e['sort_order'] = 'Ordre : un entier entre 1 et 999.';
        if (!ctype_digit($d['formation_id']) || !(new FormationController())->getFormationById((int) $d['formation_id'])) $e['formation_id'] = 'Choisissez une formation existante.';
        elseif ($len >= 3 && $this->titleExists((int) $d['formation_id'], $d['title'], $id)) $e['title'] = 'Cette formation a déjà un cours avec ce titre.';
        return $e;
    }

    public function makeCourse(array $d): Course {
        return new Course((int) $d['formation_id'], $d['title'], $d['description'] !== '' ? $d['description'] : null, $d['article'] !== '' ? $d['article'] : null,
                          $d['video_url'] !== '' ? $d['video_url'] : null, (int) $d['duration_h'], (int) $d['sort_order']);
    }

    // ---------- Vidéo importée ----------
    /** Valide une vidéo importée sans faire confiance au nom ni au type fournis par le navigateur. Renvoie un message d'erreur ou null. */
    public function validateVideoUpload(array $f): ?string {
        $error = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) return 'La vidéo dépasse la limite d’import configurée par PHP.';
        if ($error !== UPLOAD_ERR_OK) return 'Échec de l’import de la vidéo. Réessayez.';
        if ((int) ($f['size'] ?? 0) < 1 || (int) $f['size'] > 100 * 1024 * 1024) return 'La vidéo doit peser moins de 100 Mo.';
        $tmp = (string) ($f['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) return 'Fichier importé invalide.';
        if (!class_exists('finfo')) return 'La détection du format vidéo est indisponible sur ce serveur.';
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        return in_array($mime, ['video/mp4', 'video/webm'], true) ? null : 'Format non pris en charge. Choisissez une vidéo MP4 ou WebM.';
    }

    /** Stocke la vidéo (nom aléatoire) dans uploads/training et renvoie son chemin relatif, ou null si l'enregistrement échoue. */
    public function storeVideo(array $f): ?string {
        $tmp = (string) ($f['tmp_name'] ?? '');
        $ext = match ((new finfo(FILEINFO_MIME_TYPE))->file($tmp)) { 'video/mp4' => 'mp4', 'video/webm' => 'webm', default => null };
        if ($ext === null) return null;
        $dir = dirname(__DIR__) . '/uploads/training';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) return null;
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        return move_uploaded_file($tmp, "$dir/$name") ? 'uploads/training/' . $name : null;
    }

    /** Supprime uniquement les vidéos gérées par ce module, jamais une URL externe. */
    public function deleteVideo(?string $url): void {
        if ($url && preg_match('~^uploads/training/[a-f0-9]{32}\.(?:mp4|webm)$~i', $url)) { $p = dirname(__DIR__) . '/' . $url; if (is_file($p)) @unlink($p); }
    }

    // ---------- Progression des inscrits ----------
    /** Recalcule la progression des inscrits actifs quand le nombre de cours d'une formation change. */
    public function recalculateProgress(int $formationId): void {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT id FROM `course` WHERE formation_id = ?"); $q->execute([$formationId]);
        $valid = array_fill_keys(array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN)), true);
        $total = count($valid);
        $q = $db->prepare("SELECT id, completed_courses FROM `enrollment` WHERE course_id = ? AND status <> 'Annulé'"); $q->execute([$formationId]);
        $upd = $db->prepare("UPDATE `enrollment` SET progress = ?, status = ?, completed_courses = ? WHERE id = ?");
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $en) {
            $ids = json_decode((string) ($en['completed_courses'] ?? ''), true);
            $ids = array_values(array_unique(array_filter(array_map('intval', is_array($ids) ? $ids : []), fn($i) => isset($valid[$i]))));
            $progress = $total > 0 ? min(100, (int) round(100 * count($ids) / $total)) : 0;
            $upd->execute([$progress, $progress >= 100 ? 'Terminé' : ($progress > 0 ? 'En cours' : 'Inscrit'), json_encode($ids), $en['id']]);
        }
    }

    /** Retire un cours de la liste « terminés » des inscrits de sa formation (quand il change de formation). */
    public function removeCompleted(int $formationId, int $courseId): void {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT id, completed_courses FROM `enrollment` WHERE course_id = ?"); $q->execute([$formationId]);
        $upd = $db->prepare("UPDATE `enrollment` SET completed_courses = ? WHERE id = ?");
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $en) {
            $ids = json_decode((string) ($en['completed_courses'] ?? ''), true);
            $ids = array_values(array_filter(array_map('intval', is_array($ids) ? $ids : []), fn($i) => $i !== $courseId));
            $upd->execute([json_encode($ids), $en['id']]);
        }
    }

    /** Enregistre (création ou modification) un cours, ses liens et la progression, dans une transaction. $id = 0 : création. Renvoie l'identifiant. */
    public function saveWithLinks(Course $course, array $links, int $id = 0, int $oldFormationId = 0): int {
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            if ($id > 0 && $oldFormationId !== $course->getFormationId()) $this->removeCompleted($oldFormationId, $id);
            if ($id === 0) $id = $this->addCourse($course); else $this->updateCourse($course, $id);
            $this->replaceLinks($id, $links);
            if ($oldFormationId > 0 && $oldFormationId !== $course->getFormationId()) $this->recalculateProgress($oldFormationId);
            $this->recalculateProgress($course->getFormationId());
            $db->commit();
            return $id;
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }

    /** Supprime un cours et recalcule la progression de sa formation (transaction). */
    public function deleteCourseAndRecalc(int $id, int $formationId): void {
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $db->prepare("DELETE FROM `course_link` WHERE course_id = ?")->execute([$id]);
            $db->prepare("DELETE FROM `course` WHERE id = ?")->execute([$id]);
            $this->recalculateProgress($formationId);
            $db->commit();
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }
}
