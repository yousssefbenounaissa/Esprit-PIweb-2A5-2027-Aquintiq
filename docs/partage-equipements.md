# Fiche module – Partage d’équipements

**Responsable :** Mohamed Taher Aziz Barbar
**Entités :** Équipement (`equipment`) et Réservation (`booking`), liées par `booking.equipment_id → equipment.id`

## 1. But du module
Permettre aux agriculteurs de proposer leur matériel (tracteur, pulvérisateur, pompe…) et de louer celui des autres à la journée. Le propriétaire accepte ou refuse chaque demande.

## 2. Fichiers
| Rôle | Fichier |
|---|---|
| Modèles + règles métier | `app/Models/Equipment.php`, `app/Models/Booking.php` |
| Contrôleur Front Office | `app/Controllers/EquipmentController.php` (`?page=equipment`) |
| Contrôleur Back Office | `app/Controllers/AdminEquipmentController.php` (`?page=admin-equipment`) |
| Vues | `FrontOffice/pages/equipment.php`, `BackOffice/pages/equipment.php` |
| Validation JS + total estimé | `assets/js/equipment.js` |
| Styles | `assets/css/equipment.css` |
| Routes | `app/routes.php` (2 lignes modifiées) |

Aucune modification de la base : on utilise les tables `equipment` et `booking` déjà présentes dans `database/schema.sql`.

## 3. CRUD
| | Front Office (utilisateur connecté) | Back Office (administrateur) |
|---|---|---|
| **Équipement** | Onglet *Mes équipements* : ajouter, lister, modifier, supprimer **ses** équipements. Onglet *Catalogue* : liste de tous les équipements avec recherche et filtre par type (visible sans connexion). | Ajouter, lister (recherche + filtres type/statut), modifier, supprimer n’importe quel équipement et choisir son propriétaire. |
| **Réservation** | *Catalogue → Réserver* : créer une demande. *Mes réservations* : lister, modifier les dates (si en attente), annuler, supprimer. *Demandes reçues* : confirmer, refuser, marquer terminée. | Ajouter, lister (filtre par statut), modifier (équipement, locataire, dates, statut), supprimer. |

## 4. Validation (PHP **et** JavaScript)
Les mêmes contrôles sont faits dans `equipment.js` (confort) et dans les modèles PHP (toujours vérifiés côté serveur) :
- Nom : 2 à 80 caractères, lettres/chiffres/ponctuation simple.
- Type : obligatoire, choisi dans la liste. Statut : valeur de la liste.
- Prix par jour : nombre positif, 3 décimales maximum, ≤ 5000 DT.
- Dates : format valide, fin ≥ début, durée ≤ 30 jours, début pas dans le passé (Front Office).
- Propriétaire / locataire / équipement : doivent exister en base.

## 5. Règles métier
1. Le propriétaire ne peut pas réserver son propre équipement.
2. Une réservation ne peut pas chevaucher une réservation **confirmée** du même équipement.
3. Un équipement en **Maintenance** ne peut pas être réservé ni voir une demande confirmée.
4. Une nouvelle demande est toujours « En attente » ; seul le propriétaire la confirme ou la refuse.
5. Confirmer une demande refuse automatiquement les autres demandes en attente sur les mêmes dates.
6. Le locataire ne modifie que les demandes « En attente » ; il peut annuler une réservation confirmée seulement avant son début.
7. Une location confirmée ne peut être « Terminée » qu’une fois commencée.
8. Impossible de supprimer un équipement qui a des réservations en attente ou confirmées à venir.
9. Impossible de passer un équipement en maintenance s’il a des réservations confirmées à venir.
10. Total = nombre de jours (début et fin inclus) × prix par jour, affiché en direct dans le formulaire.

## 6. Sécurité
- Jeton **CSRF** (`csrfField()` / `csrfValid()`) sur tous les formulaires POST, y compris les boutons Supprimer/Confirmer.
- **Back Office** : `requireRole('Administrateur')` → redirection vers la connexion si l’utilisateur n’est pas connecté, sinon erreur 403.
- Front Office : toute action exige une session ; chaque action vérifie que l’utilisateur est bien le propriétaire (équipement, demandes reçues) ou le locataire (réservation).
- Requêtes préparées PDO, `e()` (htmlspecialchars) sur chaque sortie, schéma POST → Redirect → GET.

## 7. Tester rapidement
1. Se connecter avec un compte agriculteur A → *Mes équipements* → ajouter « Tracteur Massey », Tracteur, 80.
2. Se connecter avec un compte B → *Catalogue* → *Réserver* → choisir des dates → le total s’affiche.
3. Revenir sur A → *Demandes reçues* → *Confirmer*.
4. Admin → `?page=admin-equipment` : voir les statistiques, modifier ou supprimer l’équipement et la réservation.
5. Essayer les cas interdits : dates inversées, plus de 30 jours, réserver son propre matériel, chevauchement, suppression d’un équipement réservé.

## 8. Utilisation de l’IA
- **Outil :** Claude (Anthropic), utilisé dans l’application Claude Code.
- **Ce que l’IA a fait :** à partir de la consigne du module et du code existant du projet (modèle `Model.php`, `UserController`, `validate.js`), elle a proposé et écrit les modèles, les deux contrôleurs, les vues, le JavaScript de validation, le CSS et cette fiche, en suivant les conventions de l’équipe (MVC, CSRF, flash, PRG).
- **Limites :** le code n’a pas été exécuté pendant sa rédaction (PHP n’était pas installé sur la machine). Il doit être testé sous XAMPP en suivant la section 7.
- **Ce que l’étudiant a vérifié, modifié ou compris (à compléter) :**
  - …
  - …
