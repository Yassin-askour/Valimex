<?php
declare(strict_types=1);

set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode(['success' => false, 'type' => 'error', 'message' => "PHP Error [$errno]: $errstr"]);
    exit;
});

set_exception_handler(function ($e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'type' => 'error', 'message' => 'Exception: ' . valimexSafeError($e)]);
    exit;
});

header('Content-Type: application/json; charset=utf-8');

require "../../Config/config.php";
require '../verify.php';

try {
    $bonId     = isset($_POST['bon_id']) ? (int) $_POST['bon_id'] : 0;
    $trackings = isset($_POST['tracking_codes']) && is_array($_POST['tracking_codes']) ? $_POST['tracking_codes'] : [];

    if ($bonId <= 0 || empty($trackings)) {
        echo json_encode(['success' => false, 'type' => 'error', 'message' => 'Aucun colis sélectionné.']);
        exit;
    }

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException("Connexion base de données non disponible.");
    }

    $pdo->beginTransaction();

    // Lock bon
    $stmt = $pdo->prepare("SELECT * FROM bons_retour_livreur WHERE id = :id LIMIT 1 FOR UPDATE");
    $stmt->execute([':id' => $bonId]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bon) {
        throw new RuntimeException("Bon introuvable.");
    }
    if ($bon['statu'] !== 'Brouillon') {
        throw new RuntimeException("Bon verrouillé ({$bon['statu']}).");
    }

    $colisIds = json_decode($bon['colis_ids'] ?? '[]', true);
    if (!is_array($colisIds)) $colisIds = [];
    $colisIds = array_map('intval', $colisIds);

    $numAnnule = (int) $bon['num_annule'];
    $numRefuse = (int) $bon['num_refuse'];
    $numRetour = (int) $bon['num_retour'];

    // Bon vérification
    $stmt = $pdo->prepare("SELECT * FROM bons_verification WHERE bon_distribution_id = :bdid ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $stmt->execute([':bdid' => (int) $bon['bon_distribution_id']]);
    $bonVerif = $stmt->fetch(PDO::FETCH_ASSOC);

    $vIds = [];
    $addedToVerif = 0;
    if ($bonVerif) {
        $vIds = json_decode($bonVerif['colis_ids'] ?? '[]', true);
        if (!is_array($vIds)) $vIds = [];
        $vIds = array_map('intval', $vIds);
    }

    $successCount = 0;
    $warningCount = 0;
    $errorCount   = 0;

    foreach ($trackings as $tracking) {
        $tracking = trim((string) $tracking);
        if (empty($tracking)) continue;

        $stmt = $pdo->prepare("SELECT id, statut, bon_retour_livreur_id FROM expeditions WHERE tracking_code = :tracking LIMIT 1");
        $stmt->execute([':tracking' => $tracking]);
        $colis = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$colis) {
            $errorCount++;
            continue;
        }

        $colisId = (int) $colis['id'];

        if ((int) $colis['bon_retour_livreur_id'] !== $bonId) {
            $errorCount++;
            continue;
        }

        if (!in_array($colisId, $colisIds, true)) {
            $warningCount++;
            continue;
        }

        if ($colis['statut'] === 'Retour Entrepot') {
            $colisIds = array_values(array_diff($colisIds, [$colisId]));
            $warningCount++;
            continue;
        }

        // Traitement
        $colisIds = array_values(array_diff($colisIds, [$colisId]));
        $statut = strtolower((string) $colis['statut']);
        if (str_contains($statut, 'annul'))      $numAnnule = max(0, $numAnnule - 1);
        elseif (str_contains($statut, 'refus'))  $numRefuse = max(0, $numRefuse - 1);
        elseif (str_contains($statut, 'retour')) $numRetour = max(0, $numRetour - 1);

        // Update expedition
        $stmt = $pdo->prepare("
            UPDATE expeditions 
            SET old_statut = statut, statut = 'Retour Entrepot', livreur_id = NULL, livreur_name = NULL 
            WHERE id = :id
        ");
        $stmt->execute([':id' => $colisId]);

        // Ajout vérification
        if ($bonVerif && !in_array($colisId, $vIds, true)) {
            $vIds[] = $colisId;
            $addedToVerif++;
        }

        $successCount++;
    }

    // Dernier colis ?
    $isLastColis = (count($colisIds) === 0);
    $bonStatu    = $isLastColis ? 'Validé' : $bon['statu'];
    $dateValid   = $isLastColis ? date('Y-m-d H:i:s') : $bon['date_validation'];

    // Update bon retour
    $stmt = $pdo->prepare("
        UPDATE bons_retour_livreur 
        SET colis_ids = :colis_ids, num_colis = :num_colis, num_annule = :num_annule,
            num_refuse = :num_refuse, num_retour = :num_retour,
            statu = :statu, date_validation = :date_validation
        WHERE id = :id
    ");
    $stmt->execute([
        ':colis_ids'       => json_encode($colisIds),
        ':num_colis'       => count($colisIds),
        ':num_annule'      => $numAnnule,
        ':num_refuse'      => $numRefuse,
        ':num_retour'      => $numRetour,
        ':statu'           => $bonStatu,
        ':date_validation' => $dateValid,
        ':id'              => $bonId,
    ]);

    // Update bon vérification
    if ($bonVerif && $addedToVerif > 0) {
        $stmt = $pdo->prepare("
            UPDATE bons_verification 
            SET colis_ids = :colis_ids, num_colis = num_colis + :added 
            WHERE id = :id
        ");
        $stmt->execute([
            ':colis_ids' => json_encode($vIds),
            ':added'     => $addedToVerif,
            ':id'        => $bonVerif['id']
        ]);
    }

    $pdo->commit();

    $parts = [];
    if ($successCount > 0) $parts[] = "{$successCount} retiré(s)";
    if ($warningCount > 0) $parts[] = "{$warningCount} déjà retiré(s)";
    if ($errorCount > 0)   $parts[] = "{$errorCount} erreur(s)";

    $type = $errorCount > 0 ? ($successCount > 0 ? 'warning' : 'error') : 'success';
    $msg  = implode(' | ', $parts);

    if ($isLastColis && $successCount > 0) {
        $msg .= " | ✅ Bon validé automatiquement !";
    }

    echo json_encode([
        'success'    => $successCount > 0,
        'type'       => $type,
        'message'    => $msg,
        'bon_valide' => $isLastColis && $successCount > 0
    ]);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log("[Bulk_Retour] PDO: " . valimexSafeError($e));
    echo json_encode(['success' => false, 'type' => 'error', 'message' => 'Erreur base de données.']);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log("[Bulk_Retour] " . valimexSafeError($e));
    echo json_encode(['success' => false, 'type' => 'error', 'message' => valimexSafeError($e)]);
}