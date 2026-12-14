<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Admin_Parcel_Status.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
$id = filter_input(INPUT_POST, 'bon_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
try {
    if (!$id) throw new DomainException('Bon de distribution invalide.');
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT b.*, l.nom_complet, l.telephone FROM bon_distribution b
        JOIN livreurs l ON l.id = b.livreur_id WHERE b.id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $manifest = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$manifest) throw new DomainException('Bon de distribution introuvable.');
    if ($manifest['statu'] === 'Enregistrer') {
        $pdo->commit();
        message('Le bon est déjà enregistré.', $Prev_Page, 'success');
    }
    if ($manifest['statu'] !== 'Brouillon') throw new DomainException('Ce bon ne peut plus être enregistré.');

    $stmt = $pdo->prepare('SELECT e.id, e.status_code, e.hub_id, (' . adminDispatchReadySql() . ') AS dispatch_ready
        FROM expeditions e LEFT JOIN hubs h ON h.id = e.hub_id WHERE e.bon_distribution_id = ? ORDER BY e.id FOR UPDATE');
    $stmt->execute([$id]);
    $parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$parcels) throw new DomainException('Le bon est vide. Ajoutez des colis avant de l’enregistrer.');

    $assign = $pdo->prepare("UPDATE expeditions SET statut = 'En Cours de Livraison', bon_distribution_ref = ?,
        livreur_id = ?, livreur_name = ?, livreur_phone = ?, is_encours = 1 WHERE id = ?");
    foreach ($parcels as $parcel) {
        if ($parcel['status_code'] === 'out_for_delivery') continue;
        if ((int) $parcel['hub_id'] !== (int) $manifest['hub_id'] || !$parcel['dispatch_ready']) {
            throw new DomainException('Un colis ne remplit plus les conditions de distribution.');
        }
        $assign->execute([$manifest['reference'], $manifest['livreur_id'], $manifest['nom_complet'], $manifest['telephone'], $parcel['id']]);
    }
    $count = adminRefreshDispatchManifest($pdo, $id);
    $pdo->prepare("UPDATE bon_distribution SET statu = 'Enregistrer', date_enregistrer = CURRENT_TIMESTAMP WHERE id = ?")
        ->execute([$id]);
    $pdo->commit();
    message("Le bon de distribution est enregistré ($count colis).", $Prev_Page, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    message(valimexSafeError($error), $Prev_Page, 'error');
}
