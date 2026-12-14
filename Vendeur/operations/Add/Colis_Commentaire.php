<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../includes/Parcel_Record.php';
// ------------------- Nouveau Articles -------------------

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = new DateTime();
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    $creation_date_text = ucfirst($formatter->format($date));


    $colis_id = $_POST['colis_id'] ?? '';
    $commentaire = $_POST['commentaire'] ?? '';

    $colis = is_string($colis_id) ? findSellerParcel($pdo, $user_id, $colis_id) : null;
    if (!$colis || !is_string($commentaire) || trim($commentaire) === '' || mb_strlen($commentaire) > 2000) {
        message("Colis ou commentaire invalide.", $Prev_Page, "error");
    }

    $statu = $colis['statu'] ?? '';
    $payment = $colis['payment'] === 'Payé' ? 'Payé' : 'Non Payé';
    $action_par = "VitLiv Vendeur : " . $_SESSION["nom_store"];


    $sql = "INSERT INTO historique (code, vendeur_id, statu, payment, commentaire, action_par, date_text) 
    VALUES (:code, :vendeur_id, :statu, :payment, :commentaire, :action_par, :date_text)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':code', $colis_id);
    $stmt->bindParam(':vendeur_id', $user_id);
    $stmt->bindParam(':statu', $statu);
    $stmt->bindParam(':payment', $payment);
    $stmt->bindParam(':commentaire', $commentaire);
    $stmt->bindParam(':action_par', $action_par);
    $stmt->bindParam(':date_text', $creation_date_text);
    if ($stmt->execute()) {
        message("Données insérées avec succès", $Prev_Page, "success");
    } else {
        message("Erreur lors de l'insertion des données", $Prev_Page, "error");
    }
}
