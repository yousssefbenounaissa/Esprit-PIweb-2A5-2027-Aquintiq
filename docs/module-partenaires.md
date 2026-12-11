# Module Partenaires (Haidar Fouchali)

Intégré dans la structure « correction » : pages = vrais fichiers, contrôleurs = accès aux données + règles métier, modèles = entités sans SQL.

## Entités
- **Partner** (`partner`) : nom, type (Coopérative, Fournisseur, École, Institution, Autre), e-mail unique, téléphone, adresse, site web, logo, description, avantages, statut (Actif / Inactif).
- **Partnership** (`partnership`) : partenaire, titre, description, dates de début et de fin, budget (DT), statut (En préparation, En cours, Terminé).
- **PartnerRequest** (`partner_request`) : demande « Devenir partenaire » envoyée depuis le Front Office (En attente, Approuvée, Refusée).

## Pages
- Front Office `partners.php` : annuaire des partenaires actifs (fiche détaillée avec logo, coordonnées, site web, avantages), liste des partenariats avec recherche et filtre par statut, formulaire de demande.
- Back Office (administrateur) : `partners-liste.php` (demandes, partenaires, partenariats), `partner-form.php`, `partnership-form.php` (ajout et modification), `delete-partner.php`, `delete-partnership.php`, `partner-request-decision.php` (approuver / refuser).

## Règles métier
- E-mail du partenaire valide et unique (insensible à la casse).
- Un partenariat est rattaché à un partenaire existant ; la date de fin ne précède pas la date de début ; budget positif ou nul.
- Approuver une demande crée un partenaire actif (transaction, une seule approbation possible) ; refuser ne crée rien ; si l'e-mail existe déjà comme partenaire, l'approbation est refusée.
- Supprimer un partenaire supprime ses partenariats et son logo.
- Les partenaires inactifs et leurs partenariats n'apparaissent pas dans le Front Office.
- Demande publique : jeton CSRF, champ piège contre les robots, une demande par minute et par session, pas de doublon en attente pour le même e-mail.
- Logo : PNG, JPG ou WebP, 2 Mo maximum, type réel vérifié, nom de fichier aléatoire (`uploads/partners/`).
- Suppressions et décisions : POST + jeton CSRF.

## Base de données
- Nouvelle base : `database/schema.sql` (+ `database/seed-partenaires.sql` pour des données de démonstration).
- Base déjà importée : `database/update-partenaires.sql` (une fois, réexécutable).
- Remarque : le code d'origine utilisait les tables `partenaire` / `partenariat` ; le projet partage maintenant les tables `partner` / `partnership` de `schema.sql`.

## Changements par rapport à la version d'origine
- Le QR code (service externe) et l'ajout rapide de partenariat sur la page principale ne sont pas repris : le partenariat s'ajoute avec son propre formulaire.
- L'ajout/modification de partenariat est un formulaire séparé (comme les autres modules).
