<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Parcel_Receipt.php';

valimexRequireFormToken('scan-receipt');
session_write_close();
header('Content-Type: application/json; charset=utf-8');

try {
    $key = valimexPostText('request_key');
    if (!preg_match('/^[a-f0-9]{32}$/D', $key)) {
        throw new DomainException('Cette tentative est invalide. Réessayez.');
    }
    $parcel = parcelReceiptScan($pdo, valimexPostText('reference'), valimexPostText('code_suivi'), 'admin', $key);
    echo json_encode(['success' => true, 'outcome' => 'added', 'colis' => $parcel], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    if (!($error instanceof DomainException)) http_response_code(500);
    echo json_encode(['success' => false, 'outcome' => $error instanceof ParcelReceiptScanError ? $error->outcome : 'error',
        'message' => valimexSafeError($error)]);
}
