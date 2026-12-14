<?php
require "../../Config/config.php";
require '../verify.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'] ?? null;
    $ville_name = $_POST['ville_name'] ?? null;
    $frais_livraison = $_POST['frais_livraison'] ?? 0;
    $frais_annulation = $_POST['frais_annulation'] ?? 0;
    $frais_refus = $_POST['frais_refus'] ?? 0;
    $delai_min = $_POST['delai_min'] ?? 12;
    $delai_max = $_POST['delai_max'] ?? 24;
    $stock_code = $_POST['stock_code'] ?? NULL;

    if ($id) {
        $sql = "UPDATE villes SET ville_name = :ville_name, frais_livraison = :frais_livraison, 
                frais_annulation = :frais_annulation, frais_refus = :frais_refus, delai_min = :delai_min, 
                delai_max = :delai_max, stock_code = :stock_code WHERE id = :id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':ville_name', $ville_name, PDO::PARAM_STR);
            $stmt->bindParam(':frais_livraison', $frais_livraison, PDO::PARAM_INT);
            $stmt->bindParam(':frais_annulation', $frais_annulation, PDO::PARAM_INT);
            $stmt->bindParam(':frais_refus', $frais_refus, PDO::PARAM_INT);
            $stmt->bindParam(':delai_min', $delai_min, PDO::PARAM_INT);
            $stmt->bindParam(':delai_max', $delai_max, PDO::PARAM_INT);
            $stmt->bindParam(':stock_code', $stock_code, PDO::PARAM_STR);
            if ($stmt->execute()) {
                message("Ville mise à jour avec succès.", $Prev_Page, "success");
            } else {
                message("Échec de la mise à jour de la Ville.", $Prev_Page, "error");
            }
        } catch (PDOException $e) {
            message("Erreur : " . valimexSafeError($e), $Prev_Page, "error");
        }
    } else {
        message("ID de Ville invalide.", $Prev_Page, "error");
    }
} else {
    message("Requête non autorisée.", $Prev_Page, "error");
}
?>
