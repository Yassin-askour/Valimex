# Gestion des utilisateurs VALIMEX

## Routes

- `/Admin/Utilisateurs` affiche le répertoire, la création, la modification, les permissions, les invitations et l’historique. Les actions utilisent des formulaires POST protégés par CSRF sur cette même route.
- `/Vendeur/Parametre_Account`, `/Livreur/Parametre_Account` et `/Admin/Parametre_Account` restent les pages personnelles. Elles utilisent l’identité de la session.
- Les liens d’accès utilisent `/Vendeur/Reset_Password`, `/Livreur/Reset_Password` ou `/Admin/Reset_Password`. Le code reste dans le fragment du lien jusqu’à son envoi au formulaire.

## Comptes et accès

| Type | Table | Autorisations attribuables |
| --- | --- | --- |
| Administrateur à accès limité | `users` avec `type = 'Admin'` | `parcels.read`, `parcels.create`, `pickups.read`, `locations.read`, `payments.read` |
| Vendeur | `vendeurs` | `parcels.read`, `parcels.create`, `parcels.edit`, `pickups.read`, `stock.read`, `stock.create`, `payments.read`, `help.read` |
| Livreur, ramasseur, sous-livreur | `livreurs` | `parcels.read`, `pickups.read`, `payments.read` |

L’accès personnel hérité comprend le tableau de bord, le compte et la déconnexion. Un compte créé depuis le répertoire obtient cet accès et les permissions choisies. La création ou la modification de colis nécessite aussi la consultation, et le dépôt de stock nécessite la consultation du stock. Le navigateur affiche ces dépendances et le serveur les vérifie.

Les administrateurs historiques authentifiés peuvent gérer les comptes. Cette capacité reste réservée aux administrateurs provisionnés avec la commande locale existante. Un administrateur créé depuis le répertoire reçoit des permissions individuelles et ne peut pas gérer d’autres utilisateurs, créer un administrateur à accès complet ni modifier son propre niveau d’accès. Le répertoire présente les administrateurs historiques en lecture seule. Les anciens types de `users` sans portail de connexion sont conservés en lecture seule. Aucun de ces anciens types n’était présent dans la base principale lors de la vérification.

Les vendeurs et livreurs historiques conservent leur accès de portail jusqu’à une conversion explicite depuis leur fiche. Les inscriptions publiques et les autres parcours historiques continuent de suivre leurs règles de rôle existantes. Les opérations héritées sans permission individuelle, notamment la validation et l’exécution des paiements, restent indisponibles aux comptes gérés. La consultation de paiements donne accès aux récapitulatifs, avec contrôle du vendeur ou du livreur pour leurs portails.

La vérification de session relit le rôle, le statut et la version d’accès dans la base. Pour un compte géré, elle contrôle la route PHP et la méthode HTTP avec le catalogue de `Config/Portal_Permissions.php`. Les routes sans autorisation explicite sont refusées. Le catalogue filtre aussi le menu et les raccourcis. Les listes gérées de colis, de ramassages et de paiements vérifient l’affectation ou l’appartenance dans leur requête. Les gestionnaires existants qui fournissent les opérations déléguées conservent leurs contrôles métier.

## Migration et mise en service

La migration `016_managed_account_access.sql` ajoute les colonnes d’accès aux trois tables de comptes, étend la table de réinitialisation existante et crée les tables de permissions et d’audit. Les clés étrangères se rattachent aux comptes existants. Les événements enregistrent l’administrateur, la date, le statut, le type et les changements de permissions pertinents. L’audit exclut les mots de passe, les codes de réinitialisation et les coordonnées personnelles.

La création et les permissions sont enregistrées dans une transaction. Une invitation de 30 minutes permet ensuite au destinataire de choisir un mot de passe. Si SMTP est indisponible, le compte est créé avec une invitation en attente. L’administrateur peut renvoyer le lien après configuration de la messagerie VALIMEX. La désactivation conserve le compte et ses références, et invalide les sessions existantes.

La migration est appliquée sur `valimex`. Le compte MariaDB de l’application dispose de `SELECT`, `INSERT` et `DELETE` sur les permissions individuelles et de `SELECT` et `INSERT` sur le journal. Les données de vérification sont dans `valimex_test_install`.

## Vérification sous XAMPP

- Création d’un vendeur, d’un livreur et d’un administrateur limité depuis le formulaire. Les invitations ont été reçues par le serveur SMTP de test. Le mot de passe a été configuré sur le portail associé, puis utilisé pour la connexion.
- Vérification des menus limités, des réponses de refus sur les URL et formulaires hors permissions, de la protection du compte administrateur historique et du contrôle d’appartenance d’un colis vendeur.
- Modification du profil et des permissions, affichage de leur aperçu, recherche, filtres et pagination. Contrôle des doublons d’e-mail et de téléphone, des permissions invalides et d’un formulaire sans jeton CSRF.
- Désactivation et réactivation dans les trois portails. Les connexions des comptes désactivés ont été refusées et le colis de test est resté associé au vendeur.
- Consultation des paiements avec affectation correcte et refus des écritures pour les trois comptes limités. Régression des pages personnelles et du changement de mot de passe sur les trois portails avec les accès historiques.
- Dimensions de 320 à 1440 pixels testées dans Chrome. La route principale renvoie à la connexion en l’absence de session.
- Sans serveur SMTP, une création de test a conservé le compte en attente et présenté l’action de renvoi. Aucun hôte SMTP n’a été identifié dans la configuration principale locale.

## Fichiers modifiés

- `Admin/Utilisateurs.php`, `Admin/includes/User_Management_View.php`, `Admin/Reset_Password.php`
- `Config/Managed_Accounts.php`, `Config/Portal_Permissions.php`, `Config/Managed_Portal_View.php`, `Config/Portal_Workspace.php`
- `Config/Auth.php`, `Config/Public_Auth.php`, `Config/Public_Account_Recovery.php`, `Config/Account.php`, `Config/Account_Page.php`
- `Cdn/assets/css/valimex-users.css`, `Cdn/assets/js/valimex-users.js`, `Landing_Assets/valimex-auth.php`
- `Admin/.htaccess`, `Admin/includes/Menu.php`, `Admin/includes/Navbar.php`, `Admin/dashboard.php`, `Admin/Liste_Colis.php`, `Admin/Liste_Colis2.php`, `Admin/Colis_Info.php`, `Admin/Liste_Bon_Ramassage.php`, `Admin/Hubs.php`
- `Admin/Ajouter_Colis.php`, `Admin/operations/Add/Colis.php`, `Admin/Liste_Bon_Paiement_Pour_Vendeur.php`, `Admin/Liste_Bon_Paiement_Pour_Livreur.php`
- `Admin/Vendeurs.php`, `Admin/Livreurs.php`, `Admin/operations/Get/vendeurs.php`, `Admin/operations/Edit/Livreur_Statut.php`, `Admin/operations/Edit/User_Statut.php`
- `Vendeur/.htaccess`, `Vendeur/includes/Menu.php`, `Vendeur/includes/Navbar.php`, `Vendeur/dashboard.php`, `Vendeur/List_Colis.php`, `Vendeur/Detail_Commande.php`, `Vendeur/Liste_Factures.php`, `Vendeur/Demande_Paiement.php`
- `Livreur/.htaccess`, `Livreur/includes/Menu.php`, `Livreur/dashboard.php`, `Livreur/Liste_Colis.php`, `Livreur/Detail_Commande.php`, `Livreur/Ramassage_Colis.php`, `Livreur/Bons_Paiement.php`
- `database/migrations/016_managed_account_access.sql`, `database/USER_MANAGEMENT.md`
