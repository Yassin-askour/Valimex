<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Parcel_Receipt.php';

$location = Admin_URL_ . 'Reception?ajouter=1';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $location);
    exit;
}
valimexRequireFormToken('create-receipt');
$zone = valimexLocationId($_POST['zone_id'] ?? null);
$hub = valimexLocationId($_POST['hub_id'] ?? null);
$key = valimexPostText('request_key');
$validKey = preg_match('/^[a-f0-9]{32}$/D', $key) === 1;
$field = null;

try {
    if (!$validKey) {
        throw new DomainException('Le formulaire a expiré. Vérifiez vos sélections et réessayez.');
    }

    $field = 'zone';
    if (!$zone) {
        throw new DomainException('Sélectionnez une zone de réception.');
    }
    $activeZone = $pdo->prepare("SELECT id FROM zones WHERE id = ? AND statu = 'Active'");
    $activeZone->execute([$zone]);
    if (!$activeZone->fetchColumn()) {
        throw new DomainException('Cette zone de réception n’est plus disponible. Choisissez une autre zone.');
    }

    $field = 'hub';
    if (!$hub) {
        throw new DomainException('Sélectionnez un hub de réception dans cette zone.');
    }
    // Creation rechecks the hub, city and zone under a lock before writing the bon and its audit events.
    $reference = parcelReceiptCreate($pdo, $hub, $zone, 'admin', $key);
    message('Bon de réception ouvert. Vous pouvez scanner les colis.', Admin_URL_ . 'Reception?reference=' . rawurlencode($reference), 'success');
} catch (DomainException $error) {
    $feedback = $error->getMessage();
} catch (Throwable $error) {
    $field = null;
    $feedback = 'Le bon n’a pas pu être créé. Réessayez ou contactez l’administrateur si le problème persiste.';
    $diagnostic = get_class($error) . ' in ' . basename($error->getFile()) . ':' . $error->getLine();
    if ($error instanceof PDOException) {
        $diagnostic .= sprintf(' (SQLSTATE %s, driver %d)', $error->errorInfo[0] ?? $error->getCode(), (int) ($error->errorInfo[1] ?? 0));
    }
    error_log('VALIMEX reception bon creation failed: ' . $diagnostic);
}

$_SESSION['receipt_create_feedback'] = [
    'message' => $feedback, 'field' => $field, 'zone' => $zone, 'hub' => $hub,
    'request' => $validKey ? $key : null,
];
header('Location: ' . $location, true, 303);
exit;
