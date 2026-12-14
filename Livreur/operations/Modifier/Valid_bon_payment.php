<?php
require "../../Config/config.php";
require '../verify.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $bon_payment_ref = $_POST['bon_payment'] ?? null;
    if (!$bon_payment_ref) {
        message("Référence de bon invalide.", $Prev_Page, "error");
        exit;
    }
    $sql = "SELECT id FROM bon_sous_livreur WHERE bon_payment = :bon_payment AND responsable_id = :livreur_id AND bon_payment_statu = 'Non Payé' LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':bon_payment' => $bon_payment_ref,
        ':livreur_id' => $user_id
    ]);

    $bonRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bonRow) {
        message("Aucun bon brouillon trouvé pour ce livreur avec cette référence.", $Prev_Page, "error");
        exit;
    }
    $pdo->beginTransaction();

    try {
        $updateBonSql = "UPDATE bon_sous_livreur SET bon_payment_statu = 'Payé'
            WHERE bon_payment = :bon_payment AND responsable_id = :owner AND bon_payment_statu = 'Non Payé'";
        $updateBonStmt = $pdo->prepare($updateBonSql);
        $updateBonStmt->execute([':bon_payment' => $bon_payment_ref, ':owner' => $user_id]);

        $pdo->commit();
        message("Bon et colis mis à jour avec succès.", $Prev_Page, "success");
    } catch (Exception $e) {
        $pdo->rollBack();
        message("Erreur lors de la mise à jour : " . valimexSafeError($e), $Prev_Page, "error");
        exit;
    }
} else {
    header("Location: ../dashboard");
    exit();
}
