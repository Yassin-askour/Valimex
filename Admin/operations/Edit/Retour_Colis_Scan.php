<?php
require "../../Config/config.php";
require "../verify.php";

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit();
}

$code_suivi    = trim($_POST['code_suivi'] ?? '');
$bon_id        = (int)($_POST['bon_id'] ?? 0);
$bon_reference = trim($_POST['bon_reference'] ?? '');

if ($code_suivi === '' || $bon_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    exit();
}

try {
    $pdo->beginTransaction();

    $receipt = $pdo->prepare('SELECT hub_id, hub_name FROM bons_retour_livreur WHERE id = ? FOR UPDATE');
    $receipt->execute([$bon_id]);
    $returnHub = $receipt->fetch(PDO::FETCH_ASSOC);
    if (!$returnHub) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Bon de retour introuvable.']);
        exit;
    }

    // Njibo lcolis
    $stmt = $pdo->prepare("SELECT id, status_code, bon_retour_livreur_id FROM expeditions WHERE tracking_code = :code FOR UPDATE");
    $stmt->execute([':code' => $code_suivi]);
    $colis = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$colis) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "Colis $code_suivi introuvable."]);
        exit();
    }

    // Wach lcolis daba f hadak lbon ?
    $stmt = $pdo->prepare("SELECT bon_retour_livreur_id FROM expeditions WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $colis['id']]);
    $colis_bon_id = (int)$stmt->fetchColumn();

    if ($colis_bon_id !== $bon_id) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "Ce colis n'est pas dans ce bon."]);
        exit();
    }

    if (!in_array($colis['status_code'], ['cancelled', 'refused'], true)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Ce colis est déjà retourné.']);
        exit();
    }

    // Marquer retourné
    $stmt = $pdo->prepare("UPDATE expeditions SET statut = 'Retour Entrepot', hub_id = :hub_id, hub_name = :hub_name,
        livreur_id = 0, livreur_name = NULL, livreur_phone = NULL WHERE id = :id");
    $stmt->execute([':id' => $colis['id'], ':hub_id' => $returnHub['hub_id'], ':hub_name' => $returnHub['hub_name']]);

    // Tash7i7 compteurs dyal lbon
    $stmt = $pdo->prepare("UPDATE bons_retour_livreur SET num_colis = GREATEST(num_colis - 1, 0) WHERE id = :id");
    $stmt->execute([':id' => $bon_id]);

    // Wach bqa chi colis ?
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM expeditions
        WHERE bon_retour_livreur_id = :bon_id AND status_code IN ('cancelled', 'refused')
    ");
    $stmt->execute([':bon_id' => $bon_id]);
    $restants = (int)$stmt->fetchColumn();

    $bon_cloture = false;
    if ($restants === 0) {
        // Tsb9a walou → tsad lbon
        $stmt = $pdo->prepare("
            UPDATE bons_retour_livreur
            SET statu = 'Validé', date_validation = NOW()
            WHERE id = :id AND statu != 'Validé'
        ");
        $stmt->execute([':id' => $bon_id]);
        $bon_cloture = true;
    }

    $pdo->commit();

    echo json_encode([
        'success'     => true,
        'colis_id'    => (int)$colis['id'],
        'bon_cloture' => $bon_cloture
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Erreur Retour Scan : " . valimexSafeError($e));
    echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
}
exit();
