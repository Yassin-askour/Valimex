<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Parcel_Actions.php';

header('Content-Type: application/json; charset=utf-8');
valimexRequireFormToken('admin-pickup-list');
try {
    parcelPickupChange($pdo, (int) ($_POST['id'] ?? 0), (string) ($_POST['statut'] ?? ''),
        parcelActionDate($_POST['Reporte_Date'] ?? null), trim((string) ($_POST['Commentaire'] ?? '')), 'admin');
    echo json_encode(['status' => 'success', 'message' => 'Statut du ramassage enregistré.']);
} catch (Throwable $error) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => $error instanceof DomainException
        ? $error->getMessage() : 'La transition de ramassage n’a pas pu être enregistrée.']);
}

