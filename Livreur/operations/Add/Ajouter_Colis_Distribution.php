<?php
include "../../Config/config.php";
include "../verify.php";

header('Content-Type: application/json');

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

// ===== JDID: N9raw l'array dyal codes =====
$codes = [];

if (isset($_POST['tracking_codes']) && is_array($_POST['tracking_codes'])) {
    $codes = array_map('trim', $_POST['tracking_codes']);
    $codes = array_filter($codes); // N7iydou li khawyin
} 
// Backward compatibility: ila jat tracking_code wahid (scanner / camera)
elseif (isset($_POST['tracking_code'])) {
    $code = trim($_POST['tracking_code']);
    if (!empty($code)) {
        $codes = [$code];
    }
}

if (!$bon_id || empty($codes)) {
    echo json_encode([
        'success' => false,
        'type'    => 'error',
        'message' => 'Données invalides.'
    ]);
    exit();
}

$ajoutes = 0;
$deja_presents = 0;
$introuvables = 0;
$erreurs = [];
$ids_ajoutes = [];

try {

    $pdo->beginTransaction();

    // Vérifier que le bon existe
    $stmtBon = $pdo->prepare("SELECT id, hub_id, reference
        FROM bon_distribution
        WHERE id = :id AND livreur_id = :livreur_id AND statu = 'Brouillon'
        LIMIT 1
        FOR UPDATE
    ");
    $stmtBon->execute([':id' => $bon_id, ':livreur_id' => $user_id]);
    $bon = $stmtBon->fetch(PDO::FETCH_ASSOC);

    if (!$bon) {
        throw new Exception("Bon de distribution introuvable.");
    }

    foreach ($codes as $tracking_code) {

        // Récupérer le colis + verrouillage
        $stmt = $pdo->prepare("SELECT e.*, EXISTS (
                SELECT 1 FROM bon_reception_colis m WHERE m.open_colis_id = e.id
            ) AS reception_open
            FROM expeditions e
            WHERE e.tracking_code = :code AND e.is_archive = 0
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute([':code' => $tracking_code]);
        $colis = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$colis) {
            $introuvables++;
            continue;
        }

        if ($colis['statut'] !== 'Reçu Ville' || $colis['reception_open']) {
            $erreurs[] = "$tracking_code : colis indisponible pour la distribution.";
            continue;
        }

        if (!empty($colis['bon_distribution_id'])) {

            if ((int)$colis['bon_distribution_id'] === (int)$bon_id) {
                $deja_presents++;
                continue;
            }

            $erreurs[] = "$tracking_code : déjà assigné à un autre bon.";
            continue;
        }

        // Vérifier que le colis appartient au même hub
        if ((int)$colis['hub_id'] !== (int)$bon['hub_id']) {
            $erreurs[] = "$tracking_code : ne correspond pas au hub de ce bon.";
            continue;
        }

        // Affecter le colis au bon
        $updateColis = $pdo->prepare("UPDATE expeditions
            SET bon_distribution_id = :bon_id, bon_distribution_ref = :reference
            WHERE id = :id
        ");
        $updateColis->execute([
            ':bon_id' => $bon_id,
            ':reference' => $bon['reference'],
            ':id'     => $colis['id']
        ]);

        if ($updateColis->rowCount() === 1) {
            $ajoutes++;
            $ids_ajoutes[] = $colis['id'];
        }
    }

    // Incrémenter le nombre de colis b ch7al zedna
    if ($ajoutes > 0) {
        $updateBon = $pdo->prepare("UPDATE bon_distribution
            SET num_colis = COALESCE(num_colis,0) + :ajoutes
            WHERE id = :id
        ");
        $updateBon->execute([
            ':ajoutes' => $ajoutes,
            ':id'      => $bon_id
        ]);
    }

    $pdo->commit();

    // N7sbo lcompteurs jdad
    $stmt_s = $pdo->prepare("SELECT COUNT(*) FROM expeditions WHERE bon_distribution_id = ?");
    $stmt_s->execute([$bon_id]);
    $new_scanned = $stmt_s->fetchColumn();

    $stmt_d = $pdo->prepare("
        SELECT COUNT(*) FROM expeditions 
        WHERE is_archive = 0 AND hub_id = ? AND statut = 'Reçu Ville'
        AND (bon_distribution_id IS NULL OR bon_distribution_id != ?)
        AND NOT EXISTS (SELECT 1 FROM bon_reception_colis m WHERE m.open_colis_id = expeditions.id)
    ");
    $stmt_d->execute([$bon['hub_id'], $bon_id]);
    $new_dispo = $stmt_d->fetchColumn();

    // Message
    $msg_parts = [];
    if ($ajoutes > 0)       $msg_parts[] = "$ajoutes ajouté(s)";
    if ($deja_presents > 0) $msg_parts[] = "$deja_presents déjà présent(s)";
    if ($introuvables > 0)  $msg_parts[] = "$introuvables introuvable(s)";
    if (!empty($erreurs))   $msg_parts[] = count($erreurs) . " erreur(s)";

    if (empty($msg_parts)) {
        $message = 'Aucune action effectuée.';
    } else {
        $message = implode(' | ', $msg_parts);
    }

    // Type dyal response
    if ($ajoutes > 0) {
        $type = 'success';
    } elseif ($deja_presents > 0) {
        $type = 'warning';
    } else {
        $type = 'error';
    }

    echo json_encode([
        'success'             => $ajoutes > 0,
        'type'                => $type,
        'message'             => $message,
        'new_scanned_count'   => (int)$new_scanned,
        'new_dispo_count'     => (int)$new_dispo,
        'ajoutes'             => $ajoutes,
        'deja_presents'       => $deja_presents,
        'introuvables'        => $introuvables,
        'erreurs_details'     => $erreurs
    ]);

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log(valimexSafeError($e));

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
