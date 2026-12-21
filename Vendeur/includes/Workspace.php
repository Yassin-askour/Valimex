<?php
require_once __DIR__ . '/Parcel_Categories.php';
$sellerRoute = pathinfo($_SERVER['SCRIPT_NAME'] ?? '', PATHINFO_FILENAME);
$sellerStatus = $_GET['statu'] ?? '';
$sellerStatus = is_string($sellerStatus) ? $sellerStatus : '';

$sellerPages = [
    'dashboard' => ['Tableau de bord'],
    'Nouvelle_Colis' => ['Ajouter un colis'],
    'List_Colis' => ['Liste des colis'],
    'Modifier_Colis' => ['Modifier le colis', 'List_Colis'],
    'Detail_Commande' => ['Détail du colis', 'List_Colis'],
    'Importer_Colis' => ['Importer des colis', 'Multi_Colis_List'],
    'Multi_Colis' => ['Créer un lot Excel', 'Multi_Colis_List'],
    'Multi_Colis_List' => ['Lots Excel'],
    'Modifier_Multi_Colis' => ['Modifier le lot Excel', 'Multi_Colis_List'],
    'Detail_Multi_Colis' => ['Détail du lot Excel', 'Multi_Colis_List'],
    'List_Ramassage' => ['Liste des ramassages'],
    'Nouvelle_Ramassage_Colis' => ['Demande de ramassage', 'List_Ramassage'],
    'Nouvelle_Ramassage_Stock' => ['Demander un ramassage de stock', 'List_Ramassage'],
    'Detail_Ramassage' => ['Détail du ramassage', 'List_Ramassage'],
    'List_Stock' => ['Liste des stocks'],
    'Nouveau_Stock' => ['Nouveau produit de stock', 'List_Stock'],
    'Demande_Paiement' => ['Demandes de paiement'],
    'Liste_Factures' => ['Liste des factures', 'Demande_Paiement'],
    'Colis_Livres_Facture' => ['Colis livrés facturés', 'Demande_Paiement'],
    'Colis_Livres_Non_Facture' => ['Colis livrés non facturés', 'Demande_Paiement'],
    'Documentation' => ['Documentation'],
    'Support' => ['Support'],
    'Parametre_Account' => ['Mon compte'],
    'Parametre_Paiement' => ['Paramètres de paiement', 'Parametre_Account'],
    'Parametre_Security' => ['Paramètres de sécurité', 'Parametre_Account'],
];

$sellerStatusTitles = [
    'List_Colis' => [
        'Brouillon' => 'Colis en brouillon',
        'En Attente' => 'Colis créés',
        'En Cours Livraison' => 'Colis en cours de livraison',
        'Livré' => 'Colis livrés',
        'Annulé' => 'Colis annulés',
        'Refusé' => 'Colis refusés',
        'Retour_Tout' => 'Tous les retours',
        'Retour Entrepot' => 'Retours reçus au dépôt',
        'Demande Retour' => 'Colis en attente de retour',
        'Retourné' => 'Colis retournés au vendeur',
        'Retourné En Stock' => 'Colis retournés en stock',
    ],
    'List_Ramassage' => [
        'En Attente Ramassage' => 'Ramassages en attente',
        'Ramassage En Cour' => 'Ramassages en cours',
        'Ramassé' => 'Ramassages effectués',
        'Entrepote' => 'Ramassages en entrepôt',
        'Annulé' => 'Ramassages annulés',
    ],
    'List_Stock' => [
        'En Attente' => 'Stocks en attente',
        'Valide' => 'Stocks validés',
        'Mort' => 'Stocks morts',
    ],
];

$sellerPage = $sellerPages[$sellerRoute] ?? ['Espace vendeur'];
$sellerPageTitle = $sellerStatusTitles[$sellerRoute][$sellerStatus] ?? $sellerPage[0];
if ($sellerRoute === 'Nouveau_Stock' && !empty($editing)) $sellerPageTitle = 'Modifier le produit de stock';
$sellerActiveParcelCategory = 'tous';
if ($sellerRoute === 'List_Colis') {
    [$parcelCategory, $parcelListStatus] = sellerParcelListSelection($_GET['categorie'] ?? null, $sellerStatus);
    $sellerActiveParcelCategory = $parcelCategory;
    if ($parcelCategory === 'tous' && $parcelListStatus !== '') {
        $sellerActiveParcelCategory = sellerParcelStatusCategory(parcelStatusCode($parcelListStatus), $parcelListStatus);
    }
    if ($parcelCategory !== 'tous' && $parcelListStatus === '') {
        $sellerPageTitle = sellerParcelCategories()[$parcelCategory][0];
    }
    if ($parcelListStatus !== '' && isset(parcelCatalog()['statuses'][$parcelListStatus])) {
        $sellerPageTitle = 'Colis · ' . parcelStatusView($parcelListStatus)['label'];
    }
}
$sellerParent = $sellerPage[1] ?? null;
$sellerEscape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

