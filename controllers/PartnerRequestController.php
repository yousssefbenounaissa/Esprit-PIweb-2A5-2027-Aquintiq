<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/PartnerRequest.php';
require_once __DIR__ . '/PartnerController.php';

/** Demandes de partenariat envoyées depuis le Front Office (table `partner_request`) : l'administrateur les approuve (→ nouveau partenaire) ou les refuse. */
class PartnerRequestController extends Controller {

    public function addRequest(PartnerRequest $r): int {
        $sql = "INSERT INTO `partner_request` (`name`, `type`, `email`, `phone`, `address`, `url`, `message`, `status`) VALUES (:name, :type, :email, :phone, :address, :url, :message, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['name' => $r->getName(), 'type' => $r->getType(), 'email' => $r->getEmail(), 'phone' => $r->getPhone(), 'address' => $r->getAddress(),
                         'url' => $r->getUrl(), 'message' => $r->getMessage(), 'status' => $r->getStatus()]);
        return (int) $db->lastInsertId();
    }

    public function getAllRequests(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `partner_request` ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRequestById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `partner_request` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function cleanInput(array $post): array {
        $d = [];
        foreach (['name', 'type', 'email', 'phone', 'address', 'url', 'message'] as $k) $d[$k] = trim((string) ($post[$k] ?? ''));
        $d['email'] = strtolower($d['email']);
        if ($d['type'] === '') $d['type'] = 'Autre';
        return $d;
    }

    public function validate(array $d): array {
        $e = PartnerController::validateFields($d);
        if (mb_strlen($d['message']) > 1500) $e['message'] = 'Le message ne doit pas dépasser 1500 caractères.';
        return $e;
    }

    public function makeRequest(array $d): PartnerRequest {
        $opt = fn(string $k) => $d[$k] !== '' ? $d[$k] : null;
        return new PartnerRequest($d['name'], $d['type'], $d['email'], $opt('phone'), $opt('address'), $opt('url'), $opt('message'));
    }

    /** Une demande de la même adresse e-mail est-elle déjà en attente ? (évite les doublons) */
    public function pendingExists(string $email): bool {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT id FROM `partner_request` WHERE LOWER(email) = LOWER(:email) AND status = 'En attente'");
        $query->execute(['email' => $email]);
        return (bool) $query->fetch();
    }

    /** Approuve une demande en attente : crée le partenaire (actif) puis marque la demande, dans une transaction. Renvoie un message d'erreur ou null. */
    public function approve(int $id): ?string {
        $db = config::getConnexion();
        $partnerC = new PartnerController();
        $db->beginTransaction();
        try {
            // « WHERE status = 'En attente' » : deux clics en même temps ne créent qu'un seul partenaire
            $mark = $db->prepare("UPDATE `partner_request` SET status = 'Approuvée', reviewed_at = CURRENT_TIMESTAMP WHERE id = :id AND status = 'En attente'");
            $mark->execute(['id' => $id]);
            if ($mark->rowCount() !== 1) { $db->rollBack(); return 'Cette demande n’est plus disponible.'; }
            $r = $this->getRequestById($id);
            if ($partnerC->emailTaken((string) $r['email'])) { $db->rollBack(); return 'Un partenaire utilise déjà cette adresse e-mail.'; }
            $newId = $partnerC->addPartner(new Partner($r['name'], $r['type'], $r['email'], $r['phone'] ?: null, $r['address'] ?: null, $r['url'] ?: null, null, $r['message'] ?: null, null, 'Actif'));
            // Si un compte AQUINTIQ existe avec cette adresse e-mail, il peut désormais modifier la fiche
            $uq = $db->prepare("SELECT id FROM `user` WHERE LOWER(email) = LOWER(:e)"); $uq->execute(['e' => $r['email']]);
            $uid = $uq->fetchColumn();
            if ($uid && !$partnerC->ownerTaken((int) $uid, null)) $partnerC->setOwner($newId, (int) $uid);
            $db->commit();
            return null;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    /** Refuse une demande en attente. Renvoie un message d'erreur ou null. */
    public function reject(int $id): ?string {
        $db = config::getConnexion();
        $query = $db->prepare("UPDATE `partner_request` SET status = 'Refusée', reviewed_at = CURRENT_TIMESTAMP WHERE id = :id AND status = 'En attente'");
        $query->execute(['id' => $id]);
        return $query->rowCount() === 1 ? null : 'Cette demande n’est plus disponible.';
    }
}
