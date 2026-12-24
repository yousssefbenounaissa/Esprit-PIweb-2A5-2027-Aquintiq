# Module Partenaires — Haidar Fouchali

## Périmètre
Le module utilise les trois tables `partner`, `partnership` et `partner_request`. Les anciennes tables `partenaire` et `partenariat` sont migrées puis supprimées par le script de correction.

## Fonctionnalités
- `partner` : ajouter, lister, modifier et supprimer un partenaire (`name`, `type`, `email`, `phone`, `address`, `url`, `logo`, `description`, `advantages`, `status`).
- `partnership` : ajouter, lister, modifier et supprimer une convention (`partner_id`, `title`, `description`, `start_date`, `end_date`, `budget_dt`, `status`).
- `partner_request` : réception, consultation, modification, approbation et refus des demandes « Devenez partenaire d’AQUINTIQ ».
- Les formulaires utilisent une validation JavaScript côté navigateur et une validation PHP côté serveur.
- Les actions de modification/suppression et les décisions administratives vérifient le jeton CSRF.
- Toutes les pages/actions du Back Office vérifient le rôle `Administrateur`.

## Synchronisation d'une demande modifiée
- Une nouvelle demande reçoit un numéro de référence et un code secret de modification. Seul le hachage SHA-256 du code est stocké.
- Une demande en attente peut être modifiée depuis le Front Office avec sa référence et son code.
- Une demande approuvée peut également être modifiée avec son code : les champs de la demande sont mis à jour dans `partner_request` et la fiche correspondante est synchronisée dans `partner`.
- Le Back Office possède aussi une action « Modifier » dans la liste des demandes. Elle permet à l'administrateur de corriger les anciennes demandes qui n'ont pas de code de modification.
- Une demande refusée ne peut plus être modifiée par le formulaire public.

## Règles métier
- L'e-mail du partenaire doit être valide et unique dans la fiche `partner`.
- Le nom du partenaire et le titre du partenariat sont obligatoires.
- Un partenariat doit référencer un partenaire existant via `partner_id`.
- La date de fin ne peut pas précéder la date de début.
- Le budget doit être un nombre positif ou nul.
- Les statuts des conventions sont lus depuis la base lorsqu'ils sont déclarés en ENUM ; sinon les valeurs métier par défaut sont utilisées.

## Installation / mise à niveau
1. Faire une sauvegarde de la base `aquintiq`.
2. Dans phpMyAdmin, sélectionner `aquintiq`, ouvrir **Importer**, puis importer `database/fix_partner_module.sql`.
3. Le script complète les tables anglaises, copie les anciens partenaires et partenariats vers `partner` et `partnership`, rattache les demandes approuvées à leur fiche, puis supprime `partenaire` et `partenariat`.
4. Remplacer les fichiers du projet par cette version et ouvrir `index.php?page=admin-partners` avec un compte Administrateur.

## Utilisation de l'IA
L'IA a servi à analyser les tables et les contrôleurs, à harmoniser les noms de tables/colonnes, à préparer la synchronisation d'une demande approuvée avec la fiche publique et à rédiger cette documentation. Le développeur doit tester les opérations dans son environnement local avant le push Git.

## Contrôle de saisie
- Pas de bulles du navigateur (`novalidate`) : les messages sont affichés en rouge sous chaque champ (`partners.js`), et le PHP refait les contrôles du téléphone et du budget.
- Téléphone : 8 chiffres, `+216` facultatif, « - » interdit.
- Budget : nombre positif, 3 décimales au maximum, « - » interdit.
- Les erreurs PHP ne sont pas affichées à l'écran (journal du serveur).
