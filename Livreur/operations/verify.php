<?php
// 1. Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Sécurité : Vérifier uniquement si l'ID existe (plus de vérification de 'type')
if (!valimexHasRole('courier')) {
    header('Location: ' . Livreur_URL_ . 'Connecter');
    exit();
}

$user_id = $_SESSION['user_id'];
valimexRequirePortalRequest(Livreur_URL_);
parcelSetActor($pdo, 'courier', (int) $user_id);

// 3. Mise à jour de la dernière activité
try {
    $stmt = $pdo->prepare("UPDATE livreurs SET derniere_activite = NOW() WHERE id = ?");
    $stmt->execute([$user_id]);
} catch (PDOException $e) {
    // Ignorer silencieusement l'erreur
}

// 4. Variables de navigation
$lastSegment = basename(parse_url("http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], PHP_URL_PATH));
$Prev_Page = valimexPortalReturn(Livreur_URL_);

// 5. Fonction des messages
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
        'Relancer Vers Un Nouveau Client' => 'Relancer-Nouveau-Client'
    ];

$message = '';
$_classList = '';

// 7. Gestion des messages flash
foreach ($classList as $type => $class) {
    if (isset($_SESSION[$type])) {
        $message = htmlspecialchars($_SESSION[$type], ENT_QUOTES, 'UTF-8');
        $_classList = $class;
        unset($_SESSION[$type]);
        break;
    }
}
