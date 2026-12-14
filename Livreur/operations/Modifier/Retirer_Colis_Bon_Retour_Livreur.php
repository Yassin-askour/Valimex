<?php
declare(strict_types=1);
require "../../Config/config.php";
require "../verify.php";

/**
 * Retire un colis du bon de retour livreur.
 * - Supprime l'ID du JSON colis_ids
 * - Met à jour les compteurs
 * - Délie le colis du bon (bon_retour_livreur_id = NULL)
 * - Garde le statut actuel du colis
 * - Garde le livreur assigné
 * - Ajoute le colis au bon de vérification approprié
 */
function retirerColisDuBon(PDO $pdo, int $bonId, int $colisId): void
{
    // 1. Lock du bon retour
    $stmt = $pdo->prepare("SELECT * FROM bons_retour_livreur WHERE id = :id LIMIT 1 FOR UPDATE");
    $stmt->execute([':id' => $bonId]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bon) {
        throw new RuntimeException("Bon de retour introuvable.");
    }

    if ($bon['statu'] !== 'Brouillon') {
        throw new RuntimeException("Ce bon est verrouillé (statut : {$bon['statu']}).");
    }

    // 2. Lock du colis
    $stmt = $pdo->prepare("SELECT * FROM expeditions WHERE id = :id LIMIT 1 FOR UPDATE");
    $stmt->execute([':id' => $colisId]);
    $colis = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$colis) {
        throw new RuntimeException("Colis introuvable.");
    }

    // 3. Vérifier que le colis appartient bien à ce bon
    $colisIds = json_decode($bon['colis_ids'] ?? '[]', true);
    if (!is_array($colisIds)) $colisIds = [];
    $colisIds = array_map('intval', $colisIds);

    if (!in_array($colisId, $colisIds, true)) {
        throw new RuntimeException("Ce colis n'appartient pas à ce bon de retour.");
    }

    // 4. Retirer du JSON et recalculer compteurs
    $newColisIds = array_values(array_diff($colisIds, [$colisId]));
    $newNumColis = count($newColisIds);

    $numAnnule = (int) $bon['num_annule'];
    $numRefuse = (int) $bon['num_refuse'];
    $numRetour = (int) $bon['num_retour'];

    $statut = strtolower((string) $colis['statut']);
    if (str_contains($statut, 'annul')) {
        $numAnnule = max(0, $numAnnule - 1);
    } elseif (str_contains($statut, 'refus')) {
        $numRefuse = max(0, $numRefuse - 1);
    } elseif (str_contains($statut, 'retour')) {
        $numRetour = max(0, $numRetour - 1);
    }

    $stmt = $pdo->prepare("
        UPDATE bons_retour_livreur 
        SET colis_ids   = :colis_ids,
            num_colis   = :num_colis,
            num_annule  = :num_annule,
            num_refuse  = :num_refuse,
            num_retour  = :num_retour
        WHERE id = :id
    ");
    $stmt->execute([
        ':colis_ids'  => json_encode($newColisIds),
        ':num_colis'  => $newNumColis,
        ':num_annule' => $numAnnule,
        ':num_refuse' => $numRefuse,
        ':num_retour' => $numRetour,
        ':id'         => $bonId,
    ]);

    // 5. Expedition : retire lien bon retour SEULEMENT
    //    Statut + livreur restent inchangés
    $stmt = $pdo->prepare("
        UPDATE expeditions 
        SET bon_retour_livreur_id  = NULL,
            bon_retour_livreur_ref = NULL
        WHERE id = :id
    ");
    $stmt->execute([':id' => $colisId]);

    // 6. Trouver le bon de vérification approprié
    $bonVerif = null;
    $livreurId = (int) $bon['livreur_id'];
    $distId    = (int) $bon['bon_distribution_id'];

    // 6a. Même livreur + même distribution + statut Brouillon
    $stmt = $pdo->prepare("
        SELECT * FROM bons_verification 
        WHERE livreur_id = :livreur_id 
          AND bon_distribution_id = :bdid 
          AND statu = 'Brouillon'
        ORDER BY id DESC 
        LIMIT 1 
        FOR UPDATE
    ");
    $stmt->execute([':livreur_id' => $livreurId, ':bdid' => $distId]);
    $bonVerif = $stmt->fetch(PDO::FETCH_ASSOC);

    // 6b. Si pas trouvé → dernier bon de distribution du livreur (Brouillon ou Enregistrer)
    if (!$bonVerif) {
        $stmt = $pdo->prepare("
            SELECT * FROM bon_distribution
            WHERE livreur_id = :livreur_id 
              AND statu IN ('Brouillon', 'Enregistrer')
            ORDER BY id DESC 
            LIMIT 1 
            FOR UPDATE
        ");
        $stmt->execute([':livreur_id' => $livreurId]);
        $bonDist = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($bonDist) {
            $stmt = $pdo->prepare("
                SELECT * FROM bons_verification 
                WHERE bon_distribution_id = :bdid 
                ORDER BY id DESC 
                LIMIT 1 
                FOR UPDATE
            ");
            $stmt->execute([':bdid' => (int) $bonDist['id']]);
            $bonVerif = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    if (!$bonVerif) {
        throw new RuntimeException("Aucun bon de vérification disponible pour ce livreur.");
    }

    // 7. Ajouter le colis au bon de vérification trouvé
    $verifColisIds = json_decode($bonVerif['colis_ids'] ?? '[]', true);
    if (!is_array($verifColisIds)) $verifColisIds = [];
    $verifColisIds = array_map('intval', $verifColisIds);

    if (!in_array($colisId, $verifColisIds, true)) {
        $verifColisIds[] = $colisId;
        $stmt = $pdo->prepare("
            UPDATE bons_verification 
            SET colis_ids = :colis_ids,
                num_colis = num_colis + 1
            WHERE id = :id
        ");
        $stmt->execute([
            ':colis_ids' => json_encode($verifColisIds),
            ':id'        => $bonVerif['id'],
        ]);
    }
}

// ─── MAIN ───
try {
    $bonId   = isset($_POST['bon_id']) ? (int) $_POST['bon_id'] : 0;
    $colisId = isset($_POST['colis_id']) ? (int) $_POST['colis_id'] : 0;

    if ($bonId <= 0 || $colisId <= 0) {
        message("Données invalides.", "Details_Bon_Retour_Livreur?id={$bonId}", "error");
        exit;
    }

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException("Connexion base de données non disponible.");
    }

    $pdo->beginTransaction();
    retirerColisDuBon($pdo, $bonId, $colisId);
    $pdo->commit();

    message("Colis retiré du bon et transféré au bon de vérification.", "Details_Bon_Retour_Livreur?id={$bonId}", "success");

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log("[Retirer_Colis_Bon_Retour] PDO: " . valimexSafeError($e));
    message("Erreur base de données.", "Details_Bon_Retour_Livreur?id={$bonId}", "error");
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log("[Retirer_Colis_Bon_Retour] " . valimexSafeError($e));
    message(valimexSafeError($e), "Details_Bon_Retour_Livreur?id={$bonId}", "error");
}
