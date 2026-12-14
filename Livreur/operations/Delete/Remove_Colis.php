<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Parcel_Receipt.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_array($_POST['colis_ids'] ?? null)
    || count($_POST['colis_ids']) > 500 || valimexPostText('reference') === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes ou invalides.']);
    exit;
}
try {
    $count = parcelReceiptRemove($pdo, valimexPostText('reference'), $_POST['colis_ids'], 'courier');
    echo json_encode(['success' => true, 'removed' => $count]);
} catch (DomainException $error) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => $error->getMessage()]);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Le retrait du colis a échoué.']);
}

