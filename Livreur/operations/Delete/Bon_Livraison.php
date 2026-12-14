<?php
include "../../../Config/config.php";
include "../verify.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['Bon_Id'] ?? null;

    if ($id) {
        try {
            // 1️⃣ نجيبو الصف اللي بغينا نمسحو
            $sqlCheck = "SELECT bon_livraison_colis_list, num_colis FROM bon_sous_livreur
                WHERE id = :id AND responsable_id = :owner";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->bindParam(':id', $id, PDO::PARAM_INT);
            $stmtCheck->bindValue(':owner', $user_id, PDO::PARAM_INT);
            $stmtCheck->execute();
            $bon = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$bon) {
                message("ID de Bon invalide.", $Prev_Page, "error");
                exit;
            }

            // 2️⃣ نتحققو من الشرط
            $colisListEmpty = empty($bon['bon_livraison_colis_list']) || is_null($bon['bon_livraison_colis_list']);
            $numColisZero = (int)$bon['num_colis'] === 0;

            if (!$colisListEmpty || !$numColisZero) {
                message("Le bon doit être vide et ne contenir aucun colis pour pouvoir être supprimé.", $Prev_Page, "warning");
                exit;
            }

            // 3️⃣ إذا تحقق الشرط، نمسح البون
            $sqlDelete = "DELETE FROM bon_sous_livreur WHERE id = :id AND responsable_id = :owner
                AND num_colis = 0 AND COALESCE(bon_livraison_colis_list, '') = ''";
            $stmtDelete = $pdo->prepare($sqlDelete);
            $stmtDelete->bindParam(':id', $id, PDO::PARAM_INT);

            $stmtDelete->bindValue(':owner', $user_id, PDO::PARAM_INT);
            if ($stmtDelete->execute() && $stmtDelete->rowCount() === 1) {
                message("Bon Supprimée Avec Succès.", $Prev_Page, "success");
            } else {
                message("Échec de la Suppression du Bon.", $Prev_Page, "error");
            }

        } catch (PDOException $e) {
            message("La suppression du bon a échoué.", $Prev_Page, "error");
        }
    } else {
        message("ID de Bon invalide.", $Prev_Page, "error");
    }
} else {
    message("Requête non autorisée.", $Prev_Page, "error");
}
?>
