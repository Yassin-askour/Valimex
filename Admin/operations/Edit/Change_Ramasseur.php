<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Admin_Parcel_Status.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$courierId = filter_input(INPUT_POST, 'livreur_id', FILTER_VALIDATE_INT);
if (!$id || !$courierId) {
    http_response_code(400);
    exit;
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT r.*, l.nom_complet AS pickup_courier
        FROM ramassage r JOIN livreurs l ON l.id = ? AND l.statut = 'Active'
        WHERE r.id = ? FOR UPDATE");
    $stmt->execute([$courierId, $id]);
    $pickup = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pickup) {
        $pdo->rollBack();
        http_response_code(409);
        exit;
    }
    adminAssignPickup($pdo, $pickup, $courierId, $pickup['pickup_courier']);
    $pdo->commit();
    http_response_code(200);
} catch (PDOException | DomainException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(409);
}

