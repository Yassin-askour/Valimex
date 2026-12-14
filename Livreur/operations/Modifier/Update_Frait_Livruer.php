<?php
require "../../Config/config.php";
require '../verify.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['Colis_Id']) && !empty($_POST['tarif'])) {
        $Colis_Id = $_POST['Colis_Id'];   // array dyal les id
        $tarifs   = $_POST['tarif'];      // array dyal les frais

        foreach ($Colis_Id as $i => $id) {
            $frais = floatval(preg_replace('/[^0-9.]/', '', $tarifs[$i])); // نحيد Dh ونحول ل float

            $sql = "UPDATE colis SET frais_sous_livreur = :frais WHERE colis_id = :id AND livreur_id = :owner
                AND bon_livraison_sous_livreur IN (SELECT bon_livraison FROM bon_sous_livreur
                    WHERE responsable_id = :manifest_owner AND bon_payment_statu = 'Non Payé')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':frais' => $frais,
                ':id'    => $id,
                ':owner' => $user_id,
                ':manifest_owner' => $user_id,
            ]);
        }

        message("Les frais ont été mis à jour avec succès.", $Prev_Page, "success");
    } else {
        message("Erreur: Aucune donnée reçue.", $Prev_Page, "error");
    }
}
