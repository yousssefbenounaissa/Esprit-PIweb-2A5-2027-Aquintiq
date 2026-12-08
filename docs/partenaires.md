# Module Partenaires — Haidar Fouchali

## Périmètre
Le module gère les deux entités `partenaire` et `partenariat` dans le Back Office AQUINTIQ.

## Fonctionnalités
- Partenaire : ajouter, lister, modifier et supprimer (`name`, `type`, `email`, `phone`, `address`, `status`).
- Partenariat : ajouter, lister, modifier et supprimer (`partenaire_id`, `title`, `description`, `start_date`, `end_date`, `budget_dt`, `status`).
- Les formulaires ont une validation JavaScript côté navigateur et une validation PHP côté serveur.
- Les actions de suppression utilisent POST et un jeton CSRF.
- Toutes les pages/actions du Back Office vérifient le rôle `Administrateur`.

## Règles métier
- L'e-mail du partenaire doit être valide et unique.
- Le nom du partenaire et le titre du partenariat sont obligatoires.
- Un partenariat doit référencer un partenaire existant.
- La date de fin ne peut pas précéder la date de début.
- Le budget doit être un nombre positif ou nul.
- Les valeurs du statut de partenariat sont lues depuis l'ENUM de la base afin de respecter le schéma installé.

## Installation
1. Copier les fichiers du module dans le projet en conservant l'arborescence.
2. Vérifier que la base sélectionnée est `aquintiq` et contient `partenaire` et `partenariat`.
3. Ouvrir `index.php?page=admin-partners` avec un compte Administrateur.
4. Aucun SQL de création ou de modification de table n'est nécessaire pour le schéma décrit par le responsable du module.

## Utilisation de l'IA
L'IA a servi d'aide à l'analyse du schéma SQL fourni, à la préparation des validations et à la rédaction/structuration du code et de cette documentation. Le code et les opérations doivent être vérifiés et testés par le développeur dans l'environnement local avant le push Git.


## Coordonnées dans le Front Office
- Le clic sur « Voir les coordonnées » affiche le nom, le type, l'email, le téléphone et l'adresse.
- Si le partenaire possède une URL HTTP/HTTPS valide, le site est cliquable et un QR code est affiché pour ouvrir cette URL.
- La colonne `url` est détectée automatiquement. Si elle est absente de la table `partenaire`, exécuter `database/upgrade_partenaire_url.sql` une seule fois.
- Le QR code est généré à l'affichage via le service externe `api.qrserver.com`; une connexion Internet est donc nécessaire pour charger son image.
- La politique CSP (`app/init.php`) autorise `https://api.qrserver.com` dans `img-src`, sinon le navigateur bloque l'image du QR code.
