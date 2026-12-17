<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Parcel_Record.php';
require __DIR__ . '/../../includes/Parcel_Categories.php';

header('Content-Type: application/json; charset=utf-8');
$code = $_POST['id'] ?? '';
$parcel = is_string($code) && $code !== '' ? findSellerParcel($pdo, $user_id, $code) : null;
if (!$parcel) {
    echo json_encode(['error' => 'Colis introuvable.']);
    exit;
}
$history = array_map(static function (array $event): array {
    return [
        'statu' => $event['statu'],
        'status_label' => parcelStatusView($event['status_code'], $event['statu'])['label'],
        'status_style' => parcelStatusStyle($event['status_code']),
        'status_icon' => sellerParcelStatusIcon($event['status_code'], $event['statu']),
        'date_text' => $event['date_text'], 'commentaire' => $event['description'],
        'location' => $event['location'], 'fille' => null, 'action_par' => $event['action_par'],
    ];
}, parcelTrackingTimeline($pdo, $parcel, includeArchiveEvents: true));
echo json_encode($history, JSON_INVALID_UTF8_SUBSTITUTE);

