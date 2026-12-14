<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
header('Content-Type: application/json; charset=utf-8');

$code = $_POST['id'] ?? '';
if (!is_string($code) || $code === '') {
    echo json_encode(['error' => 'Code de suivi invalide.']);
    exit;
}
$stmt = $pdo->prepare('SELECT id, tracking_code, vendeur_id FROM expeditions WHERE tracking_code = ?');
$stmt->execute([$code]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$parcel) {
    $stmt = $pdo->prepare('SELECT id, colis_id, vendeur_id FROM colis WHERE colis_id = ?');
    $stmt->execute([$code]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($parcel) {
        $parcel['source'] = 'colis';
    }
}
if ($parcel) {
    $history = parcelTrackingTimeline($pdo, $parcel, true);
} else {
    $stmt = $pdo->prepare('SELECT * FROM historique WHERE code = ? ORDER BY creation_date DESC, id DESC');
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

