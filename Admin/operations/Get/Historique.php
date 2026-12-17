<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
header('Content-Type: application/json; charset=utf-8');

$code = $_POST['id'] ?? '';
if (!is_string($code) || $code === '') {
    echo json_encode(['error' => 'Code de suivi invalide.']);
    exit;
}
$stmt = $pdo->prepare('SELECT id, tracking_code, vendeur_id FROM active_expeditions WHERE tracking_code = ?');
$stmt->execute([$code]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$parcel) {
    $stmt = $pdo->prepare('SELECT id, colis_id, vendeur_id FROM active_legacy_parcels WHERE colis_id = ?');
    $stmt->execute([$code]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($parcel) {
        $parcel['source'] = 'colis';
    }
}
if ($parcel) {
    $history = parcelTrackingTimeline($pdo, $parcel, true);
} else {
    $stmt = $pdo->prepare('SELECT h.* FROM historique h WHERE h.code = ?
        AND NOT EXISTS (SELECT 1 FROM expeditions e WHERE e.tracking_code = h.code AND e.is_archive <> 0)
        AND NOT EXISTS (SELECT 1 FROM colis c WHERE c.colis_id = h.code AND c.archive <> 0)
        ORDER BY h.creation_date DESC, h.id DESC');
    $stmt->execute([$code]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
foreach ($history as &$event) {
    $code = $event['status_code'] ?? $event['statu'];
    $state = parcelStatusView($code, $event['statu']);
    $event['status_code'] = $state['code'];
    $event['status_label'] = $state['label'];
    $event['status_style'] = $state['style'];
    $event['description'] ??= parcelEventDescription($event['statu'], '');
}
unset($event);
echo json_encode($history, JSON_INVALID_UTF8_SUBSTITUTE);

