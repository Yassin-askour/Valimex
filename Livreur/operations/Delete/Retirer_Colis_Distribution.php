<?php
require "../../Config/config.php";
require "../verify.php";

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'type'    => 'error',
        'message' => 'Méthode non autorisée.'
    ]);
    exit();
}

$bon_id = filter_input(INPUT_POST, 'bon_id', FILTER_VALIDATE_INT);
$codes  = $_POST['codes'] ?? [];

if (!$bon_id || !is_array($codes) || empty($codes)) {
    echo json_encode([
        'success' => false,
        'type'    => 'error',
        'message' => 'Données invalides.'
    ]);
    exit();
}

try {

    $pdo->beginTransaction();

    /**
     * Vérifier que le bon existe
     */
    $stmtBon = $pdo->prepare("
        SELECT hub_id
        FROM bon_distribution
        WHERE id = :id
        LIMIT 1
        FOR UPDATE
    ");

    $stmtBon->execute([
        ':id' => $bon_id
    ]);

    $hub_id = $stmtBon->fetchColumn();

    if (!$hub_id) {
        throw new Exception("Bon de distribution introuvable.");
    }

    /**
     * Construire les placeholders (?, ?, ?, ...)
     */
    $placeholders = implode(',', array_fill(0, count($codes), '?'));

    /**
     * Retirer les colis du bon
     */
    $sql = "
        UPDATE expeditions
        SET bon_distribution_id = NULL
        WHERE bon_distribution_id = ?
        AND tracking_code IN ($placeholders)
    ";

    $params = array_merge([$bon_id], $codes);

    $stmtUpdate = $pdo->prepare($sql);
    $stmtUpdate->execute($params);

    $removedCount = $stmtUpdate->rowCount();

    if ($removedCount <= 0) {
        throw new Exception("Aucun colis n'a été retiré.");
    }

    /**
     * Décrémenter le nombre de colis
     */
    $stmtNum = $pdo->prepare("
        UPDATE bon_distribution
        SET num_colis = GREATEST(COALESCE(num_colis,0) - :nb, 0)
        WHERE id = :id
    ");

    $stmtNum->execute([
        ':nb' => $removedCount,
        ':id' => $bon_id
    ]);

    if ($stmtNum->rowCount() !== 1) {
        throw new Exception("Impossible de mettre à jour le nombre de colis.");
    }

    /**
     * Recalcul des statistiques
     */
    $stmtScanned = $pdo->prepare("
        SELECT COUNT(*)
        FROM expeditions
        WHERE bon_distribution_id = ?
    ");

    $stmtScanned->execute([$bon_id]);
    $new_scanned_count = (int)$stmtScanned->fetchColumn();

    $stmtDispo = $pdo->prepare("
        SELECT COUNT(*)
        FROM expeditions
        WHERE is_archive = 0 AND hub_id = ?
        AND statut = 'Reçu Ville'
        AND bon_distribution_id IS NULL
    ");

    $stmtDispo->execute([$hub_id]);
    $new_dispo_count = (int)$stmtDispo->fetchColumn();

    $pdo->commit();

    echo json_encode([
        'success'            => true,
        'type'               => 'success',
        'message'            => $removedCount . ' colis retiré(s) avec succès.',
        'removed_count'      => $removedCount,
        'new_scanned_count'  => $new_scanned_count,
        'new_dispo_count'    => $new_dispo_count
    ]);

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Retirer_Colis_Distribution PDO : " . valimexSafeError($e));

    echo json_encode([
        'success' => false,
        'type'    => 'error',
        'message' => 'Une erreur de base de données est survenue.'
    ]);

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'success' => false,
        'type'    => 'error',
        'message' => valimexSafeError($e)
    ]);
}
