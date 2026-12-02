<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/ContactMessage.php';
require_once __DIR__ . '/ContactMessageController.php';

/** Contrôleur de la page Contact : validation PHP (la même que validate.js) puis enregistrement du message. */
class ContactController extends Controller {
    /** Traite le formulaire. Retourne ['old' => valeurs saisies, 'errors' => messages d'erreur]. Redirige si le message est enregistré. */
    public function handle(): array {
        $old = []; $errors = [];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return ['old' => $old, 'errors' => $errors]; }
        $old = [
            'name'    => trim((string) ($_POST['name'] ?? '')),
            'email'   => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'subject' => trim((string) ($_POST['subject'] ?? '')),
            'message' => trim((string) ($_POST['message'] ?? '')),
        ];
        if (!csrfValid()) {
            $errors['form'] = 'Session expirée, veuillez réessayer.';
        } else {
            $errors = $this->validate($old);
        }
        if (!$errors) {
            try {
                (new ContactMessageController())->addContactMessage(new ContactMessage($old['name'], $old['email'], $old['subject'], $old['message']));
                flash('ok', 'Merci ! Votre message a bien été envoyé.');
                redirect('contact');
            } catch (PDOException $e) {
                $errors['form'] = 'Base de données indisponible : message non enregistré.';
            }
        }
        return ['old' => $old, 'errors' => $errors];
    }

    public function validate(array $d): array {
        $errors = [];
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 80)  $errors['name'] = 'Votre nom : 2 à 80 caractères.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 120) $errors['email'] = 'Adresse e-mail invalide.';
        if (mb_strlen($d['subject']) > 120)                           $errors['subject'] = 'Objet : 120 caractères maximum.';
        if (mb_strlen($d['message']) < 10 || mb_strlen($d['message']) > 2000) $errors['message'] = 'Message : 10 à 2000 caractères.';
        return $errors;
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page « contact » (vue : app/Views/pages/contact.php) */
    public function index(): void {
        $result = (new ContactController())->handle();
        $old = $result['old']; $errors = $result['errors'];
        $flash = takeFlash();
        $title = 'Contact | AQUINTIQ'; $currentPage = 'contact';
        $this->render('contact', get_defined_vars(), null, 'front');
    }
}
