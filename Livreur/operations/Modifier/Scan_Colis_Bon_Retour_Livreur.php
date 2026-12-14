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
    $bonId    = isset($_POST['bon_id']) ? (int) $_POST['bon_id'] : 0;
    $tracking = isset($_POST['tracking_code']) ? trim((string) $_POST['tracking_code']) : '';

    if ($bonId <= 0 || $tracking === '') {
        echo json_encode(['success' => false, 'type' => 'error', 'message' => 'Données incomplètes.']);
        exit;
    }

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException("Connexion base de données non disponible.");
    }

    // 1. Chercher le colis par tracking
    $stmt = $pdo->prepare("SELECT id, statut, bon_retour_livreur_id FROM expeditions WHERE tracking_code = :tracking LIMIT 1");
    $stmt->execute([':tracking' => $tracking]);
    $colis = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$colis) {
        echo json_encode(['success' => false, 'type' => 'error', 'message' => "Colis {$tracking} introuvable."]);
        exit;
    }

    $colisId = (int) $colis['id'];

    // Vérifier qu'il appartient à CE bon de retour
    if ((int) $colis['bon_retour_livreur_id'] !== $bonId) {
        echo json_encode(['success' => false, 'type' => 'error', 'message' => "Colis {$tracking} n'appartient pas à ce bon."]);
        exit;
    }

    // 2. Transaction
    $pdo->beginTransaction();

    // Lock le bon
    $stmt = $pdo->prepare("SELECT * FROM bons_retour_livreur WHERE id = :id LIMIT 1 FOR UPDATE");
    $stmt->execute([':id' => $bonId]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bon) {
        throw new RuntimeException("Bon introuvable.");
    }
    if ($bon['statu'] !== 'Brouillon') {
        throw new RuntimeException("Bon verrouillé ({$bon['statu']}).");
    }

    // Parser JSON
    $colisIds = json_decode($bon['colis_ids'] ?? '[]', true);
    if (!is_array($colisIds)) $colisIds = [];
    $colisIds = array_map('intval', $colisIds);

    // Lock colis
    $stmt = $pdo->prepare("SELECT * FROM expeditions WHERE id = :id LIMIT 1 FOR UPDATE");
    $stmt->execute([':id' => $colisId]);
    $colisData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$colisData) {
        throw new RuntimeException("Colis introuvable.");
    }

    // ─── WARNING : déjà retiré du bon (scan 2ème fois) ───
    if (!in_array($colisId, $colisIds, true)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'type' => 'warning', 'message' => "Colis {$tracking} déjà retiré de ce bon."]);
        exit;
    }

    // ─── WARNING : statut déjà Retour Entrepot ───
    if ($colisData['statut'] === 'Retour Entrepot') {
        $newColisIds = array_values(array_diff($colisIds, [$colisId]));
        $stmt = $pdo->prepare("UPDATE bons_retour_livreur SET colis_ids = :colis_ids, num_colis = :num_colis WHERE id = :id");
        $stmt->execute([':colis_ids' => json_encode($newColisIds), ':num_colis' => count($newColisIds), ':id' => $bonId]);
        $pdo->commit();
        echo json_encode(['success' => false, 'type' => 'warning', 'message' => "Colis {$tracking} déjà en Retour Entrepot."]);
        exit;
    }

    // ─── SUCCESS : traitement ───
    $newColisIds = array_values(array_diff($colisIds, [$colisId]));
    $numAnnule = (int) $bon['num_annule'];
    $numRefuse = (int) $bon['num_refuse'];
    $numRetour = (int) $bon['num_retour'];
    $statut    = strtolower((string) $colisData['statut']);

    if (str_contains($statut, 'annul'))      $numAnnule = max(0, $numAnnule - 1);
    elseif (str_contains($statut, 'refus'))  $numRefuse = max(0, $numRefuse - 1);
    elseif (str_contains($statut, 'retour')) $numRetour = max(0, $numRetour - 1);

    // ─── Vérifier si c'est le DERNIER colis → Validation auto ───
    $isLastColis = (count($newColisIds) === 0);
    $bonStatu    = $isLastColis ? 'Validé' : $bon['statu'];
    $dateValid   = $isLastColis ? date('Y-m-d H:i:s') : $bon['date_validation'];

    $stmt = $pdo->prepare("
        UPDATE bons_retour_livreur 
        SET colis_ids      = :colis_ids,
            num_colis      = :num_colis,
            num_annule     = :num_annule,
            num_refuse     = :num_refuse,
            num_retour     = :num_retour,
            statu          = :statu,
            date_validation= :date_validation
        WHERE id = :id
    ");
    $stmt->execute([
        ':colis_ids'       => json_encode($newColisIds),
        ':num_colis'       => count($newColisIds),
        ':num_annule'      => $numAnnule,
        ':num_refuse'      => $numRefuse,
        ':num_retour'      => $numRetour,
        ':statu'           => $bonStatu,
        ':date_validation' => $dateValid,
        ':id'              => $bonId,
    ]);

    // Expedition : change statut, retire livreur
    $stmt = $pdo->prepare("
        UPDATE expeditions 
        SET old_statut   = statut,
            statut       = 'Retour Entrepot',
            livreur_id   = NULL,
            livreur_name = NULL
        WHERE id = :id
    ");
    $stmt->execute([':id' => $colisId]);

    // Transfert vers bon vérification (même distribution)
    $stmt = $pdo->prepare("
        SELECT * FROM bons_verification 
        WHERE bon_distribution_id = :bdid 
        ORDER BY id DESC 
        LIMIT 1 
        FOR UPDATE
    ");
    $stmt->execute([':bdid' => (int) $bon['bon_distribution_id']]);
    $bonVerif = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($bonVerif) {
        $vIds = json_decode($bonVerif['colis_ids'] ?? '[]', true);
        if (!is_array($vIds)) $vIds = [];
        $vIds = array_map('intval', $vIds);
        if (!in_array($colisId, $vIds, true)) {
            $vIds[] = $colisId;
            $stmt = $pdo->prepare("
                UPDATE bons_verification 
                SET colis_ids = :colis_ids, num_colis = num_colis + 1 
                WHERE id = :id
            ");
            $stmt->execute([':colis_ids' => json_encode($vIds), ':id' => $bonVerif['id']]);
        }
    }

    $pdo->commit();

    // Message selon le cas
    if ($isLastColis) {
        echo json_encode([
            'success'  => true,
            'type'     => 'success',
            'message'  => "✅ Dernier colis retiré. Bon validé automatiquement !",
            'tracking' => $tracking,
            'bon_valide' => true
        ]);
    } else {
        echo json_encode([
            'success'  => true,
            'type'     => 'success',
            'message'  => "Colis {$tracking} retiré. Reste : " . count($newColisIds) . " colis.",
            'tracking' => $tracking,
            'bon_valide' => false
        ]);
    }

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log("[Scan_Retour] PDO: " . valimexSafeError($e));
    echo json_encode(['success' => false, 'type' => 'error', 'message' => 'Erreur base de données.']);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log("[Scan_Retour] " . valimexSafeError($e));
    echo json_encode(['success' => false, 'type' => 'error', 'message' => valimexSafeError($e)]);
}