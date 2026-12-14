<?php
require "../../Config/config.php";
require '../verify.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['Archive_Colis_id'])) {
        $colis_id = $_POST['Archive_Colis_id'];

        // Mise à jour de l'état du colis en "archivé"
        $sql = "UPDATE colis SET archive = 1 WHERE colis_id = :colis_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':colis_id' => $colis_id]);

        message("Le colis a été archivé avec succès.", $Prev_Page, "success");
    } else {
        message("Erreur : aucune donnée valide reçue.", $Prev_Page, "error");
    }
}
