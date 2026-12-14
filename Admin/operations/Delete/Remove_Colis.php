<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Parcel_Receipt.php';

valimexRequireFormToken('remove-receipt-parcels');
session_write_close();
header('Content-Type: application/json; charset=utf-8');
$ids = $_POST['colis_ids'] ?? null;
if (!is_array($ids) || !$ids || count($ids) > 500) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Sélectionnez de 1 à 500 colis.']);
    exit;
}
try {
    $key = valimexPostText('request_key');
    if ($key !== '' && !preg_match('/^[a-f0-9]{32}$/D', $key)) {
        throw new DomainException('Cette tentative est invalide. Réessayez.');
    }
    $count = parcelReceiptRemove($pdo, valimexPostText('reference'), $ids, 'admin', $key ?: null);
    echo json_encode(['success' => true, 'removed' => $count]);
} catch (Throwable $error) {
    http_response_code($error instanceof DomainException ? 409 : 500);
    echo json_encode(['success' => false, 'message' => valimexSafeError($error)]);
}
