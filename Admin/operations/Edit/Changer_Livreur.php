<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$bonId = filter_input(INPUT_POST, 'bon_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$courierId = filter_input(INPUT_POST, 'nouveau_livreur_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
try {
    if (!$bonId || !$courierId) throw new DomainException('Veuillez sélectionner un livreur valide.');
    $pdo->beginTransaction();
    $find = $pdo->prepare('SELECT livreur_id, hub_id, zone_id, statu FROM bon_distribution WHERE id = ? FOR UPDATE');
    $find->execute([$bonId]);
    $manifest = $find->fetch(PDO::FETCH_ASSOC);
    if (!$manifest) throw new DomainException('Bon de distribution introuvable.');
    if ((int) $manifest['livreur_id'] === $courierId) {
        $pdo->commit();
        message('Le livreur est déjà affecté.', $Prev_Page, 'success');
    }
    if (!in_array($manifest['statu'], ['Brouillon','Enregistrer'], true)) {
        throw new DomainException('Ce bon de distribution ne peut plus être réaffecté.');
    }
    $find = $pdo->prepare("SELECT nom_complet, telephone FROM livreurs WHERE id = ? AND hub_id = ? AND zone_id = COALESCE(?, (SELECT zone_id FROM hubs WHERE id = ?)) AND statut = 'Active'");
    $find->execute([$courierId, $manifest['hub_id'], $manifest['zone_id'], $manifest['hub_id']]);
    $courier = $find->fetch(PDO::FETCH_ASSOC);
    if (!$courier) throw new DomainException('Ce livreur est indisponible pour le dépôt du bon.');

    $pdo->prepare("UPDATE expeditions SET livreur_id = ?, livreur_name = ?, livreur_phone = ?
        WHERE bon_distribution_id = ? AND livreur_id = ? AND status_code IN ('at_hub','out_for_delivery','delivery_issue','postponed')")
        ->execute([$courierId, $courier['nom_complet'], $courier['telephone'], $bonId, $manifest['livreur_id']]);
    $pdo->prepare('UPDATE bon_distribution SET livreur_id = ?, livreur_name = ? WHERE id = ?')
        ->execute([$courierId, $courier['nom_complet'], $bonId]);
    $pdo->commit();
    message('Livreur modifié avec succès.', $Prev_Page, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    message(valimexSafeError($error), $Prev_Page, 'error');
}
