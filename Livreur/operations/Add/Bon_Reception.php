<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Parcel_Receipt.php';

$location = Livreur_URL_ . 'Ajouter_Bon_Reception';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $location);
    exit;
}
try {
    $reference = parcelReceiptCreate($pdo, valimexLocationId($_POST['hub_id'] ?? null), null, 'courier', null);
    message('Le bon de réception a été créé avec succès.', Livreur_URL_ . 'Reception?reference=' . rawurlencode($reference), 'success');
} catch (Throwable $error) {
    message(valimexSafeError($error), $location, 'error');
}
