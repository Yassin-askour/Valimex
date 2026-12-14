<?php
require "../../Config/config.php";
require '../verify.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $bon_payment_ref = $_POST['bon_payment'] ?? null;
    if (!$bon_payment_ref) {
        message("Référence de bon invalide.", $Prev_Page, "error");
        exit;
    }

    // نجيب bon
    $sql = "SELECT id, bon_payment_colis_list, bon_livraison FROM bon WHERE bon_payment = :bon_payment AND bon_payment_statu = 'Non Payé' LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':bon_payment' => $bon_payment_ref]);

    $bonRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bonRow) {
        message("Aucun bon brouillon trouvé pour ce livreur avec cette référence.", $Prev_Page, "error");
        exit;
    }

    // نجيب IDs ديال الكولي
    $colis_ids = array_filter(array_map('trim', explode(',', $bonRow['bon_payment_colis_list'])));
    $placeholders = implode(',', array_fill(0, count($colis_ids), '?'));

    $pdo->beginTransaction();
    try {
        // نبدل حالة البون
        $updateBonSql = "UPDATE bon SET bon_payment_statu = 'Payé' WHERE bon_payment = :bon_payment";
        $updateBonStmt = $pdo->prepare($updateBonSql);
        $updateBonStmt->execute([':bon_payment' => $bon_payment_ref]);

        // نبدل الكولي
        if (!empty($colis_ids)) {
            $updateColisSql = "UPDATE colis SET livreur_id = 0, livreur_name = NULL, sous_livreur_id = 0, payment = 'En Cours de Facturation' WHERE id IN ($placeholders) AND bon_livraison IS NULL";
            $updateColisStmt = $pdo->prepare($updateColisSql);
            $updateColisStmt->execute($colis_ids);
        }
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
