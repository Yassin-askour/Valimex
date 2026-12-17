<?php
require "../../Config/config.php";
require '../verify.php';

header("Content-Type: application/json");

// if (isset($_GET["bon_livraison"])) {
    // $bon_livraison = $_GET["bon_livraison"];

    // $query = "SELECT * FROM bon WHERE bon_livraison = :bon_livraison AND bon_livraison_statu = 'Brouillon'";
    // $stmt = $pdo->prepare($query);
    // $stmt->execute(['bon_livraison' => $bon_livraison]);
    // $Bon = $stmt->fetch(PDO::FETCH_ASSOC);


    $query = "SELECT * FROM active_legacy_parcels WHERE livreur_id = 0 AND bon_livraison IS NULL AND status_code NOT IN ('delivered','cancelled','refused','returned','return_requested','returned_to_stock','return_received')";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    foreach ($Colis as &$parcel) $parcel['main_status'] = parcelStatusView($parcel['status_code'], $parcel['statu']);
    unset($parcel);
    echo json_encode($Colis, JSON_INVALID_UTF8_SUBSTITUTE);
// } else {
    // echo json_encode(["error" => "ColisIds parameter is missing"]);
// }
?>
