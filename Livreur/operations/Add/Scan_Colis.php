<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Parcel_Receipt.php';

header('Content-Type: application/json; charset=utf-8');
$reference = is_string($_POST['reference'] ?? null) ? trim($_POST['reference']) : '';
$tracking = is_string($_POST['code_suivi'] ?? null) ? trim($_POST['code_suivi']) : '';
try {
    echo json_encode(['success' => true, 'colis' => parcelReceiptScan($pdo, $reference, $tracking, 'courier')]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $error instanceof DomainException
        ? $error->getMessage() : 'La réception n’a pas pu être enregistrée.']);
}

