<?php
session_start();
if (!valimexHasRole('admin') || ($_SESSION['type'] ?? null) !== 'Admin') {
    header('Location: ' . Admin_URL_ . 'Connecter');
    exit;
} else {
    $user_id = $_SESSION['user_id'];
    valimexRequirePortalRequest(Admin_URL_);
    parcelSetActor($pdo, 'admin', (int) $user_id);
    $lastSegment = basename(parse_url("http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $Prev_Page = valimexPortalReturn(Admin_URL_);

    $CompanyName = 'Vitliv';
    function message($Message, $Location, $ErrorType) {
        $_SESSION[$ErrorType] = $Message;
        header("Location: $Location");
        exit();
    }
    $classList = [
        'error' => 'alert-danger',
        'success' => 'alert-success',
        'Enregistrer' => 'En-Attente',
        'Validé' => 'Livre',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
        // Document, pickup, batch and payment states. Shipment badges use Parcel_Status.php.
        'Brouillon' => 'Brouillon',
        'En Attente' => 'En-Attente',
        'Entrepote' => 'Entrepote',
        'Programmé' => 'Reporte',
        'Reporté' => 'Reporte',
        'Non Payé' => 'Refuse',
        'En Cours de Facturation' => 'warning',
        'En Cours de Paiement' => 'warning',
        'Facturé' => 'info',
        'Payé' => 'Livre',
        'Annulé' => 'Annule',
        'En Attente Ramassage' => 'En-Attente-Ramassage',
        'Ramassage Annulé' => 'Ramassage-Annule',
        'Ramassage Reporté' => 'Ramassage-Reporte',
        'Ramassé' => 'Ramasse',
        'Ramassage En Cour' => 'Ramassage-En-Cour',
        'En Modification' => 'En-Modification',
    ];
    if (empty($adminUsesPageFlash)) {
        foreach ($classList as $type => $class) {
            if (isset($_SESSION[$type])) {
                $message = htmlspecialchars($_SESSION[$type]);
                $_classList = $class;
                unset($_SESSION[$type]);
                break;
            }
        }
    }
}
