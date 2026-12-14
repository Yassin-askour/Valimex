<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

// تحقق من session
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// جلب عدد الكوليات الكاملة
$sql = "SELECT 
            COALESCE(SUM(num_colis), 0) as total_colis,
            COALESCE(SUM(num_colis_bon_payment), 0) as total_colis_livre,
            COALESCE(SUM(num_colis_bon_retour), 0) as total_colis_annule
        FROM bon
        WHERE livreur_id = :livreur_id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':livreur_id' => $user_id]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'total_colis'        => $result['total_colis'] ?? 0,
    'total_colis_livre'  => $result['total_colis_livre'] ?? 0,
    'total_colis_annule' => $result['total_colis_annule'] ?? 0,
]);
