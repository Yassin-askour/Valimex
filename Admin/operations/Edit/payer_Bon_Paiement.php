<?php

require "../../Config/config.php";
require '../verify.php';
valimexRequireFormToken('settle-seller-payment');

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    message("L'identifiant du paiement est invalide.", $Prev_Page, "error");
}

try {

    $pdo->beginTransaction();

    /*
     * Vérifier que le paiement existe
     * et récupérer ses informations
     */
    $stmt = $pdo->prepare("SELECT id, statu, vendeur_id FROM payment WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);

    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        $pdo->rollBack();
        message("Le paiement demandé n'existe pas.", $Prev_Page, "error");
    }

    /*
     * Vérifier si le paiement est déjà payé
     */
    if ($payment['statu'] === 'Payé') {
        $pdo->rollBack();
        message("Ce paiement a déjà été marqué comme payé.", $Prev_Page, "error");
    }

    /*
     * Marquer le paiement comme payé
     */
    $updPayment = $pdo->prepare("UPDATE payment SET statu = 'Payé', date_paiement = NOW() WHERE id = ?");

    $updPayment->execute([$id]);

    /*
     * Marquer les expéditions liées à ce paiement comme payées
     */
    $updExpeditions = $pdo->prepare("UPDATE expeditions SET statut_paiement = 'Payé' WHERE seller_payment_id = ? AND vendeur_id = ?");

    $updExpeditions->execute([$id, $payment['vendeur_id']]);

    /*
     * Valider toutes les modifications
     */
    $pdo->commit();

    message("Le paiement a été marqué comme payé et les expéditions associées ont été mises à jour.",
        $Prev_Page,
        "success"
    );

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    message("Une erreur est survenue lors du traitement du paiement.",
        $Prev_Page,
        "error"
    );
}

header('Location: ' . Admin_URL_ . 'Liste_Bon_Paiement_Pour_Vendeur');
exit;
