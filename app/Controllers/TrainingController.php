<?php
namespace App\Controllers;

use App\Models\Course;
use App\Models\CourseChatMessage;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\TrainingSearch;
use App\Models\User;
use PDOException;

/**
 * Module Formations (Cours + Inscription).
 *  - Front Office  index.php?page=training        : catalogue, inscription / annulation (utilisateur connecté)
 *  - Back Office   index.php?page=admin-training  : CRUD complet des cours et des inscriptions (Administrateur)
 *
 * Règles métier (toutes vérifiées côté serveur ; le JavaScript n'est qu'un confort) :
 *  COURS
 *   C1  titre 3-120 caractères, unique (sans tenir compte de la casse)
 *   C2  durée 1-200 h, places 1-500, niveau et statut dans la liste autorisée
 *   C3  le formateur doit être Technicien ou Administrateur
 *   C4  on ne peut pas réduire les places en dessous du nombre d'inscrits actifs
 *   C5  on ne supprime pas un cours qui a des inscriptions en cours (Inscrit / En cours) : le passer en Brouillon
 *   C6  un cours « Brouillon » est invisible côté Front et n'accepte aucune nouvelle inscription
 *  INSCRIPTION
 *   I1  une seule inscription par (cours, utilisateur)
 *   I2  le formateur ne peut pas s'inscrire à son propre cours
 *   I3  inscription refusée si le cours est complet (inscriptions non annulées >= places)
 *   I4  progression 0-100 ; 100 % => « Terminé » ; « Terminé » exige 100 % ; « Inscrit » avec progression > 0 => « En cours »
 *   I5  l'apprenant peut annuler sa propre inscription, sauf si elle est « Terminé » ; il peut se réinscrire ensuite
 *  RECHERCHE ACTIVE (métier avancé)
 *   R1  SELECT préparé : mot-clé (titre + description), niveau, durée max, places restantes
 *   R2  le Front ne cherche que parmi les cours « Publié » ; un brouillon n'apparaît jamais
 *   R3  « places disponibles » = inscriptions non annulées < capacité
 *   R4  une recherche enregistrée appartient à l'utilisateur connecté (INSERT / UPDATE / DELETE)
 *   R5  le nom d'une recherche est unique pour cet utilisateur ; 12 recherches maximum
 */
class TrainingController extends Controller
{
    // =====================================================================================
    //  FRONT OFFICE
    // =====================================================================================
    public function front(): void
    {
        $this->area = 'front'; $this->page = 'training'; $this->title = 'Formations | AQUINTIQ';
        $me = $_SESSION['user'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') $this->frontPost($me);   // se termine par une redirection

        $search = new TrainingSearch();
        if ($me) $search->setUserId((int) $me['id']);
        $explicit = isset($_GET['q']) || isset($_GET['level']) || isset($_GET['max_h']) || isset($_GET['open']);
        $editSearch = null;
        $courses = $mine = $saved = $detailCourses = $courseLinks = $myReviews = $courseReviews = $questionThreads = $trainerThreads = [];
        $form = $_SESSION['tr_search'] ?? null;
        unset($_SESSION['tr_search']);
        try {
            if ($me && isset($_GET['edit_search'])) {
                $editSearch = TrainingSearch::findOwned((int) $_GET['edit_search'], (int) $me['id']);
            }
            if ($editSearch && !$explicit) {
                $search = $editSearch;
            } else {
                $search->applyQuery($_GET);
            }
            $courses = Course::search($search, true);   // R1 + R2
            if ($me) {
                $mine  = Enrollment::forUser((int) $me['id']);
                $saved = TrainingSearch::forUser((int) $me['id']);
            }
            // Video, article, and course reviews are sent only to users with an active enrollment.
            $accessibleEnrollments = array_filter($mine, fn($enrollment) => $enrollment['status'] !== 'Annulé');
            $trainerCourseIds = $me ? Course::idsForTrainer((int) $me['id']) : [];
            $detailIds = array_values(array_unique(array_merge(
                array_map('intval', array_column($accessibleEnrollments, 'course_id')),
                $trainerCourseIds
            )));
            $detailCourses = Course::detailsFor($detailIds);
            $courseLinks = Course::linksForCourses(array_keys($detailCourses));
            $courseReviews = CourseReview::forCourses(array_keys($detailCourses));
            if ($me) foreach ($detailCourses as $courseId => $course) {
                $review = CourseReview::forUserCourse((int) $me['id'], (int) $courseId);
                if ($review) $myReviews[(int) $courseId] = $review;
                $enrollment = $mine[(int) $courseId] ?? null;
                if ($enrollment && $enrollment['status'] !== 'Annulé') {
                    $questionThreads[(int) $courseId] = CourseChatMessage::messages((int) $courseId, (int) $me['id']);
                    CourseChatMessage::markReadByFarmer((int) $courseId, (int) $me['id']);
                }
            }
            if ($me) foreach (CourseChatMessage::inbox((int) $me['id']) as $thread) {
                $courseId = (int) $thread['course_id'];
                if (!isset($detailCourses[$courseId])) continue;
                $thread['messages'] = CourseChatMessage::messages($courseId, (int) $thread['farmer_id']);
                CourseChatMessage::markReadByInstructor($courseId, (int) $thread['farmer_id']);
                $thread['unread_count'] = 0;
                $trainerThreads[$courseId][] = $thread;
            }
        } catch (PDOException) {
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql (ou add_training.sql).');
        }
        if (($_GET['ajax'] ?? '') === 'catalogue') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['html' => $this->catalogueMarkup($courses, $detailCourses, $mine, $me, $search, $courseLinks, $courseReviews, $myReviews, $questionThreads, $trainerThreads)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            return;
        }
        $saveForm = $form['data'] ?? ($editSearch ? $editSearch->toForm() : array_merge($search->toForm(), ['id' => null, 'label' => '']));
        $this->render('training', [
            'courses' => $courses, 'detailCourses' => $detailCourses, 'mine' => $mine, 'me' => $me, 'flash' => takeFlash(),
            'search' => $search, 'saved' => $saved, 'editSearch' => $editSearch,
            'courseLinks' => $courseLinks, 'courseReviews' => $courseReviews, 'myReviews' => $myReviews,
            'questionThreads' => $questionThreads, 'trainerThreads' => $trainerThreads,
            'saveForm' => $saveForm, 'errS' => $form['errors'] ?? [],
        ]);
    }

    /** Render only the result grid and detail dialogs for a no-reload search request. */
    private function catalogueMarkup(array $courses, array $detailCourses, array $mine, ?array $me, TrainingSearch $search, array $courseLinks, array $courseReviews, array $myReviews, array $questionThreads, array $trainerThreads): string
    {
        $page = url('training');
        $enrChip = fn(string $s) => '<span class="tr-chip ' . ['Terminé' => 'ok', 'En cours' => 'info', 'Inscrit' => 'info', 'Annulé' => 'off'][$s] . '">' . e($s) . '</span>';
        ob_start();
        require dirname(__DIR__, 2) . '/FrontOffice/pages/training-catalogue.php';
        return (string) ob_get_clean();
    }

    private function frontPost(?array $me): void
    {
        if (!$me)          { flash('err', 'Connectez-vous pour gérer vos inscriptions.'); $this->redirect('login'); }
        if (!csrfValid())  { flash('err', 'Session expirée, veuillez réessayer.'); $this->redirect('training'); }
        try {
            match ((string) ($_POST['action'] ?? '')) {
                'enroll'        => $this->enroll($me),
                'cancel'        => $this->cancel($me),
                'review_save'   => $this->saveReview($me),
                'question_send' => $this->sendCourseQuestion($me),
                'question_reply'=> $this->replyToCourseQuestion($me),
                'search_create' => $this->saveSearch($me, null),
                'search_update' => $this->saveSearch($me, (int) ($_POST['id'] ?? 0)),
                'search_delete' => $this->deleteSearch($me, (int) ($_POST['id'] ?? 0)),
                default         => flash('err', 'Action inconnue.'),
            };
        } catch (PDOException $e) {
            $dup = ($e->errorInfo[1] ?? 0) === 1062;
            $action = (string) ($_POST['action'] ?? '');
            if (str_starts_with($action, 'search_')) {
                flash('err', $dup ? 'Vous avez déjà une recherche avec ce nom.' : 'Erreur base de données.');
                $this->redirectSearch();
            }
            flash('err', $dup ? 'Vous êtes déjà inscrit à ce cours.' : 'Erreur base de données.');
        }
        if (in_array((string) ($_POST['action'] ?? ''), ['question_send', 'question_reply'], true)) {
            $this->redirect('training&chat_course=' . (int) ($_POST['course_id'] ?? 0));
        }
        $this->redirect('training');
    }

    private function sendCourseQuestion(array $me): void
    {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $course = Course::find($courseId);
        $enrollment = Enrollment::findFor($courseId, (int) $me['id']);
        $body = trim((string) ($_POST['body'] ?? ''));
        if (($me['role'] ?? '') !== 'Agriculteur' || !$course || !$enrollment || $enrollment['status'] === 'Annulé') {
            flash('err', 'Vous devez être inscrit à cette formation pour poser une question.');
            return;
        }
        if ($body === '' || mb_strlen($body) > 2000) {
            flash('err', 'Votre question doit contenir entre 1 et 2000 caractères.');
            return;
        }
        $message = new CourseChatMessage();
        $message->setCourseId($courseId);
        $message->setFarmerId((int) $me['id']);
        $message->setSenderId((int) $me['id']);
        $message->setBody($body);
        CourseChatMessage::create($message->toRow());
        flash('ok', 'Votre question a été envoyée au formateur.');
    }

    private function replyToCourseQuestion(array $me): void
    {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $farmerId = (int) ($_POST['farmer_id'] ?? 0);
        $course = Course::find($courseId);
        $body = trim((string) ($_POST['body'] ?? ''));
        $canReply = $course && ((int) $course['trainer_id'] === (int) $me['id'] || ($me['role'] ?? '') === 'Administrateur');
        if (!$canReply || !CourseChatMessage::hasThread($courseId, $farmerId)) {
            flash('err', 'Cette conversation est introuvable ou vous ne pouvez pas y répondre.');
            return;
        }
        if ($body === '' || mb_strlen($body) > 2000) {
            flash('err', 'Votre réponse doit contenir entre 1 et 2000 caractères.');
            return;
        }
        $message = new CourseChatMessage();
        $message->setCourseId($courseId);
        $message->setFarmerId($farmerId);
        $message->setSenderId((int) $me['id']);
        $message->setBody($body);
        CourseChatMessage::create($message->toRow());
        flash('ok', 'Votre réponse a été envoyée.');
    }

    private function enroll(array $me): void
    {
        $course = Course::find((int) ($_POST['course_id'] ?? 0));
        if (!$course)                              { flash('err', 'Cours introuvable.'); return; }
        $uid = (int) $me['id'];
        $old = Enrollment::findFor((int) $course['id'], $uid);

        if ($course['status'] !== 'Publié')        { flash('err', 'Ce cours n’est pas ouvert aux inscriptions.'); return; }        // C6
        if ((int) $course['trainer_id'] === $uid)  { flash('err', 'Le formateur ne peut pas s’inscrire à son propre cours.'); return; } // I2
        if ($old && $old['status'] !== 'Annulé')   { flash('err', 'Vous êtes déjà inscrit à ce cours.'); return; }                   // I1
        if ($msg = $this->seatError($course, $old ? (int) $old['id'] : null)) { flash('err', $msg); return; }                        // I3

        $enrollment = new Enrollment();
        $enrollment->setCourseId((int) $course['id']);
        $enrollment->setUserId($uid);
        $enrollment->setProgress($old ? (int) $old['progress'] : 0);
        $enrollment->setStatus($enrollment->getProgress() > 0 ? 'En cours' : 'Inscrit');
        if ($old) {   // réinscription après annulation : on réactive la même ligne (contrainte UNIQUE)
            $enrollment->setId((int) $old['id']);
            $enrollment->setEnrolledAt(date('Y-m-d H:i:s'));
            Enrollment::update((int) $enrollment->getId(), $enrollment->toRow());
        } else {
            Enrollment::create($enrollment->toRow());
        }
        flash('ok', 'Inscription confirmée : ' . $course['title'] . '.');
    }

    private function cancel(array $me): void
    {
        $en = Enrollment::find((int) ($_POST['enrollment_id'] ?? 0));
        if (!$en || (int) $en['user_id'] !== (int) $me['id'])  { flash('err', 'Inscription introuvable.'); return; }
        if ($en['status'] === 'Terminé')                       { flash('err', 'Une formation terminée ne peut pas être annulée.'); return; }   // I5
        if ($en['status'] === 'Annulé')                        { flash('err', 'Cette inscription est déjà annulée.'); return; }
        $enrollment = new Enrollment();
        $enrollment->setId((int) $en['id']);
        $enrollment->setCourseId((int) $en['course_id']);
        $enrollment->setUserId((int) $en['user_id']);
        $enrollment->setProgress((int) $en['progress']);
        $enrollment->setStatus('Annulé');
        Enrollment::update((int) $enrollment->getId(), $enrollment->toRow());
        flash('ok', 'Inscription annulée.');
    }

    /** Only a learner with an active enrollment can rate a course. */
    private function saveReview(array $me): void
    {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $course = Course::find($courseId);
        $enrollment = Enrollment::findFor($courseId, (int) $me['id']);
        $ratingRaw = (string) ($_POST['rating'] ?? '');
        $rating = $this->intIn($ratingRaw, 1, 5);
        $comment = trim((string) ($_POST['comment'] ?? ''));
        if (!$course || !$enrollment || $enrollment['status'] === 'Annulé') {
            flash('err', 'Inscrivez-vous à cette formation pour pouvoir la noter.');
            return;
        }
        if ($rating === null || mb_strlen($comment) > 1000) {
            flash('err', 'Choisissez une note entre 1 et 5 étoiles et limitez le commentaire à 1000 caractères.');
            return;
        }
        $review = new CourseReview();
        $review->setCourseId($courseId);
        $review->setUserId((int) $me['id']);
        $review->setRating($rating);
        $review->setComment($comment);
        $existing = CourseReview::forUserCourse((int) $me['id'], $courseId);
        if ($existing) {
            $review->setId((int) $existing['id']);
            CourseReview::update((int) $review->getId(), $review->toRow());
        } else {
            CourseReview::create($review->toRow());
        }
        flash('ok', 'Votre avis a été enregistré. Merci !');
    }

    // ---------- Recherche active : enregistrer / modifier (INSERT, UPDATE) ----------
    private function saveSearch(array $me, ?int $id): void
    {
        [$search, $errors, $rawMax] = $this->searchFromPost((int) $me['id']);
        $current = null;
        if ($id !== null) {
            $current = TrainingSearch::findOwned($id, (int) $me['id']);
            if (!$current) {
                $errors['label'] = 'Recherche introuvable.';
            } else {
                $search->setId((int) $current->getId());
            }
        } elseif (TrainingSearch::countForUser((int) $me['id']) >= TrainingSearch::MAX_PER_USER) {
            $errors['label'] = 'Limite atteinte : ' . TrainingSearch::MAX_PER_USER . ' recherches enregistrées.';
        }
        if ($errors) {
            $_SESSION['tr_search'] = ['data' => array_merge($search->toForm(), ['max_h' => $rawMax]), 'errors' => $errors];
            flash('err', 'Recherche invalide : corrigez les champs en rouge.');
            $this->redirectSearch($id);
        }
        if ($id === null) {
            $search->insert();
            flash('ok', 'Recherche enregistrée : ' . $search->getLabel() . '.');
        } else {
            $search->save();
            flash('ok', 'Recherche modifiée.');
        }
        $this->redirectSearch();
    }

    private function deleteSearch(array $me, int $id): void
    {
        $search = TrainingSearch::findOwned($id, (int) $me['id']);
        if (!$search) { flash('err', 'Recherche introuvable.'); return; }
        $search->remove();
        flash('ok', 'Recherche supprimée.');
    }

    /**
     * Construit une TrainingSearch depuis le POST via les setters.
     * @return array{0: TrainingSearch, 1: array<string, string>, 2: string}
     */
    private function searchFromPost(int $userId): array
    {
        $rawMax = trim((string) ($_POST['max_h'] ?? ''));
        $level  = (string) ($_POST['level'] ?? '');
        $errors = [];
        $max = null;
        if ($rawMax !== '') {
            $max = $this->intIn($rawMax, 1, 200);
            if ($max === null) $errors['max_h'] = 'Durée max : un entier entre 1 et 200, ou vide.';
        }
        if (!in_array($level, ['', ...Course::LEVELS], true)) {
            $errors['level'] = 'Niveau invalide.';
            $level = '';
        }

        $search = new TrainingSearch();
        $search->setUserId($userId);
        $search->setLabel((string) ($_POST['label'] ?? ''));
        $search->setKeyword((string) ($_POST['keyword'] ?? ''));
        $search->setLevel($level);
        $search->setMaxDuration($max);
        $search->setOnlyOpen(($_POST['only_open'] ?? '') === '1');

        if (mb_strlen($search->getLabel()) < 3 || mb_strlen($search->getLabel()) > 80) {
            $errors['label'] = 'Nom : 3 à 80 caractères.';
        }
        if (mb_strlen($search->getKeyword()) > 80) {
            $errors['keyword'] = 'Mot-clé : 80 caractères maximum.';
        }
        if (!$search->hasCriteria() && !isset($errors['max_h'])) {
            $errors['keyword'] = 'Indiquez au moins un critère (mot-clé, niveau, durée ou places disponibles).';
        }
        return [$search, $errors, $rawMax];
    }

    /** Redirige vers le catalogue avec les critères courants (ou la fiche en cours d'édition). */
    private function redirectSearch(?int $editId = null): never
    {
        $search = new TrainingSearch();
        $search->setKeyword((string) ($_POST['keyword'] ?? ''));
        $level = (string) ($_POST['level'] ?? '');
        $search->setLevel(in_array($level, Course::LEVELS, true) ? $level : '');
        $raw = trim((string) ($_POST['max_h'] ?? ''));
        $parsed = $this->intIn($raw, 1, 200);
        $search->setMaxDuration($parsed);
        $search->setOnlyOpen(($_POST['only_open'] ?? '') === '1');
        $qs = $search->queryString();
        $page = 'training' . ($qs !== '' ? '&' . $qs : '');
        if ($editId) $page .= '&edit_search=' . $editId;
        $this->redirect($page);
    }

    // =====================================================================================
    //  BACK OFFICE (Administrateur)
    // =====================================================================================
    public function back(): void
    {
        $this->area = 'back'; $this->page = 'admin-training'; $this->title = 'Admin – Formations | AQUINTIQ';
        $me = $this->requireRole('Administrateur');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); $this->redirect('admin-training'); }
            $this->backPost();   // redirige toujours (POST → Redirect → GET)
        }

        $courses = $enrollments = $users = $trainers = $listedCourses = $reviews = $chatThreads = $chatMessages = []; $editCourse = $editEnr = null; $editLinks = []; $chatCourse = $chatFarmer = null; $roleName = [];
        $courseFilter = new TrainingSearch();
        $courseFilter->applyQuery($_GET);
        try {
            $courses     = Course::listWithTrainer();
            $listedCourses = ($courseFilter->hasCriteria() || $courseFilter->getStatusFilter() !== '')
                ? Course::search($courseFilter, false)
                : $courses;
            $enrollments = Enrollment::listDetailed();
            $reviews = CourseReview::forAdmin();
            $users       = User::all('name');
            $roleName    = array_column(Role::all('id'), 'name', 'id');
            $trainers    = array_values(array_filter($users, fn($u) => in_array($roleName[$u['role_id']] ?? '', Course::TRAINER_ROLES, true)));
            $editCourse  = isset($_GET['edit_course']) ? Course::find((int) $_GET['edit_course']) : null;
            if ($editCourse) $editLinks = Course::linksForCourses([(int) $editCourse['id']])[(int) $editCourse['id']] ?? [];
            $editEnr     = isset($_GET['edit_enr'])    ? Enrollment::find((int) $_GET['edit_enr']) : null;
            $chatThreads = CourseChatMessage::inbox();
            $requestedCourse = (int) ($_GET['chat_course'] ?? 0);
            $requestedFarmer = (int) ($_GET['chat_farmer'] ?? 0);
            if ($requestedCourse > 0 && $requestedFarmer > 0 && CourseChatMessage::hasThread($requestedCourse, $requestedFarmer)) {
                $chatCourse = Course::find($requestedCourse);
                $chatFarmer = User::find($requestedFarmer);
                if ($chatCourse && $chatFarmer) {
                    $chatMessages = CourseChatMessage::messages($requestedCourse, $requestedFarmer);
                    CourseChatMessage::markReadByInstructor($requestedCourse, $requestedFarmer);
                    foreach ($chatThreads as &$thread) {
                        if ((int) $thread['course_id'] === $requestedCourse && (int) $thread['farmer_id'] === $requestedFarmer) $thread['unread_count'] = 0;
                    }
                    unset($thread);
                } else {
                    $chatCourse = $chatFarmer = null;
                }
            }
        } catch (PDOException) {
            flash('err', 'Base de données indisponible ou module non migré : importez database/schema.sql (ou add_training.sql).');
        }

        $form = $_SESSION['tr_form'] ?? null; unset($_SESSION['tr_form']);
        $this->render('training', [
            'courses' => $courses, 'listedCourses' => $listedCourses, 'courseFilter' => $courseFilter, 'enrollments' => $enrollments, 'reviews' => $reviews, 'users' => $users, 'trainers' => $trainers, 'roleName' => $roleName,
            'editCourse' => $editCourse, 'editEnr' => $editEnr, 'editLinks' => $editLinks, 'me' => $me, 'flash' => takeFlash(),
            'chatThreads' => $chatThreads, 'chatCourse' => $chatCourse, 'chatFarmer' => $chatFarmer, 'chatMessages' => $chatMessages,
            'oldC' => ($form['kind'] ?? '') === 'course' ? $form['data'] : [], 'errC' => ($form['kind'] ?? '') === 'course' ? $form['errors'] : [],
            'oldE' => ($form['kind'] ?? '') === 'enr'    ? $form['data'] : [], 'errE' => ($form['kind'] ?? '') === 'enr'    ? $form['errors'] : [],
        ]);
    }

    private function backPost(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        try {
            match ($action) {
                'course_create' => $this->saveCourse(null),
                'course_update' => $this->saveCourse($id),
                'course_delete' => $this->deleteCourse($id),
                'review_delete' => $this->deleteReview($id),
                'question_reply'=> $this->replyToCourseQuestion($_SESSION['user']),
                'enr_create'    => $this->saveEnrollment(null),
                'enr_update'    => $this->saveEnrollment($id),
                'enr_delete'    => $this->deleteEnrollment($id),
                default         => flash('err', 'Action inconnue.'),
            };
        } catch (PDOException $e) {
            flash('err', ($e->errorInfo[1] ?? 0) === 1062 ? 'Cet utilisateur est déjà inscrit à ce cours.' : 'Erreur base de données.');
        }
        if ($action === 'question_reply') {
            $this->redirect('admin-training&chat_course=' . (int) ($_POST['course_id'] ?? 0) . '&chat_farmer=' . (int) ($_POST['farmer_id'] ?? 0) . '#course-questions');
        }
        $this->redirect('admin-training');
    }

    // ---------- Cours : validation PHP puis INSERT / UPDATE ----------
    private function saveCourse(?int $id): void
    {
        $videoUpload = $_FILES['video_file'] ?? null;
        $hasVideoUpload = is_array($videoUpload) && (int) ($videoUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $currentCourse = $id !== null ? Course::find($id) : null;
        $videoUrlInput = trim((string) ($_POST['video_url'] ?? ''));
        if (!$hasVideoUpload && $videoUrlInput === '' && $currentCourse) {
            $videoUrlInput = (string) ($currentCourse['video_url'] ?? '');
        }
        $d = [
            'title'       => trim((string) ($_POST['title'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'trainer_id'  => (string) (int) ($_POST['trainer_id'] ?? 0),
            'level'       => (string) ($_POST['level'] ?? ''),
            'duration_h'  => trim((string) ($_POST['duration_h'] ?? '')),
            'capacity'    => trim((string) ($_POST['capacity'] ?? '')),
            'status'      => (string) ($_POST['status'] ?? ''),
            'article'     => trim((string) ($_POST['article'] ?? '')),
            'video_url'   => $videoUrlInput,
            'links'       => trim((string) ($_POST['links'] ?? '')),
        ];
        $e = [];
        $duration = $this->intIn($d['duration_h'], 1, 200);
        $capacity = $this->intIn($d['capacity'], 1, 500);

        if (mb_strlen($d['title']) < 3 || mb_strlen($d['title']) > 120)  $e['title'] = 'Titre : 3 à 120 caractères.';                       // C1
        elseif (Course::titleExists($d['title'], $id))                    $e['title'] = 'Un cours porte déjà ce titre.';                      // C1
        if (mb_strlen($d['description']) > 1000)                          $e['description'] = 'Description : 1000 caractères maximum.';
        if (mb_strlen($d['article']) > 12000)                             $e['article'] = 'Article : 12000 caractères maximum.';
        if ($hasVideoUpload) {
            $uploadError = $this->validateTrainingVideoUpload($videoUpload);
            if ($uploadError !== null) $e['video_file'] = $uploadError;
        } elseif (mb_strlen($d['video_url']) > 500) {
            $e['video_url'] = 'URL vidéo : 500 caractères maximum.';
        } elseif ($d['video_url'] !== '' && Course::videoSource($d['video_url']) === null) {
            $e['video_url'] = 'Utilisez une URL YouTube valide ou une URL de vidéo MP4/WebM.';
        }
        $links = preg_split('/\R/u', $d['links']) ?: [];
        $links = array_values(array_unique(array_filter(array_map('trim', $links), fn($link) => $link !== '')));
        if (count($links) > 10) $e['links'] = '10 liens maximum.';
        foreach ($links as $link) {
            if (mb_strlen($link) > 2048 || !Course::validWebUrl($link)) {
                $e['links'] = 'Chaque ligne doit contenir une URL HTTP ou HTTPS valide de 2048 caractères maximum.';
                break;
            }
        }
        if ($duration === null)                                           $e['duration_h'] = 'Durée : un entier entre 1 et 200 heures.';      // C2
        if ($capacity === null)                                           $e['capacity'] = 'Places : un entier entre 1 et 500.';              // C2
        if (!in_array($d['level'], Course::LEVELS, true))                 $e['level'] = 'Niveau invalide.';                                   // C2
        if (!in_array($d['status'], Course::STATUSES, true))              $e['status'] = 'Statut invalide.';                                  // C2

        $trainer = User::find((int) $d['trainer_id']);
        if (!$trainer || !in_array(Role::find((int) $trainer['role_id'])['name'] ?? '', Course::TRAINER_ROLES, true)) {
            $e['trainer_id'] = 'Le formateur doit être un Technicien ou un Administrateur.';                                                  // C3
        }
        if ($id !== null) {
            if (!Course::find($id))                                       $e['title'] = 'Cours introuvable.';
            elseif ($capacity !== null && $capacity < Course::seatsTaken($id)) {
                $e['capacity'] = 'Impossible : ' . Course::seatsTaken($id) . ' personne(s) déjà inscrite(s).';                                // C4
            }
        }
        if ($e) $this->fail('course', $d, $e, $id ? 'admin-training&edit_course=' . $id : 'admin-training');

        $oldVideoUrl = (string) ($currentCourse['video_url'] ?? '');
        if ($hasVideoUpload) {
            $storedVideo = $this->storeTrainingVideo($videoUpload);
            if ($storedVideo === null) {
                $this->fail('course', $d, ['video_file' => 'Impossible d’enregistrer la vidéo. Vérifiez les droits du dossier uploads/training.'], $id ? 'admin-training&edit_course=' . $id : 'admin-training');
            }
            $d['video_url'] = $storedVideo;
        }

        $course = new Course();
        $course->setTrainerId((int) $d['trainer_id']);
        $course->setTitle($d['title']);
        $course->setDescription($d['description']);
        $course->setLevel($d['level']);
        $course->setDurationH($duration);
        $course->setCapacity($capacity);
        $course->setStatus($d['status']);
        $course->setArticle($d['article']);
        $course->setVideoUrl($d['video_url']);
        $coursePersisted = false;
        try {
            if ($id === null) { $id = Course::create($course->toRow()); flash('ok', 'Cours créé.'); }
            else              { $course->setId($id); Course::update((int) $course->getId(), $course->toRow()); flash('ok', 'Cours modifié.'); }
            $coursePersisted = true;
            Course::replaceLinks((int) $id, $links);
        } catch (\Throwable $exception) {
            if ($hasVideoUpload && !$coursePersisted) $this->deleteStoredTrainingVideo($d['video_url']);
            throw $exception;
        }
        if ($oldVideoUrl !== '' && $oldVideoUrl !== $d['video_url']) $this->deleteStoredTrainingVideo($oldVideoUrl);
    }

    /** Valide une vidéo importée sans faire confiance au nom ou au type fourni par le navigateur. */
    private function validateTrainingVideoUpload(array $file): ?string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) return 'La vidéo dépasse la limite d’import configurée par PHP.';
        if ($error !== UPLOAD_ERR_OK) return 'Échec de l’import de la vidéo. Réessayez.';
        if ((int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 100 * 1024 * 1024) return 'La vidéo doit peser moins de 100 Mo.';
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) return 'Fichier importé invalide.';
        if (!class_exists(\finfo::class)) return 'La détection du format vidéo est indisponible sur ce serveur.';
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        return in_array($mime, ['video/mp4', 'video/webm'], true) ? null : 'Format non pris en charge. Choisissez une vidéo MP4 ou WebM.';
    }

    /** Stocke la vidéo avec un nom aléatoire dans le répertoire réservé aux vidéos de formation. */
    private function storeTrainingVideo(array $file): ?string
    {
        $tmp = (string) ($file['tmp_name'] ?? '');
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $extension = match ($finfo->file($tmp)) {
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            default => null,
        };
        if ($extension === null) return null;
        try { $name = bin2hex(random_bytes(16)) . '.' . $extension; }
        catch (\Throwable) { return null; }
        $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'training';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) return null;
        if (!move_uploaded_file($tmp, $directory . DIRECTORY_SEPARATOR . $name)) return null;
        return 'uploads/training/' . $name;
    }

    /** Supprime uniquement les vidéos gérées par ce module, jamais une URL externe. */
    private function deleteStoredTrainingVideo(string $url): void
    {
        if (!preg_match('~^uploads/training/[a-f0-9]{32}\.(?:mp4|webm)$~i', $url)) return;
        $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $url);
        if (is_file($path)) @unlink($path);
    }

    private function deleteCourse(int $id): void
    {
        $c = Course::find($id);
        if (!$c) { flash('err', 'Cours introuvable.'); return; }
        $n = Course::ongoingEnrollments($id);
        if ($n > 0) {                                                                                                                         // C5
            flash('err', 'Suppression impossible : ' . $n . ' inscription(s) en cours. Passez le cours en « Brouillon » ou annulez ces inscriptions.');
            return;
        }
        Course::delete($id);   // supprime aussi les inscriptions terminées / annulées (ON DELETE CASCADE)
        flash('ok', 'Cours supprimé.');
    }

    // ---------- Inscriptions ----------
    private function saveEnrollment(?int $id): void
    {
        $d = [
            'course_id' => (string) (int) ($_POST['course_id'] ?? 0),
            'user_id'   => (string) (int) ($_POST['user_id'] ?? 0),
            'status'    => (string) ($_POST['status'] ?? ''),
            'progress'  => trim((string) ($_POST['progress'] ?? '')),
        ];
        $e = [];
        $progress = $this->intIn($d['progress'], 0, 100);
        $course   = Course::find((int) $d['course_id']);
        $user     = User::find((int) $d['user_id']);
        $current  = $id !== null ? Enrollment::find($id) : null;

        if ($id !== null && !$current)                                $e['course_id'] = 'Inscription introuvable.';
        if (!$course && !isset($e['course_id']))                      $e['course_id'] = 'Cours invalide.';
        if (!$user)                                                   $e['user_id'] = 'Utilisateur invalide.';
        if (!in_array($d['status'], Enrollment::STATUSES, true))      $e['status'] = 'Statut invalide.';
        if ($progress === null)                                       $e['progress'] = 'Progression : un entier entre 0 et 100.';                    // I4

        if ($course && $user) {
            if ((int) $course['trainer_id'] === (int) $user['id'])    $e['user_id'] = 'Le formateur ne peut pas s’inscrire à son propre cours.';       // I2
            $dup = Enrollment::findFor((int) $course['id'], (int) $user['id']);
            if ($dup && (int) $dup['id'] !== (int) $id)               $e['user_id'] = 'Cet utilisateur est déjà inscrit à ce cours.';                  // I1
        }
        if (!isset($e['status']) && !isset($e['progress'])) {
            if ($d['status'] === 'Terminé' && $progress < 100)        $e['progress'] = 'Une formation « Terminé » doit être à 100 %.';                 // I4
            elseif ($progress === 100 && $d['status'] !== 'Annulé')   $d['status'] = 'Terminé';                                                        // I4
            elseif ($d['status'] === 'Inscrit' && $progress > 0)      $d['status'] = 'En cours';                                                       // I4
        }
        if (!$e && $course && $d['status'] !== 'Annulé') {   // l'inscription occupera une place
            $becomesActive = !$current || $current['status'] === 'Annulé' || (int) $current['course_id'] !== (int) $course['id'];
            if ($becomesActive && $course['status'] !== 'Publié')     $e['course_id'] = 'Ce cours est en « Brouillon » : aucune nouvelle inscription.';  // C6
            elseif ($msg = $this->seatError($course, $id))            $e['course_id'] = $msg;                                                          // I3
        }
        if ($e) $this->fail('enr', $d, $e, $id ? 'admin-training&edit_enr=' . $id : 'admin-training');

        $enrollment = new Enrollment();
        $enrollment->setCourseId((int) $d['course_id']);
        $enrollment->setUserId((int) $d['user_id']);
        $enrollment->setStatus($d['status']);
        $enrollment->setProgress($progress);
        if ($id === null) { Enrollment::create($enrollment->toRow()); flash('ok', 'Inscription créée.'); }
        else              { $enrollment->setId($id); Enrollment::update((int) $enrollment->getId(), $enrollment->toRow()); flash('ok', 'Inscription modifiée.'); }
    }

    private function deleteEnrollment(int $id): void
    {
        if (!Enrollment::find($id)) { flash('err', 'Inscription introuvable.'); return; }
        Enrollment::delete($id);
        flash('ok', 'Inscription supprimée.');
    }

    private function deleteReview(int $id): void
    {
        CourseReview::remove($id);
        flash('ok', 'Avis supprimé.');
    }

    // ---------- Outils ----------
    /** Message d'erreur si le cours est complet (on exclut l'inscription en cours de modification), sinon null. */
    private function seatError(array $course, ?int $excludeEnrollmentId): ?string
    {
        $taken = Course::seatsTaken((int) $course['id'], $excludeEnrollmentId);
        return $taken >= (int) $course['capacity'] ? 'Ce cours est complet (' . $taken . '/' . (int) $course['capacity'] . ' places).' : null;
    }

    /** Entier strictement numérique dans [min, max], sinon null (refuse « 12abc », « 1.5 », « -3 »…). */
    private function intIn(string $raw, int $min, int $max): ?int
    {
        if (!preg_match('/^\d{1,5}$/', $raw)) return null;
        $n = (int) $raw;
        return ($n >= $min && $n <= $max) ? $n : null;
    }

    /** Mémorise la saisie + les erreurs, puis redirige vers le formulaire (POST → Redirect → GET). */
    private function fail(string $kind, array $data, array $errors, string $page): never
    {
        $_SESSION['tr_form'] = ['kind' => $kind, 'data' => $data, 'errors' => $errors];
        flash('err', 'Formulaire invalide : corrigez les champs en rouge.');
        $this->redirect($page);
    }
}
