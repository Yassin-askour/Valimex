<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$sql = "SELECT COUNT(*) as total_colis,
            SUM(CASE WHEN status_code = 'delivered' THEN 1 ELSE 0 END) as total_livre,
            SUM(CASE WHEN status_code IN ('cancelled','refused') THEN 1 ELSE 0 END) as total_annule,
            SUM(CASE WHEN status_code = 'delivered' THEN frais_livreur ELSE 0 END) as total_revenu FROM active_legacy_parcels";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'total_colis'  => $result['total_colis'] ?? 0,
    'total_livre'  => $result['total_livre'] ?? 0,
    'total_annule' => $result['total_annule'] ?? 0,
    'total_revenu' => $result['total_revenu'] ?? 0,
]);
