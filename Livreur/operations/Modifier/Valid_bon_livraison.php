<?php

declare(strict_types=1);
require "../../Config/config.php";
require "../verify.php";

/* ============================================================
   SECTION 1 — HELPER FUNCTIONS
   ============================================================ */

/**
 * Generates a unique, sequential reference for a Bon.
 *
 * Format:  PREFIX-YYYYMMDD-XXXX
 * Example: BPL-20260726-0001
 *
 * The function queries the target table for the highest reference matching
 * today's date prefix, locks the gap with FOR UPDATE, and increments
 * the sequence by one. This guarantees uniqueness even under concurrency.
 *
 * @param PDO    $pdo    Active database connection
 * @param string $prefix Reference prefix (e.g. 'BPL-', 'BRL-', 'BVF-')
 * @param string $table  Target table name
 *
 * @return string The generated unique reference
 * @throws Exception If the database query fails
 */
function generateUniqueReference(PDO $pdo, string $prefix, string $table): string
{
    $datePart = date('Ymd');
    $pattern  = $prefix . $datePart . '-%';

    $sql = "SELECT reference 
            FROM {$table} 
            WHERE reference LIKE :pattern 
            ORDER BY reference DESC 
            LIMIT 1 
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':pattern' => $pattern]);
    $lastReference = $stmt->fetchColumn();

    $nextSequence = 1;
    if ($lastReference !== false && preg_match('/-(\d{4})$/', $lastReference, $matches)) {
        $nextSequence = (int) $matches[1] + 1;
    }

    return sprintf('%s%s-%04d', $prefix, $datePart, $nextSequence);
}

/**
 * Rolls back an active transaction (if any) and redirects with an error.
 *
 * @param PDO    $pdo                 Database connection
 * @param string $message             User-facing error message
 * @param string $redirect            Target URL for redirection
 * @param bool   $isTransactionActive Whether a transaction is currently open
 *
 * @return never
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
   SECTION 2 — MAIN VALIDATION WORKFLOW
   ============================================================ */

try {
    /* --------------------------------------------------------
       2.1 — INPUT VALIDATION
       -------------------------------------------------------- */
    $reference = filter_input(INPUT_GET, 'reference', FILTER_SANITIZE_SPECIAL_CHARS)
        ?? filter_input(INPUT_POST, 'reference', FILTER_SANITIZE_SPECIAL_CHARS)
        ?? null;

    if (empty($reference)) {
        message("Référence du bon de distribution manquante.", $Prev_Page, "error");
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
       2.3 — LOCK & FETCH BON DISTRIBUTION
       -------------------------------------------------------- */
    $stmtBon = $pdo->prepare("SELECT *
        FROM bon_distribution
        WHERE reference = :reference
        LIMIT 1
        FOR UPDATE
    ");
    $stmtBon->execute([':reference' => $reference]);
    $bonDistribution = $stmtBon->fetch(PDO::FETCH_ASSOC);

    if (!$bonDistribution) {
        redirectWithError($pdo, "Bon de distribution introuvable.", $Prev_Page, true);
    }

    // Ownership check: the connected driver must own this Bon
    if ((int) $bonDistribution['livreur_id'] !== (int) $user_id) {
        redirectWithError($pdo, "Ce bon ne vous appartient pas.", $Prev_Page, true);
    }

    // Status check: already validated bons cannot be re-validated
    if ($bonDistribution['statu'] === 'Validé') {
        redirectWithError($pdo, "Ce bon a déjà été validé.", $Prev_Page, true);
    }

    /* --------------------------------------------------------
       2.4 — LOCK & FETCH ALL ASSOCIATED EXPEDITIONS
       -------------------------------------------------------- */
    $stmtExpeditions = $pdo->prepare("SELECT * FROM expeditions WHERE bon_distribution_ref = :reference FOR UPDATE");
    $stmtExpeditions->execute([':reference' => $reference]);
    $expeditions = $stmtExpeditions->fetchAll(PDO::FETCH_ASSOC);

    if (empty($expeditions)) {
        redirectWithError(
            $pdo,
            "Aucun colis trouvé pour ce bon de distribution.",
            $Prev_Page,
            true
        );
    }

    /* --------------------------------------------------------
       2.5 — CRITICAL CHECK: NO EXPEDITION MAY BE IN PROGRESS
       -------------------------------------------------------- */
    foreach ($expeditions as $expedition) {
        // Si is_encours = 0, aucun problème
        if ((int) $expedition['is_encours'] === 0) {
            continue;
        }

        $status = (string) $expedition['statut'];

        // Livré / Annulé / Refusé → ne bloquent jamais, même si is_encours=1
        if (in_array($status, ['Livré', 'Annulé', 'Refusé'], true)) {
            continue;
        }

        // Reporté → ne bloque pas
        if ($status === 'Reporté') {
            continue;
        }

        // Programmé avec date_livraison future → ne bloque pas
        if ($status === 'Programmé') {
            $dateLivraison = $expedition['date_livraison'] ?? null;
            if ($dateLivraison !== null) {
                $dl  = new DateTime($dateLivraison);
                $now = new DateTime('now');
                // Comparaison uniquement sur la date (sans heure)
                $dl->setTime(0, 0, 0);
                $now->setTime(0, 0, 0);
                if ($dl > $now) {
                    continue;
                }
            }
        }

        // Si on arrive ici : is_encours=1 ET le colis est réellement en cours
        redirectWithError(
            $pdo,
            "Impossible de valider ce bon.\n\nTous les colis doivent terminer leur traitement avant la validation.",
            $Prev_Page,
            true
        );
    }

    /* --------------------------------------------------------
       2.6 — CATEGORIZE PARCELS & COMPUTE METRICS
       -------------------------------------------------------- */

    // Container arrays for expedition IDs per category
    $paiementColisIds     = [];
    $retourColisIds       = [];
    $verificationColisIds = [];

    // Financial metrics for Bon Paiement Livreur
    $paiementMetrics = [
        'nbr_colis_livre' => 0,
        'montant_total'   => 0.0,
        'frais_livraison' => 0.0,
        'net_a_payer'     => 0.0,
    ];

    // Count metrics for Bon Retour Livreur
    $retourMetrics = [
        'num_annule' => 0,
        'num_refuse' => 0,
        'num_retour' => 0,
    ];

    // Count metrics for Bon Vérification (all start at zero)
    $verificationMetrics = [
        'num_reporte'    => 0,
        'num_pas_reponse' => 0,
        'num_injoignable' => 0,
        'num_hors_zone'  => 0,
        'num_rappel'     => 0,
        'num_autre'      => 0,
    ];

    foreach ($expeditions as $expedition) {
        $expeditionId = (int) $expedition['id'];
        $status       = (string) $expedition['statut'];

        switch ($status) {
            /* ---- Livré → Bon Paiement Livreur ---- */
            case 'Livré':
                $paiementColisIds[] = $expeditionId;
                $paiementMetrics['nbr_colis_livre']++;

                $prix         = (float) ($expedition['prix'] ?? 0.0);
                $fraisLivreur = (float) ($expedition['frais_livreur'] ?? 0.0);

                $paiementMetrics['montant_total']   += $prix;
                $paiementMetrics['frais_livraison'] += $fraisLivreur;
                $paiementMetrics['net_a_payer']     += ($prix - $fraisLivreur);
                break;

            /* ---- Annulé / Refusé → Bon Retour Livreur ---- */
            case 'Annulé':
            case 'Refusé':
                $retourColisIds[] = $expeditionId;
                $retourMetrics['num_retour']++;

                if ($status === 'Annulé') {
                    $retourMetrics['num_annule']++;
                } else {
                    $retourMetrics['num_refuse']++;
                }
                break;

            /* ---- EVERYTHING ELSE → Bon Vérification ----
               Future statuses are automatically routed here. */
            default:
                $verificationColisIds[] = $expeditionId;
                break;
        }
    }

    /* --------------------------------------------------------
       2.7 — GENERATE UNIQUE REFERENCES
       -------------------------------------------------------- */
    $refPaiement     = generateUniqueReference($pdo, 'BPL-', 'bons_paiement_livreur');
    $refRetour       = generateUniqueReference($pdo, 'BRL-', 'bons_retour_livreur');
    $refVerification = generateUniqueReference($pdo, 'BVF-', 'bons_verification');

    /* --------------------------------------------------------
       2.8 — CREATE BON PAIEMENT LIVREUR
       -------------------------------------------------------- */
    $stmtInsertPaiement = $pdo->prepare("INSERT INTO bons_paiement_livreur (
            reference,
            bon_distribution_id,
            hub_id,
            zone_id,
            livreur_id,
            hub_name,
            zone_name,
            livreur_name,
            colis_ids,
            nbr_colis_livre,
            montant_total,
            frais_livraison,
            net_a_payer,
            montant_paye,
            reste_a_payer,
            methode_paiement,
            recu_file,
            statut,
            date_creation,
            date_validation,
            date_paiement
        ) VALUES (
            :reference,
            :bon_distribution_id,
            :hub_id,
            :zone_id,
            :livreur_id,
            :hub_name,
            :zone_name,
            :livreur_name,
            :colis_ids,
            :nbr_colis_livre,
            :montant_total,
            :frais_livraison,
            :net_a_payer,
            :montant_paye,
            :reste_a_payer,
            :methode_paiement,
            :recu_file,
            :statut,
            NOW(),
            NULL,
            NULL
        )
    ");

    $stmtInsertPaiement->execute([
        ':reference'        => $refPaiement,
        ':bon_distribution_id' => $bonDistribution['id'],
        ':hub_id'           => $bonDistribution['hub_id'],
        ':zone_id'          => $bonDistribution['zone_id'],
        ':livreur_id'       => $bonDistribution['livreur_id'],
        ':hub_name'         => $bonDistribution['hub_name'],
        ':zone_name'        => $bonDistribution['zone_name'],
        ':livreur_name'     => $bonDistribution['livreur_name'],
        ':colis_ids'        => json_encode($paiementColisIds),
        ':nbr_colis_livre'  => $paiementMetrics['nbr_colis_livre'],
        ':montant_total'    => $paiementMetrics['montant_total'],
        ':frais_livraison'  => $paiementMetrics['frais_livraison'],
        ':net_a_payer'      => $paiementMetrics['net_a_payer'],
        ':montant_paye'     => 0.0,
        ':reste_a_payer'    => $paiementMetrics['net_a_payer'],
        ':methode_paiement' => null,
        ':recu_file'        => null,
        ':statut'           => 'Brouillon',
    ]);

    $paiementId = (int) $pdo->lastInsertId();

    /* --------------------------------------------------------
       2.9 — CREATE BON RETOUR LIVREUR
       -------------------------------------------------------- */
    $stmtInsertRetour = $pdo->prepare("INSERT INTO bons_retour_livreur (
            reference,
            bon_distribution_id,
            hub_id,
            hub_name,
            zone_id,
            zone_name,
            livreur_id,
            livreur_name,
            colis_ids,
            num_colis,
            num_annule,
            num_refuse,
            num_retour,
            statu,
            commentaire,
            date_creation,
            date_validation
        ) VALUES (
            :reference,
            :bon_distribution_id,
            :hub_id,
            :hub_name,
            :zone_id,
            :zone_name,
            :livreur_id,
            :livreur_name,
            :colis_ids,
            :num_colis,
            :num_annule,
            :num_refuse,
            :num_retour,
            :statu,
            :commentaire,
            NOW(),
            NULL
        )
    ");

    $stmtInsertRetour->execute([
        ':reference'          => $refRetour,
        ':bon_distribution_id' => $bonDistribution['id'],
        ':hub_id'             => $bonDistribution['hub_id'],
        ':hub_name'           => $bonDistribution['hub_name'],
        ':zone_id'            => $bonDistribution['zone_id'],
        ':zone_name'          => $bonDistribution['zone_name'],
        ':livreur_id'         => $bonDistribution['livreur_id'],
        ':livreur_name'       => $bonDistribution['livreur_name'],
        ':colis_ids'          => json_encode($retourColisIds),
        ':num_colis'          => count($retourColisIds),
        ':num_annule'         => $retourMetrics['num_annule'],
        ':num_refuse'         => $retourMetrics['num_refuse'],
        ':num_retour'         => $retourMetrics['num_retour'],
        ':statu'              => 'Brouillon',
        ':commentaire'        => null,
    ]);

    $retourId = (int) $pdo->lastInsertId();

    /* --------------------------------------------------------
       2.10 — CREATE BON VÉRIFICATION
       -------------------------------------------------------- */
    $stmtInsertVerification = $pdo->prepare("
        INSERT INTO bons_verification (
            reference,
            bon_distribution_id,
            hub_id,
            hub_name,
            zone_id,
            zone_name,
            livreur_id,
            livreur_name,
            colis_ids,
            num_colis,
            num_reporte,
            num_pas_reponse,
            num_injoignable,
            num_hors_zone,
            num_rappel,
            num_autre,
            statu,
            agent_verification_id,
            agent_verification_name,
            commentaire,
            date_creation,
            date_verification,
            date_validation
        ) VALUES (
            :reference,
            :bon_distribution_id,
            :hub_id,
            :hub_name,
            :zone_id,
            :zone_name,
            :livreur_id,
            :livreur_name,
            :colis_ids,
            :num_colis,
            :num_reporte,
            :num_pas_reponse,
            :num_injoignable,
            :num_hors_zone,
            :num_rappel,
            :num_autre,
            :statu,
            :agent_verification_id,
            :agent_verification_name,
            :commentaire,
            NOW(),
            NULL,
            NULL
        )
    ");

    $stmtInsertVerification->execute([
        ':reference'              => $refVerification,
        ':bon_distribution_id'    => $bonDistribution['id'],
        ':hub_id'                 => $bonDistribution['hub_id'],
        ':hub_name'               => $bonDistribution['hub_name'],
        ':zone_id'                => $bonDistribution['zone_id'],
        ':zone_name'              => $bonDistribution['zone_name'],
        ':livreur_id'             => $bonDistribution['livreur_id'],
        ':livreur_name'           => $bonDistribution['livreur_name'],
        ':colis_ids'              => json_encode($verificationColisIds),
        ':num_colis'              => count($verificationColisIds),
        ':num_reporte'            => $verificationMetrics['num_reporte'],
        ':num_pas_reponse'       => $verificationMetrics['num_pas_reponse'],
        ':num_injoignable'       => $verificationMetrics['num_injoignable'],
        ':num_hors_zone'         => $verificationMetrics['num_hors_zone'],
        ':num_rappel'            => $verificationMetrics['num_rappel'],
        ':num_autre'             => $verificationMetrics['num_autre'],
        ':statu'                 => 'Brouillon',
        ':agent_verification_id'  => null,
        ':agent_verification_name' => null,
        ':commentaire'            => null,
    ]);

    $verificationId = (int) $pdo->lastInsertId();

    /* --------------------------------------------------------
       2.11 — UPDATE EXPEDITIONS WITH NEW BON REFERENCES
       -------------------------------------------------------- */

    // 2.11.1 — Delivered parcels → Bon Paiement
    if (!empty($paiementColisIds)) {
        $placeholders = implode(',', array_fill(0, count($paiementColisIds), '?'));
        $stmtUpdPaiement = $pdo->prepare("
            UPDATE expeditions
            SET bon_paiement_livreur_id  = ?,
                bon_paiement_livreur_ref = ?
            WHERE id IN ({$placeholders})
        ");
        $stmtUpdPaiement->execute(
            array_merge([$paiementId, $refPaiement], $paiementColisIds)
        );
    }

    // 2.11.2 — Cancelled / Refused parcels → Bon Retour
    if (!empty($retourColisIds)) {
        $placeholders = implode(',', array_fill(0, count($retourColisIds), '?'));
        $stmtUpdRetour = $pdo->prepare("
            UPDATE expeditions
            SET bon_retour_livreur_id  = ?,
                bon_retour_livreur_ref = ?
            WHERE id IN ({$placeholders})
        ");
        $stmtUpdRetour->execute(
            array_merge([$retourId, $refRetour], $retourColisIds)
        );
    }

    // 2.11.3 — All other parcels → Bon Vérification
    if (!empty($verificationColisIds)) {
        $placeholders = implode(',', array_fill(0, count($verificationColisIds), '?'));
        $stmtUpdVerification = $pdo->prepare("
            UPDATE expeditions
            SET bon_verification_id  = ?,
                bon_verification_ref = ?
            WHERE id IN ({$placeholders})
        ");
        $stmtUpdVerification->execute(
            array_merge([$verificationId, $refVerification], $verificationColisIds)
        );
    }

    /* --------------------------------------------------------
       2.11.4 — RESET is_encours TO 0 FOR ALL PARCELS
       -------------------------------------------------------- */
    $allColisIds = array_merge($paiementColisIds, $retourColisIds, $verificationColisIds);
    if (!empty($allColisIds)) {
        $placeholders = implode(',', array_fill(0, count($allColisIds), '?'));
        $stmtResetEncours = $pdo->prepare("
            UPDATE expeditions
            SET is_encours = 0
            WHERE id IN ({$placeholders})
        ");
        $stmtResetEncours->execute($allColisIds);
    }

    /* --------------------------------------------------------
        2.12 — UPDATE BON DISTRIBUTION (FINAL STATE)
    -------------------------------------------------------- */
    $stmtUpdateBon = $pdo->prepare("UPDATE bon_distribution
        SET paiement_id            = :paiement_id,
            retour_id              = :retour_id,
            verification_id        = :verification_id,
            statu                  = :statu,
            date_validation        = NOW(),
            num_colis_livre        = :num_colis_livre,
            num_colis_annule       = :num_colis_annule,
            num_colis_refuse       = :num_colis_refuse,
            num_colis_verification = :num_colis_verification
        WHERE id = :id
    ");

    $stmtUpdateBon->execute([
        ':paiement_id'            => $paiementId,
        ':retour_id'              => $retourId,
        ':verification_id'        => $verificationId,
        ':statu'                  => 'Validé',
        ':num_colis_livre'        => $paiementMetrics['nbr_colis_livre'],
        ':num_colis_annule'       => $retourMetrics['num_annule'],
        ':num_colis_refuse'       => $retourMetrics['num_refuse'],
        ':num_colis_verification' => count($verificationColisIds),
        ':id'                     => $bonDistribution['id'],
    ]);

    /* --------------------------------------------------------
    2.13 — COMMIT TRANSACTION
       -------------------------------------------------------- */
    $pdo->commit();
    $transactionActive = false;

    message("Bon de distribution validé avec succès.", $Prev_Page, "success");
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