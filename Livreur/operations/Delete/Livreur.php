<?php
include "../../../Config/config.php";
include "../verify.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $Livreur_Id = $_POST['Livreur_Id'] ?? null;

    if ($Livreur_Id) {
        try {
            $sqlCheck = "SELECT id FROM users WHERE id = :id AND principal_compte_id = :principal_compte_id AND type = 'Sous_Livreur'";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([
                ':id' => $Livreur_Id,
                ':principal_compte_id' => $user_id
            ]);
            $Livreur = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($Livreur) {
                $sqlUpdateBon = "UPDATE bon_sous_livreur SET bon_livraison_statu = 'Brouillon' WHERE responsable_id = :responsable_id AND livreur_id = :livreur_id AND bon_livraison_statu = 'En Cours Livraison'";
                $stmtUpdateBon = $pdo->prepare($sqlUpdateBon);
                $stmtUpdateBon->execute([
                    ':responsable_id' => $user_id,
                    ':livreur_id' => $Livreur_Id
                ]);

                $sqlDelete = "DELETE FROM users WHERE id = :id";
                $stmtDelete = $pdo->prepare($sqlDelete);
                $stmtDelete->execute([':id' => $Livreur_Id]);

                message("Supprimé avec succès. Les bons en cours ont été mis à jour.", $Prev_Page, "success");
            } else {
                message("Ce sous-livreur n'existe pas ou n'appartient pas à votre compte.", $Prev_Page, "error");
            }
        } catch (PDOException $e) {
            message("Une erreur est survenue lors de la suppression : " . valimexSafeError($e), $Prev_Page, "error");
        }
    } else {
        message("Aucun sous-livreur sélectionné pour la suppression.", $Prev_Page, "warning");
    }
}
?>
