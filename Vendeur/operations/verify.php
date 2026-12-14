<?php
require_once __DIR__ . '/../../Config/Vendor_View.php';

if (!empty($_COOKIE[VALIMEX_VENDOR_VIEW_COOKIE]) && session_status() === PHP_SESSION_NONE) {
    valimexVendorViewStartSession();
    $vendorView = valimexVendorViewRestore($pdo);
    if (!$vendorView) {
        valimexVendorViewEnd($pdo);
        valimexVendorViewClearSession();
        valimexVendorViewFinish();
    }
    $GLOBALS['valimex_vendor_view'] = $vendorView;
    $GLOBALS['valimex_access_managed']['seller'] = (bool) $vendorView['managed_access'];
    $_SESSION['user_id'] = (int) $vendorView['seller_id'];
    foreach (['nom_store', 'nom_complet', 'ville', 'code_vendeur', 'email', 'telephone', 'image_profil'] as $field) {
        $_SESSION[$field] = $vendorView[$field] ?? '';
    }
    $script = valimexCurrentScript();
    $route = substr($script, 8);
    $permissionRoute = strcasecmp($route, 'operations/Get/Impersonation_File.php') === 0
        ? valimexVendorViewFilePermission($_GET['kind'] ?? null) : $route;
    if (strncasecmp($script, 'Vendeur/', 8) !== 0 || strcasecmp($route, '200.php') === 0 || $permissionRoute === null
        || !valimexCanRoute('seller', $permissionRoute, $_SERVER['REQUEST_METHOD'])) {
        valimexDenyAccess();
    }
    valimexRequirePortalRequest(Vendeur_URL_);
    valimexVendorViewAuthorizeRequest($pdo, $vendorView, $route);
    $pdo->prepare('SET @vendor_view_admin_id = ?')->execute([(int) $vendorView['admin_id']]);
} elseif (session_status() === PHP_SESSION_NONE) {
    if (isset($_SERVER['HTTP_X_VALIMEX_VENDOR_VIEW']) || isset($_POST['_vendor_view'])) valimexDenyAccess();
    session_start();
}

// 1. Vérification simple : Est-ce qu'il est connecté ?
if (!valimexVendorViewing() && !valimexHasRole('seller')) {
    header('Location: ' . Vendeur_URL_ . 'Connecter');
    exit;
}

// 2. Variables globales faciles d'accès pour les pages
$user_id = $_SESSION['user_id'];
valimexRequirePortalRequest(Vendeur_URL_);
parcelSetActor($pdo, 'seller', (int) $user_id);
$nom_store = $_SESSION['nom_store'];
$code_vendeur = $_SESSION['code_vendeur'];

// 3. Optionnel : Vérification de la sécurité de l'IP ou User Agent
if (!valimexVendorViewing() && !isset($_SESSION['user_agent'])) {
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
}

if (!valimexVendorViewing() && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
    session_destroy();
    header('Location: ' . Vendeur_URL_ . 'Connecter');
    exit;
}
$Prev_Page = valimexPortalReturn(Vendeur_URL_);
// Mola7ada: L'fonction 'message' khassha tkoun f fichier functions.php
if (!function_exists('message')) {
    function message($Message, $Location, $ErrorType)
    {
        $_SESSION[$ErrorType] = $Message;
        header("Location: $Location");
        exit();
    }
}
    $classList = [
        'error' => 'alert-danger',
        'success' => 'alert-success',
        'Enregistrer' => 'En-Attente',
        'Validé' => 'Livre',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
        // ==============================
        'Brouillon' => 'Brouillon',
        'En Attente' => 'En-Attente',
        'Entrepote' => 'Entrepote',
        'Injoiniable' => 'Injoiniable',
        'A Préparé' => 'A-Prepare',
        'Retour Entrepot' => 'Retour-Entrepot',
        'En Cours de Livraison' => 'En-Cours-Livraison',
        'Programmé' => 'Reporte',
        'Reporté' => 'Reporte',
        'Refusé' => 'Refuse',
        'Non Payé' => 'Refuse',
        'Payé' => 'Livre',
        'Demande Retour' => 'Demande-Retour',
        'Retourné' => 'Retourne',
        'Pas De Répons 1' => 'Pas-De-Repons-1',
        'Pas De Répons 2' => 'Pas-De-Repons-2',
        'Annulé' => 'Annule',
        'Livré' => 'Livre',
        'En Attente Ramassage' => 'En-Attente-Ramassage',
        'Ramassage Annulé' => 'Ramassage-Annule',
        'Ramassage Reporté' => 'Ramassage-Reporte',
        'Ramassé' => 'Ramasse',
        'Relancer' => 'Relancer',
        'Traitement Suivi' => 'Traitement-Suivi',
        'Ramassage En Cour' => 'Ramassage-En-Cour',
        'En Modification' => 'En-Modification',
        'Retourné En Stock' => 'Retourne-En-Stock',
        'Boîte vocale' => 'Boite-Vocale',
        'Preparation Retour Pour Client' => 'Refuse',
        'En Voyage' => 'En-Voyage',
        'Reçu Ville' => 'Recu-Ville',
        'Reçu Hub' => 'Recu-Hub',
        'Relancer Vers Un Nouveau Client' => 'Relancer-Nouveau-Client',
        'Reimburse' => 'Reimburse',
        'Intéressé' => 'interesse'
    ];
foreach ($classList as $type => $class) {
    if (isset($_SESSION[$type])) {
        $message = htmlspecialchars($_SESSION[$type]);
        $_classList = $class;
        unset($_SESSION[$type]);
        break;
    }
}
