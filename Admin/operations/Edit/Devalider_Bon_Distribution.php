<?php

declare(strict_types=1);
require "../../Config/config.php";
require "../verify.php";
valimexRequireFormToken('reopen-distribution');

/* ============================================================
   SECTION 1 — HELPER FUNCTIONS
   ============================================================ */

/**
 * Rolls back an active transaction (if any) and redirects with an error.
 */
function redirectWithError(PDO $pdo, string $message, string $redirect, bool $isTransactionActive = false): never
{
    if ($isTransactionActive && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    message($message, $redirect, "error");
    exit;
}

/* ============================================================
   SECTION 2 — MAIN DE-VALIDATION WORKFLOW
   ============================================================ */

try {
    /* --------------------------------------------------------
       2.1 — INPUT VALIDATION (ID du bon, pas la référence)
       -------------------------------------------------------- */
    $bonId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (empty($bonId) || $bonId < 1) {
        message("ID du bon de distribution manquant ou invalide.", $Prev_Page, "error");
        exit;
    }

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException("Connexion base de données non disponible.");
    }

    /* --------------------------------------------------------
       2.3 — BEGIN ATOMIC TRANSACTION
       -------------------------------------------------------- */
    $pdo->beginTransaction();
    $transactionActive = true;

    /* --------------------------------------------------------
       2.4 — LOCK & FETCH BON DISTRIBUTION PAR ID
       -------------------------------------------------------- */
    $stmtBon = $pdo->prepare("SELECT * FROM bon_distribution WHERE id = :id LIMIT 1 FOR UPDATE");
    $stmtBon->execute([':id' => $bonId]);
    $bonDistribution = $stmtBon->fetch(PDO::FETCH_ASSOC);

    if (!$bonDistribution) {
        redirectWithError($pdo, "Bon de distribution introuvable.", $Prev_Page, true);
    }

    // Le bon doit être Validé pour être dévalidé
    if ($bonDistribution['statu'] !== 'Validé') {
        redirectWithError(
            $pdo,
            "Ce bon n'est pas encore validé. Impossible de le dévalider.",
            $Prev_Page,
            true
        );
    }

    /* --------------------------------------------------------
       2.5 — RETRIEVE THE 3 GENERATED BON IDs + REFERENCE
       -------------------------------------------------------- */
    $reference      = $bonDistribution['reference'];
    $paiementId     = !empty($bonDistribution['paiement_id'])     ? (int) $bonDistribution['paiement_id']     : null;
    $retourId       = !empty($bonDistribution['retour_id'])       ? (int) $bonDistribution['retour_id']       : null;
    $verificationId = !empty($bonDistribution['verification_id']) ? (int) $bonDistribution['verification_id'] : null;

    /* --------------------------------------------------------
       2.6 — LOCK ALL ASSOCIATED EXPEDITIONS
       -------------------------------------------------------- */
    $stmtExpeditions = $pdo->prepare("
        SELECT id FROM expeditions 
        WHERE bon_distribution_ref = :reference 
        FOR UPDATE
    ");
    $stmtExpeditions->execute([':reference' => $reference]);

    /* --------------------------------------------------------
       2.7 — REMOVE BON REFERENCES FROM EXPEDITIONS
       -------------------------------------------------------- */
    $stmtClearExpeditions = $pdo->prepare("
        UPDATE expeditions
        SET bon_paiement_livreur_id  = NULL,
            bon_paiement_livreur_ref = NULL,
            bon_retour_livreur_id    = NULL,
            bon_retour_livreur_ref   = NULL,
            bon_verification_id      = NULL,
            bon_verification_ref     = NULL
        WHERE bon_distribution_ref = :reference
    ");
    $stmtClearExpeditions->execute([':reference' => $reference]);

    /* --------------------------------------------------------
       2.8 — DELETE THE 3 GENERATED BONS
       -------------------------------------------------------- */
    if ($paiementId !== null) {
        $stmtDelPaiement = $pdo->prepare("
            DELETE FROM bons_paiement_livreur WHERE id = :id
        ");
        $stmtDelPaiement->execute([':id' => $paiementId]);
    }

    if ($retourId !== null) {
        $stmtDelRetour = $pdo->prepare("
            DELETE FROM bons_retour_livreur WHERE id = :id
        ");
        $stmtDelRetour->execute([':id' => $retourId]);
    }

    if ($verificationId !== null) {
        $stmtDelVerification = $pdo->prepare("
            DELETE FROM bons_verification WHERE id = :id
        ");
        $stmtDelVerification->execute([':id' => $verificationId]);
    }

    /* --------------------------------------------------------
       2.9 — RESTORE BON DISTRIBUTION TO ORIGINAL STATE
       -------------------------------------------------------- */
    $stmtRestoreBon = $pdo->prepare("
        UPDATE bon_distribution
        SET statu                  = 'Enregistrer',
            paiement_id            = NULL,
            retour_id              = NULL,
            verification_id        = NULL,
            date_validation        = NULL,
            num_colis_livre        = 0,
            num_colis_annule       = 0,
            num_colis_refuse       = 0,
            num_colis_verification = 0
        WHERE id = :id
    ");
    $stmtRestoreBon->execute([':id' => $bonId]);

    /* --------------------------------------------------------
       2.10 — COMMIT TRANSACTION
       -------------------------------------------------------- */
    $pdo->commit();
    $transactionActive = false;

    message("Bon de distribution dévalidé avec succès. Les bons associés ont été supprimés.", $Prev_Page, "success");

} catch (PDOException $e) {
    /* --------------------------------------------------------
       SECTION 3 — ERROR HANDLING (DATABASE)
       -------------------------------------------------------- */
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    valimexSafeError($e);

    message("Erreur base de données lors de la dévalidation.", $Prev_Page, "error");
    exit;

} catch (Exception $e) {
    /* --------------------------------------------------------
       SECTION 4 — ERROR HANDLING (GENERAL)
       -------------------------------------------------------- */
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    valimexSafeError($e);

    message("Erreur lors de la dévalidation : " . valimexSafeError($e), $Prev_Page, "error");
    exit;
}
