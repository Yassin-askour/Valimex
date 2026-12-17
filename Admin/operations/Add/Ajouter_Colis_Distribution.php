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
$codes = $_POST['tracking_codes'] ?? [$_POST['tracking_code'] ?? ''];
$codes = is_array($codes) ? array_values(array_unique(array_filter(array_map(
    static fn ($code): string => is_string($code) ? trim($code) : '', $codes)))) : [];
sort($codes);
try {
    if (!$manifestId || !$codes) {
        throw new DomainException('Données invalides.');
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT b.*, l.nom_complet, l.telephone
        FROM bon_distribution b JOIN livreurs l ON l.id = b.livreur_id WHERE b.id = ? FOR UPDATE');
    $stmt->execute([$manifestId]);
    $manifest = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$manifest || $manifest['statu'] !== 'Brouillon') {
        throw new DomainException('Ce bon de distribution ne peut plus recevoir de colis.');
    }

    $lookup = $pdo->prepare('SELECT e.id, e.bon_distribution_id, e.livreur_id, e.hub_id,
        (' . adminDispatchReadySql() . ') AS dispatch_ready
        FROM expeditions e LEFT JOIN hubs h ON h.id = e.hub_id WHERE e.tracking_code = ? AND e.is_archive = 0 FOR UPDATE');
    $assign = $pdo->prepare("UPDATE expeditions SET bon_distribution_id = ?, bon_distribution_ref = ?,
        livreur_id = ?, livreur_name = ?, livreur_phone = ?, is_encours = 1, is_new = 1,
        statut = 'En Cours de Livraison' WHERE id = ?");
    $added = $present = 0;
    foreach ($codes as $code) {
        $lookup->execute([$code]);
        $parcel = $lookup->fetch(PDO::FETCH_ASSOC);
        if ($parcel && (int) $parcel['bon_distribution_id'] === $manifestId) {
            ++$present;
            continue;
        }
        if (!$parcel || (int) $parcel['hub_id'] !== (int) $manifest['hub_id']
            || !$parcel['dispatch_ready'] || $parcel['bon_distribution_id'] || (int) $parcel['livreur_id'] > 0) {
            throw new DomainException('Un colis sélectionné est indisponible pour la distribution de ce dépôt.');
        }
        $assign->execute([$manifestId, $manifest['reference'], $manifest['livreur_id'], $manifest['nom_complet'],
            $manifest['telephone'], $parcel['id']]);
        ++$added;
    }
    $scanned = adminRefreshDispatchManifest($pdo, $manifestId);
    $available = adminDispatchAvailability($pdo, (int) $manifest['hub_id']);
    $pdo->commit();

    echo json_encode([
        'success' => true, 'type' => $added ? 'success' : 'warning',
        'message' => "$added ajouté(s) · $present déjà présent(s)",
        'new_scanned_count' => $scanned, 'new_dispo_count' => $available,
        'ajoutes' => $added, 'deja_presents' => $present,
    ]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'type' => 'error', 'message' => valimexSafeError($error)]);
}
