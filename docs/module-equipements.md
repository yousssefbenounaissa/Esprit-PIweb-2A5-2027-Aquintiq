# Module Partage d'équipements (Aziz Barbar)

Prêter ou louer du matériel agricole entre utilisateurs de la plateforme.

## Pages
**Front Office** (utilisateur connecté, sauf le catalogue qui est public ; le rôle *Acheteur* n'a pas accès) :
`equipment.php` (catalogue + recherche/filtre type), `equipment-mine.php`, `equipment-form.php` (ajout/modification d'un équipement),
`delete-equipment.php`, `booking-form.php` (demande ou modification d'une demande en attente), `equipment-bookings.php` + `booking-action.php`
(mes réservations : annuler / supprimer), `equipment-requests.php` + `booking-decision.php` (demandes reçues : confirmer / refuser / terminer).

**Back Office** (administrateur) : `equipment-liste.php` (statistiques, équipements, réservations, filtres),
`equipment-form.php`, `booking-form.php`, `delete-equipment.php`, `delete-booking.php`.

## Affichage
Toutes les listes (catalogue, mes équipements, mes réservations, demandes reçues, Back Office) sont des **cartes** ; le HTML commun est dans `includes/equipment-cards.php`.

## Photo
Chaque équipement peut avoir une photo (JPG/PNG/WebP, 2 Mo max, vérifiée par son vrai type, recadrée 4:3, nom aléatoire) dans `uploads/equipment/`. La colonne `photo` est ajoutée automatiquement si la base est ancienne ; sinon `ALTER TABLE equipment ADD COLUMN photo VARCHAR(60) NULL;`.

## Fichiers
`models/Equipment.php`, `models/Booking.php` (constantes TYPES, STATUSES, MAX_RATE, MAX_DAYS) ;
`controllers/EquipmentController.php`, `controllers/BookingController.php` (accès PDO + règles métier) ;
`views/assets/js/equipment.js`, `views/assets/css/equipment.css`.

## Règles métier
- Nom 2–80 caractères (lettres, chiffres, ponctuation simple), type dans la liste, prix journalier 0,001 → 5000 DT.
- Un propriétaire ne peut pas réserver son propre équipement ; pas de réservation d'un équipement en maintenance.
- Durée maximale 30 jours, fin ≥ début, pas de date de début dans le passé (Front).
- Pas de chevauchement avec une réservation **confirmée** ; confirmer une demande refuse automatiquement les autres demandes en attente sur les mêmes dates (transaction).
- Mise en maintenance impossible s'il reste des locations confirmées ; suppression d'un équipement impossible s'il a des réservations en attente/confirmées en cours.
- Total = nombre de jours (début et fin inclus) × prix par jour, calculé en PHP.
- Toutes les modifications passent par POST + jeton CSRF, puis redirection (POST→Redirect→GET) ; validation JavaScript (`equipment.js`) **et** PHP.

## Base de données
Tables `equipment` et `booking` (déjà dans `database/schema.sql`). Si elles manquent : `database/update-equipements.sql`.
Données de démo : `database/seed-equipements.sql` (après `seed-marketplace.sql`, qui crée les comptes de démo).
