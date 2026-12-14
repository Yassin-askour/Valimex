<?php

declare(strict_types=1);
require "../../Config/config.php";
require "../verify.php";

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
   SECTION 2 — MAIN VALIDATION WORKFLOW (BON RETOUR LIVREUR)
   ============================================================ */

try {
    /* --------------------------------------------------------
       2.1 — INPUT VALIDATION
       -------------------------------------------------------- */
    $bonId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
        ?? filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT)
        ?? null;

    if (empty($bonId) || $bonId < 1) {
        message("ID du bon de retour manquant ou invalide.", $Prev_Page, "error");
        exit;
    }

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException("Connexion base de données non disponible.");
    }

    /* --------------------------------------------------------
       2.2 — BEGIN ATOMIC TRANSACTION
       -------------------------------------------------------- */
    $pdo->beginTransaction();
    $transactionActive = true;

    /* --------------------------------------------------------
       2.3 — LOCK & FETCH BON RETOUR
       -------------------------------------------------------- */
    $stmtBon = $pdo->prepare("
        SELECT *
        FROM bons_retour_livreur
        WHERE id = :id
        LIMIT 1
        FOR UPDATE
    ");
    $stmtBon->execute([':id' => $bonId]);
    $bonRetour = $stmtBon->fetch(PDO::FETCH_ASSOC);

    if (!$bonRetour) {
        redirectWithError($pdo, "Bon de retour introuvable.", $Prev_Page, true);
    }

    // Ownership check: the connected user must own this Bon
    // if ((int) $bonRetour['livreur_id'] !== (int) $user_id) {
    //     redirectWithError($pdo, "Ce bon ne vous appartient pas.", $Prev_Page, true);
    // }

    // Status check: must be Brouillon
    if ($bonRetour['statu'] !== 'Brouillon') {
        redirectWithError($pdo, "Ce bon a déjà été validé.", $Prev_Page, true);
    }

    /* --------------------------------------------------------
       2.4 — PARSE COLIS IDS FROM JSON
       -------------------------------------------------------- */
    $colisIds = json_decode($colisIdsJson = ($bonRetour['colis_ids'] ?? '[]'), true);

    if (!is_array($colisIds) || empty($colisIds)) {
        redirectWithError($pdo, "Aucun colis trouvé dans ce bon de retour.", $Prev_Page, true);
    }

    // Sanitize to integers
    $colisIds = array_map('intval', $colisIds);
    $colisIds = array_values(array_filter($colisIds, fn($id) => $id > 0));

    if (empty($colisIds)) {
        redirectWithError($pdo, "Liste de colis invalide.", $Prev_Page, true);
    }

    /* --------------------------------------------------------
       2.5 — LOCK ASSOCIATED EXPEDITIONS
       -------------------------------------------------------- */
    $placeholders = implode(',', array_fill(0, count($colisIds), '?'));
    $stmtLock = $pdo->prepare("
        SELECT id FROM expeditions
        WHERE id IN ({$placeholders}) AND bon_retour_livreur_id = ? AND status_code IN ('cancelled','refused')
        FOR UPDATE
    ");
    $scope = [...$colisIds, $bonId];
    $stmtLock->execute($scope);
    if (count($stmtLock->fetchAll(PDO::FETCH_COLUMN)) !== count($colisIds)) {
        redirectWithError($pdo, 'Un colis ne peut plus être reçu sur ce bon de retour.', $Prev_Page, true);
    }

    /* --------------------------------------------------------
       2.6 — UPDATE EXPEDITIONS → Retour Entrepot
       -------------------------------------------------------- */
    $stmtUpdExp = $pdo->prepare("
        UPDATE expeditions
        SET statut       = 'Retour Entrepot',
            livreur_id   = NULL,
            livreur_name = NULL
        WHERE id IN ({$placeholders}) AND bon_retour_livreur_id = ? AND status_code IN ('cancelled','refused')
    ");
    $stmtUpdExp->execute($scope);

    /* --------------------------------------------------------
       2.7 — UPDATE BON RETOUR → Validé
       -------------------------------------------------------- */
    $stmtUpdBon = $pdo->prepare("
        UPDATE bons_retour_livreur
        SET statu           = 'Validé',
            date_validation = NOW()
        WHERE id = :id
    ");
    $stmtUpdBon->execute([':id' => $bonId]);

    /* --------------------------------------------------------
       2.8 — COMMIT TRANSACTION
       -------------------------------------------------------- */
    $pdo->commit();
    $transactionActive = false;

    message("Bon de retour validé avec succès. Les colis sont en retour entrepôt.", $Prev_Page, "success");
} catch (PDOException $e) {
    /* --------------------------------------------------------
       SECTION 3 — ERROR HANDLING (DATABASE)
       -------------------------------------------------------- */
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    valimexSafeError($e);

    message("Erreur base de données lors de la validation.", $Prev_Page, "error");
    exit;
} catch (Exception $e) {
    /* --------------------------------------------------------
       SECTION 4 — ERROR HANDLING (GENERAL)
       -------------------------------------------------------- */
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    valimexSafeError($e);

    message("Erreur lors de la validation : " . valimexSafeError($e), $Prev_Page, "error");
    exit;
}
