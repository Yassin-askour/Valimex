<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

if (isset($_GET['hub_id'])) {
    $hub_id = intval($_GET['hub_id']);
    
    // Njbdo les livreurs li f had l'hub o li actifs
    $sql = "SELECT l.id, l.nom_complet FROM livreurs l JOIN hubs h ON h.id = l.hub_id AND h.zone_id = l.zone_id
        WHERE h.id = :hub_id AND l.statut = 'Active' ORDER BY l.nom_complet ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':hub_id' => $hub_id]);
    $livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($livreurs);
} else {
    echo json_encode([]);
}
?>