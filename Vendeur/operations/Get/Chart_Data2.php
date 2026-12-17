<?php
require "../../Config/config.php";
require '../verify.php';

$days = isset($_GET['days']) ? intval($_GET['days']) : 7;
$startDate = date('Y-m-d H:i:s', strtotime("-$days days"));
$endDate = date('Y-m-d H:i:s');

// Livré
$queryLivre = $pdo->prepare("SELECT COUNT(*) FROM active_expeditions WHERE status_code = 'delivered'
    AND vendeur_id = :vendeur_id AND last_operation_date BETWEEN :start AND :end");
$queryLivre->execute([':vendeur_id' => $user_id, ':start' => $startDate, ':end' => $endDate]);
$totalLivre = (int)$queryLivre->fetchColumn();

// Annulé
$queryAnnule = $pdo->prepare("SELECT COUNT(*) FROM active_expeditions WHERE status_code = 'cancelled'
    AND vendeur_id = :vendeur_id AND last_operation_date BETWEEN :start AND :end");
$queryAnnule->execute([':vendeur_id' => $user_id, ':start' => $startDate, ':end' => $endDate]);
$totalAnnule = (int)$queryAnnule->fetchColumn();

// Refusé (تم تصحيح Refuse إلى Refusé)
$queryRefuse = $pdo->prepare("SELECT COUNT(*) FROM active_expeditions WHERE status_code = 'refused'
    AND vendeur_id = :vendeur_id AND last_operation_date BETWEEN :start AND :end");
$queryRefuse->execute([':vendeur_id' => $user_id, ':start' => $startDate, ':end' => $endDate]);

$queryReturned = $pdo->prepare("SELECT COUNT(*) FROM active_expeditions WHERE status_code = 'returned' AND vendeur_id = :vendeur_id AND last_operation_date >= :start AND last_operation_date <= :end");
$queryReturned->execute([':vendeur_id' => $user_id, ':start' => $startDate, ':end' => $endDate]);

$totalRefuse = (int)$queryRefuse->fetchColumn();

// JSON response
header('Content-Type: application/json');
echo json_encode([
    'total_livre' => $totalLivre,
    'total_annule' => $totalAnnule,
    'total_refuse' => $totalRefuse,
    'total_retour' => (int) $queryReturned->fetchColumn()
]);
?>