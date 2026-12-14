<?php
require "../../Config/config.php";
require "../verify.php";

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit();
}

$colis_ids = $_POST['colis_ids'] ?? [];
$bon_id    = (int)($_POST['bon_id'] ?? 0);

if (!is_array($colis_ids) || empty($colis_ids) || $bon_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Sélection vide.']);
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT hub_id, hub_name FROM bons_retour_livreur WHERE id = ? FOR UPDATE');
    $stmt->execute([$bon_id]);
    $hub = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$hub) throw new DomainException('Bon de retour introuvable.');

    // Goli bach ma ydkhalchi chi id kharij lbon
    $placeholders = implode(',', array_fill(0, count($colis_ids), '?'));
    $stmt = $pdo->prepare("UPDATE expeditions SET statut = 'Retour Entrepot', hub_id = ?, hub_name = ?,
        livreur_id = 0, livreur_name = NULL, livreur_phone = NULL
        WHERE id IN ($placeholders) AND bon_retour_livreur_id = ? AND status_code IN ('cancelled', 'refused')");
    $params = array_merge([$hub['hub_id'], $hub['hub_name']], array_map('intval', $colis_ids), [$bon_id]);
    $stmt->execute($params);
    $retournes = $stmt->rowCount();

    if ($retournes > 0) {
        $stmt = $pdo->prepare("UPDATE bons_retour_livreur SET num_colis = GREATEST(num_colis - ?, 0) WHERE id = ?");
        $stmt->execute([$retournes, $bon_id]);
    }

    // Wach bqa chi haja ?
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM expeditions WHERE bon_retour_livreur_id = ? AND status_code IN ('cancelled', 'refused')");
    $stmt->execute([$bon_id]);
    $restants = (int)$stmt->fetchColumn();

    $bon_cloture = false;
    if ($restants === 0) {
        $stmt = $pdo->prepare("UPDATE bons_retour_livreur SET statu = 'Validé', date_validation = NOW() WHERE id = ? AND statu != 'Validé'");
        $stmt->execute([$bon_id]);
        $bon_cloture = true;
    }

    $pdo->commit();

    echo json_encode([
        'success'     => true,
        'retournes'   => $retournes,
        'bon_cloture' => $bon_cloture
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Erreur Retour Multiple : " . valimexSafeError($e));
    echo json_encode(['success' => false, 'message' => valimexSafeError($e)]);
}
exit();
