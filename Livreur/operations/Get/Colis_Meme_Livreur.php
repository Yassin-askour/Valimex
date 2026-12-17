<?php
require "../../Config/config.php";
require '../verify.php';

header("Content-Type: application/json");

if (isset($_GET["bon_livraison"])) {
    $bon_livraison = $_GET["bon_livraison"];

    $query = "SELECT * FROM bon WHERE bon_livraison = :bon_livraison AND bon_livraison_statu = 'Brouillon'";
    $stmt = $pdo->prepare($query);
    $stmt->execute(['bon_livraison' => $bon_livraison]);
    $Bon = $stmt->fetch(PDO::FETCH_ASSOC);


    $query = "SELECT * FROM active_legacy_parcels WHERE livreur_id = :livreur_id AND bon_livraison_sous_livreur IS NULL";
    $stmt = $pdo->prepare($query);
    $stmt->execute(['livreur_id' => $user_id]);
    $Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
echo json_encode($Colis);
} else {
    echo json_encode(["error" => "ColisIds parameter is missing"]);
}
?>
