# Module Formations — fiche de travail

**Responsable :** Aziz Zayeni  **Entités :** Cours (`course`) et Inscription (`enrollment`)
**Pages :** Front Office `index.php?page=training` · Back Office `index.php?page=admin-training` (administrateur uniquement)

## 1. Ce qui a été réalisé

| Élément | Fichier |
|---|---|
| Contrôleur (Front + Back, toutes les règles métier) | `app/Controllers/TrainingController.php` |
| Modèles | `app/Models/Course.php`, `app/Models/Enrollment.php` |
| Vue Back Office (CRUD cours + inscriptions) | `BackOffice/pages/training.php` |
| Vue Front Office (catalogue, inscription, annulation, « Mes formations ») | `FrontOffice/pages/training.php` |
| Validation JavaScript + confort (recherche, confirmation de suppression) | `assets/js/training.js` |
| Styles | `assets/css/training.css` |
| Routes (2 lignes modifiées) | `app/routes.php` : `training`, `admin-training` |
| Base de données | `database/schema.sql` (tables `course`, `enrollment`), `database/add_training.sql` (migration), `database/seed_training.sql` (données de démo) |

**Changement de schéma.** Les deux tables d'origine ne permettaient pas d'exprimer des règles métier. Ajouts :
`course.description`, `course.capacity` (places), `course.status` (Publié / Brouillon) ;
`enrollment.progress` (0-100) et `enrollment.status` devenu un `ENUM('Inscrit','En cours','Terminé','Annulé')`.

**Base déjà importée ?** Exécuter une fois `database/add_training.sql` dans phpMyAdmin (rejouable sans risque).
**Nouvelle base ?** `database/schema.sql` suffit. Données de démo facultatives : `database/seed_training.sql`.
Import en ligne de commande : ajouter `--default-character-set=utf8mb4` (accents dans les ENUM).

## 2. Contenu des formations et avis

Les administrateurs gÃ¨rent l'article, une vidÃ©o YouTube/MP4 et jusqu'Ã  10 URLs depuis le formulaire de cours. Les apprenants ayant terminÃ© une formation peuvent publier ou modifier une note de 1 Ã  5 Ã©toiles et un commentaire. Les avis sont enregistrÃ©s dans `course_review`, visibles dans le dÃ©tail Front et la liste Back Office. Aucun avis fictif n'est ajoutÃ© par le seed.

Chaque apprenant inscrit dispose d'un fil de questions privÃ© par formation (`course_chat_message`). Il peut Ã©crire dans la barre latÃ©rale de la formation ; le formateur de ce cours rÃ©pond depuis cette mÃªme barre. Les administrateurs voient et rÃ©pondent Ã  tous les fils dans le Back Office. Les formulaires vÃ©rifient la session CSRF, l'inscription et l'autorisation du formateur.

Sur une base existante, exÃ©cuter `database/add_training.sql` avant d'ouvrir le Front ou le Back Office. Une nouvelle base utilise `database/schema.sql`.

## 3. CRUD

| | Cours | Inscription |
|---|---|---|
| Lister | Back : tableau (formateur, places `prises/max`, statut) · Front : catalogue des cours publiés | Back : tableau (apprenant, cours, statut, progression) · Front : « Mes formations » |
| Ajouter | Back (admin) | Back (admin) · Front : bouton « S'inscrire » |
| Modifier | Back (admin) | Back (admin) |
| Supprimer | Back (admin) | Back (admin) · Front : « Annuler » (statut Annulé) |

## 3. Règles métier (toutes appliquées côté PHP ; le JS reproduit les principales)

**Cours**
- **C1** titre de 3 à 120 caractères, **unique** (sans tenir compte de la casse).
- **C2** durée 1-200 h, places 1-500, niveau et statut dans la liste autorisée. Les nombres sont des entiers stricts (`12abc`, `1.5`, `-3` refusés).
- **C3** le formateur doit être **Technicien ou Administrateur**.
- **C4** on ne peut pas descendre le nombre de places sous le nombre d'inscrits actifs.
- **C5** un cours qui a des inscriptions **en cours** (Inscrit / En cours) ne peut pas être supprimé : on le passe en Brouillon ou on annule les inscriptions. Les inscriptions terminées/annulées sont supprimées avec lui (`ON DELETE CASCADE`).
- **C6** un cours **Brouillon** est invisible côté Front et n'accepte aucune nouvelle inscription.

**Inscription**
- **I1** une seule inscription par (cours, utilisateur) : contrôle PHP + contrainte `UNIQUE` en base.
- **I2** le formateur ne peut pas s'inscrire à son propre cours.
- **I3** inscription refusée si le cours est **complet** (inscriptions non annulées ≥ places) ; une annulation libère la place.
- **I4** progression 0-100 ; **100 % ⇒ « Terminé »** automatiquement ; « Terminé » exige 100 % ; « Inscrit » avec progression > 0 devient « En cours ».
- **I5** l'apprenant annule **sa propre** inscription uniquement, sauf si elle est « Terminé » ; il peut ensuite se réinscrire (la même ligne est réactivée).

## 4. Sécurité

- Back Office : `requireRole('Administrateur')` (non connecté → login, autre rôle → HTTP 403).
- **CSRF** : jeton vérifié sur **tous** les POST (Back et Front).
- Requêtes SQL préparées (PDO) ; sortie échappée avec `e()` ; saisies de listes (niveau, statut, rôle du formateur) vérifiées côté serveur.
- Contrôle d'appartenance : un utilisateur ne peut annuler que ses propres inscriptions (id de l'inscription vérifié).
- Schéma POST → Redirect → GET ; en cas d'erreur la saisie et les messages sont réaffichés dans le formulaire.

## 5. Tests réalisés

Test automatique de bout en bout lancé sur une vraie instance (PHP 8.3 + MariaDB 10.11) avec 4 comptes (admin, 3 agriculteurs, 1 technicien) : **60 vérifications HTTP/SQL** (contrôle d'accès, chaque règle C1-C6 et I1-I5, CSRF, échappement XSS, réaffichage des formulaires, absence d'erreurs PHP) et **22 vérifications JavaScript** (jsdom : champs vides, bornes numériques, règle Terminé/100 %, confirmation, filtre du catalogue). Migration `add_training.sql` testée sur une ancienne base contenant des lignes, puis rejouée.
**Non testé :** rendu visuel dans un vrai navigateur (mise en page, responsive) — à vérifier à l'écran.

## 6. Usage de l'IA

- **Outil :** Claude (Anthropic), via la conversation claude.ai, avec accès à une copie du dépôt.
- **Ce que l'IA a fait :** lecture du projet pour reprendre les conventions (MVC, `UserController`, helpers CSRF, styles), proposition de l'évolution du schéma et des règles métier, écriture du code des fichiers listés en section 1, écriture et exécution des tests de la section 5, rédaction de cette fiche.
- **Problèmes rencontrés pendant le travail :** un import SQL en ligne de commande stockait mal les accents des ENUM (charset du client) ⇒ ajout de `SET NAMES utf8mb4` dans les scripts du module ; plusieurs échecs de tests étaient des erreurs du test lui-même et ont été corrigés sans toucher au code.
- **Ce que le responsable doit être capable d'expliquer à l'oral** (à relire avant la soutenance) : le chemin d'une requête (`index.php → routes.php → TrainingController → vue`) ; pourquoi le serveur revalide ce que fait le JS ; comment une inscription est refusée quand le cours est complet (`Course::seatsTaken`) ; le rôle de la contrainte `UNIQUE (course_id, user_id)` ; pourquoi POST → Redirect → GET.
Les formateurs peuvent associer une vidéo YouTube/MP4/WebM par URL ou importer directement un fichier MP4/WebM (100 Mo maximum) depuis le Back Office. Les fichiers importés sont stockés sous `uploads/training/` avec un nom aléatoire ; configurez `upload_max_filesize=100M` et `post_max_size=110M` dans `php.ini` pour autoriser les fichiers de cette taille.
