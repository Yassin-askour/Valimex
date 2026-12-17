<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
header('Content-Type: application/json; charset=utf-8');

$code = $_POST['id'] ?? '';
if (!is_string($code) || $code === '') {
    echo json_encode(['error' => 'Code de suivi invalide.']);
    exit;
}
$stmt = $pdo->prepare('SELECT id, tracking_code, vendeur_id FROM active_expeditions WHERE tracking_code = ? AND livreur_id = ?');
$stmt->execute([$code, $user_id]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$parcel) {
    $stmt = $pdo->prepare('SELECT id, colis_id, vendeur_id FROM active_legacy_parcels WHERE colis_id = ? AND livreur_id = ?');
    $stmt->execute([$code, $user_id]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($parcel) {
        $parcel['source'] = 'colis';
    }
}
if ($parcel) {
    $history = parcelTrackingTimeline($pdo, $parcel, true);
} else {
    $stmt = $pdo->prepare('SELECT h.* FROM historique h JOIN ramassage r ON r.ramassage_id = h.code
        WHERE h.code = ? AND r.livreur_id = ? ORDER BY h.creation_date DESC, h.id DESC');
    $stmt->execute([$code, $user_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
foreach ($history as &$event) {
    $code = $event['status_code'] ?? $event['statu'];
    $event['status_label'] = parcelStatusView($code, $event['statu'])['label'];
    $event['status_style'] = parcelStatusStyle($code);
}
unset($event);
echo json_encode($history, JSON_INVALID_UTF8_SUBSTITUTE);

