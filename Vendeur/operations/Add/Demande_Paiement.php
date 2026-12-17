<?php

require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . Vendeur_URL_ . 'Demande_Paiement');
    exit;
}

try {
    $pdo->exec('SET SESSION group_concat_max_len = 16777215');
    $pdo->beginTransaction();

    // The payout header and the claimed parcels form one unit. A concurrent
    // request can only claim rows that have not been assigned to a payout.
    $reference = 'PAY-' . bin2hex(random_bytes(8));
    $insert = $pdo->prepare('INSERT INTO payment (reference, vendeur_id, vendeur_name) VALUES (?, ?, ?)');
    $insert->execute([$reference, $user_id, $nom_store]);
    $paymentId = (int) $pdo->lastInsertId();

    $claim = $pdo->prepare("UPDATE expeditions
        SET payment_demanded = 1, seller_payment_id = ?
        WHERE vendeur_id = ? AND statut_paiement = 'Facturé' AND statut = 'Livré'
          AND payment_demanded = 0 AND is_archive = 0
          AND NOT EXISTS (SELECT 1 FROM seller_demo_parcels d
              WHERE d.tracking_code = expeditions.tracking_code AND d.vendeur_id = expeditions.vendeur_id)");
    $claim->execute([$paymentId, $user_id]);
    if ($claim->rowCount() === 0) {
        $pdo->rollBack();
        message('Aucun colis trouvé avec les conditions spécifiées.', $Prev_Page, 'error');
    }

    // All arithmetic stays in MariaDB DECIMAL. Keep the existing CSV list
    // for documents that still read it, alongside the relational payout ID.
    $totals = $pdo->prepare("UPDATE payment AS p
        JOIN (
            SELECT COUNT(*) AS quantity, COALESCE(SUM(prix), 0) AS gross,
                   COALESCE(SUM(tarif), 0) AS fees,
                   GROUP_CONCAT(tracking_code ORDER BY id SEPARATOR ', ') AS parcels
            FROM expeditions WHERE seller_payment_id = ? AND vendeur_id = ?
        ) AS summary
        SET p.quantity = summary.quantity, p.prix_total = summary.gross,
            p.frait_total = summary.fees, p.revenu_total = summary.gross - summary.fees,
            p.colis_list = summary.parcels
        WHERE p.id = ?");
    $totals->execute([$paymentId, $user_id, $paymentId]);
    $pdo->commit();

    message('Paiement ajouté avec succès ✅.', $Prev_Page, 'success');
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('VALIMEX seller payout failed (' . $error->getCode() . ').');
    message("Erreur lors de l'ajout du paiement ❌.", $Prev_Page, 'error');
}
