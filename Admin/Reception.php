<?php
if (!array_key_exists('reference', $_GET)) {
    require __DIR__ . '/Liste_Bon_Reception.php';
    return;
}

require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/../Config/Parcel_Receipt.php';

$reference = is_string($_GET['reference']) ? trim($_GET['reference']) : '';
try {
    $receipt = parcelReceipt($pdo, $reference, 'admin');
} catch (DomainException $error) {
    http_response_code(404);
    $receiptError = $error->getMessage();
    $receptionTitle = 'Bon de réception introuvable';
    $receptionView = __DIR__ . '/includes/Reception_Detail.php';
    require __DIR__ . '/includes/Reception_Layout.php';
    return;
}
$reference = $receipt['reference'];
$receiptUrl = Admin_URL_ . 'Reception?reference=' . rawurlencode($reference);
$receiptOpen = parcelReceiptOpen($receipt);
$deleted = (bool) $receipt['deleted_at'];

$fields = $pdo->prepare('SELECT h.nom AS hub_name, v.name AS city, z.name AS zone,
    COALESCE(u.name, l.nom_complet) AS creator, COALESCE(r.name, c.nom_complet) AS closer
    FROM bons_reception b LEFT JOIN hubs h ON h.id=b.hub_id
    LEFT JOIN zones z ON z.id=COALESCE(b.reception_zone_id,h.zone_id)
    LEFT JOIN villes v ON v.id=COALESCE(b.reception_city_id,h.ville_id)
    LEFT JOIN users u ON u.id=b.created_by LEFT JOIN livreurs l ON l.id=b.created_by_courier
    LEFT JOIN users r ON r.id=b.registered_by LEFT JOIN livreurs c ON c.id=b.registered_by_courier WHERE b.id=?');
$fields->execute([$receipt['id']]);
$receipt += $fields->fetch(PDO::FETCH_ASSOC);

if (($_GET['fragment'] ?? '') === 'history') {
    require __DIR__ . '/includes/Reception_History.php';
    return;
}
$members = $pdo->prepare('SELECT e.*, m.received_status FROM bon_reception_colis m
    JOIN active_expeditions e ON e.id=m.colis_id WHERE m.bon_reception_id=? ORDER BY m.id DESC');
$members->execute([$receipt['id']]);
$parcels = $members->fetchAll(PDO::FETCH_ASSOC);
$receptionTitle = 'Réception des colis';
$receptionView = __DIR__ . '/includes/Reception_Detail.php';
require __DIR__ . '/includes/Reception_Layout.php';
