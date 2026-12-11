# Module Marketplace (Ahmed Kbaier)

**Auteur :** Ahmed Kbaier
**Branche :** ahmed_kbaier
**Entités :** `Product` (produit à vendre) et `Order` (commande, table `shop_order`), reliées par `shop_order.product_id → product.id`.

## Fichiers du module (arborescence `correction-finale`)
- `models/Product.php`, `models/Order.php` : entités (attributs privés, constructeur, getters/setters, aucun SQL). `Product` porte aussi les listes `CATEGORIES`, `UNITS`, `STATUSES` et l'emoji affiché à la place d'une photo.
- `controllers/ProductController.php`, `controllers/OrderController.php` : accès aux données (`addX`, `getAllXs`, `getXById`, `updateX`, `deleteX`), requêtes avec jointures, recherche / filtres / tri, validation (`validate`) et règles de stock (`placeOrder`, `setStatus`). Aucune page ici.
- Front Office (`views/FrontOffice/`) : `marketplace.php` (catalogue public), `marketplace-product.php` (détail + commande), `marketplace-sell.php` (vendre / modifier), `marketplace-mine.php` (mes produits + mes commandes), `delete-product.php`, `includes/product-card.php`.
- Back Office (`views/BackOffice/`) : `products-liste.php` (produits + commandes), `product-form.php`, `delete-product.php`, `toggle-product.php` (masquer / publier), `order-status.php` (statut d'une commande).
- `views/assets/css/marketplace.css`, `views/assets/js/marketplace.js` (total de la commande).
- `includes/pages.php` : clés `marketplace`, `marketplace-product`, `marketplace-sell`, `marketplace-mine`, `product-delete`, `admin-marketplace`, `admin-product-form`, `admin-product-delete`, `admin-product-toggle`, `admin-order-status`.
- `database/schema.sql` (tables `product` et `shop_order` complétées) et `database/update-marketplace.sql` pour une base déjà importée.

## Ce qui a changé par rapport à la première version (zip du module)
- Les tables `seller`, `market_product` et `market_order` sont remplacées par `product` et `shop_order` du projet : **le vendeur et l'acheteur sont des comptes `user`** (plus de table vendeur à part, plus de choix de l'acheteur dans une liste : c'est le compte connecté).
- Suppression, masquage et changement de statut passent en **POST + jeton CSRF** (plus de liens GET qui suppriment).
- Les formulaires sont validés en JavaScript (`data-validate`) puis en PHP (`ProductController::validate`).

## Règles métier
- Seuls les **agriculteurs** vendent depuis le Front Office ; l'administrateur crée / modifie des produits depuis le Back Office en choisissant le vendeur. Le vendeur d'un produit créé côté Front est toujours le compte connecté.
- Un vendeur ne modifie et ne supprime que **ses** produits (sinon 403) ; l'administrateur peut tout modifier.
- Le catalogue ne montre que les produits **Publié** ; un brouillon n'est visible que par son vendeur (ou l'admin).
- Il faut être **connecté** pour commander ; un vendeur ne peut pas acheter son propre produit.
- **Stock** : la commande retire la quantité du stock dans une transaction (`UPDATE … WHERE stock >= quantité`, donc deux commandes simultanées ne dépassent jamais le stock). Le **prix unitaire est figé** dans la commande (`unit_price_dt`).
- Annuler une commande **remet la quantité en stock** ; la réactiver la retire de nouveau (refusé si le stock ne suffit plus).
- Supprimer un produit supprime aussi ses commandes.

## Questions probables à la validation
- Pourquoi le retrait du stock est-il fait dans l'`UPDATE` avec une condition ? (éviter qu'on vende plus que le stock)
- Pourquoi enregistrer `unit_price_dt` dans la commande ? (le prix du produit peut changer plus tard)
- Pourquoi la suppression est-elle en POST + CSRF et non en lien ?

## Ma part de travail et l'usage de l'IA
_À compléter : ce que j'ai fait, ce que l'IA a proposé, ce que j'ai relu, corrigé ou adapté._


## Version 25 : panier, photos, vendeurs de démonstration

- **Tout utilisateur connecté peut vendre** (agriculteur, technicien, administrateur) : « Vendre un produit » dans le Front ; le vendeur est toujours le compte connecté. Le Back Office permet de choisir n'importe quel utilisateur comme vendeur.
- **Panier** (gardé en session, `CartController`) : bouton « Ajouter au panier » sur chaque carte produit et sur la page produit ; icône panier en haut à droite avec le nombre de produits ; page `cart.php` (modifier les quantités, retirer, vider, total) ; `cart-checkout.php` crée une commande par produit (`OrderController::placeOrder`, stock retiré de façon atomique). Un visiteur peut remplir son panier mais doit se connecter pour valider. On ne peut pas acheter son propre produit ; la quantité est plafonnée au stock.
- **Photos** : colonne `product.image`. Photo téléversée (JPG/PNG/WebP, 2 Mo, type réel vérifié, recadrée en 480×360, nom aléatoire dans `uploads/products/`, supprimée avec le produit). Sans photo : `marketplace.js` cherche la miniature de l'article Wikipédia du produit (API REST, côté navigateur) ; sinon l'emoji reste affiché. La CSP autorise `upload.wikimedia.org` (images) et `fr.wikipedia.org` (connexion).
- **Données de démonstration** : `database/seed-marketplace.sql` (6 vendeurs de démo, mot de passe `Test1234!`, 14 produits avec kg, L ou botte). Relançable sans doublon.
- Mise à jour d'une base existante : `database/update-marketplace.sql` (colonne `image`), puis `seed-marketplace.sql`.

## Version 26 : rôle « Acheteur »

- À l'inscription on choisit **Agriculteur** (vend) ou **Acheteur** (achète seulement). Technicien et Administrateur restent donnés par l'administrateur.
- **Acheteur** : voit le panier (icône en haut à droite), achète, consulte « Mes commandes » ; il n'a accès qu'au module Marketplace et ne peut pas vendre.
- **Agriculteur / Technicien / Administrateur** : vendent (« Vendre un produit », « Mes produits ») ; pas d'icône panier, pas d'achat.
- Un visiteur voit le panier et peut le remplir, mais doit se connecter avec un compte Acheteur pour valider.
- Base existante : exécuter `database/update-marketplace.sql` (ajoute le rôle `Acheteur`).

## Validation de la commande (livraison + e-mail)
`cart.php` → bouton « Valider la commande » → `cart-checkout.php` : formulaire de coordonnées (nom, e-mail, téléphone tunisien, gouvernorat, adresse, ville, code postal, note), validé en JavaScript (`validate.js`) et en PHP (`OrderController::validateDelivery`).
À la validation : une commande par produit (stock retiré dans une transaction), coordonnées enregistrées sur chaque commande (colonnes `ship_*` de `shop_order`, ajoutées automatiquement si la base est ancienne ; sinon `database/update-marketplace.sql`), puis e-mail de confirmation (`OrderController::sendConfirmation` → `sendMail`, même configuration que « mot de passe oublié » : `config.local.php`). Si l'envoi échoue, le message est gardé dans `storage/mails/`. Les coordonnées sont visibles dans le Back Office (Marketplace > Commandes).

## Version 41 : tout compte peut acheter
- Le panier et la commande sont ouverts à **tous** (visiteur, Acheteur, Agriculteur, Technicien, Administrateur) : un agriculteur vend ET achète. Seul l'achat de **son propre produit** reste refusé (`CartController::add`, `OrderController::placeOrder`). « Mes produits et commandes » montre ses ventes et ses achats.
- `database/seed-products-all-users.sql` : 2 produits pour chaque compte utilisateur (relançable sans doublon).
