<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Admin_Parcel_Status.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$manifestId = filter_input(INPUT_POST, 'bon_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$codes = $_POST['codes'] ?? [];
$codes = is_array($codes) ? array_values(array_unique(array_filter($codes, 'is_string'))) : [];
sort($codes);
try {
    if (!$manifestId || !$codes) throw new DomainException('Données invalides.');
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT hub_id, statu FROM bon_distribution WHERE id = ? FOR UPDATE');
    $stmt->execute([$manifestId]);
    $manifest = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$manifest || !in_array($manifest['statu'], ['Brouillon', 'Enregistrer'], true)) {
        throw new DomainException('Ce bon de distribution ne peut plus être modifié.');
    }
    $find = $pdo->prepare('SELECT id, status_code FROM expeditions WHERE bon_distribution_id = ? AND tracking_code = ? FOR UPDATE');
    $remove = $pdo->prepare("UPDATE expeditions SET bon_distribution_id = NULL, bon_distribution_ref = NULL,
        livreur_id = 0, livreur_name = NULL, livreur_phone = NULL, is_encours = 0,
        statut = IF(status_code = 'out_for_delivery', 'Reçu Ville', statut) WHERE id = ?");
    $removed = 0;
    foreach ($codes as $code) {
        $find->execute([$manifestId, $code]);
        $parcel = $find->fetch(PDO::FETCH_ASSOC);
        if (!$parcel) continue;
        if (!in_array($parcel['status_code'], ['at_hub', 'out_for_delivery'], true)) {
            throw new DomainException('Un colis a déjà quitté l’étape de distribution.');
        }
        $remove->execute([$parcel['id']]);
        ++$removed;
    }
    $scanned = adminRefreshDispatchManifest($pdo, $manifestId);
    $available = adminDispatchAvailability($pdo, (int) $manifest['hub_id']);
    $pdo->commit();

    echo json_encode(['success' => true, 'type' => 'success', 'message' => "$removed colis retiré(s).",
        'removed_count' => $removed, 'new_scanned_count' => $scanned, 'new_dispo_count' => $available]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'type' => 'error', 'message' => valimexSafeError($error)]);
}
