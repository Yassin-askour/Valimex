<?php

function adminDispatchReadySql(): string
{
    return "e.is_archive = 0 AND e.status_code = 'at_hub' AND (e.ville_livraison_id = h.ville_id
        OR (COALESCE(e.ville_livraison_id, 0) = 0 AND e.statut = 'Reçu Ville'))
        AND NOT EXISTS (SELECT 1 FROM bon_reception_colis reception_claim WHERE reception_claim.open_colis_id = e.id)";
}

function adminDispatchAvailability(PDO $pdo, int $hubId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM expeditions e JOIN hubs h ON h.id = e.hub_id
        WHERE e.hub_id = ? AND e.bon_distribution_id IS NULL AND COALESCE(e.livreur_id, 0) = 0 AND ' . adminDispatchReadySql());
    $stmt->execute([$hubId]);
    return (int) $stmt->fetchColumn();
}

function adminRefreshDispatchManifest(PDO $pdo, int $manifestId): int
{
    $stmt = $pdo->prepare('SELECT id FROM expeditions WHERE bon_distribution_id = ? ORDER BY id FOR UPDATE');
    $stmt->execute([$manifestId]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $pdo->prepare('UPDATE bon_distribution SET num_colis = ?, colis_ids = ? WHERE id = ?')
        ->execute([count($ids), json_encode($ids), $manifestId]);
    return count($ids);
}

function adminAssignPickup(PDO $pdo, array $pickup, int $courierId, string $courierName): void
{
    if (!in_array($pickup['statu'], ['En Attente Ramassage','Ramassage En Cour','Reporté','Ramassage Reporté'], true)) {
        throw new DomainException('Ce ramassage ne peut plus être affecté.');
    }
    $pdo->prepare("UPDATE ramassage SET statu = 'Ramassage En Cour', livreur_id = ?, livreur_name = ? WHERE id = ?")
        ->execute([$courierId, $courierName, $pickup['id']]);
    if ($pickup['type'] === 'Colis') {
        $pdo->prepare("UPDATE expeditions SET statut = 'Ramassage En Cour'
            WHERE (bon_ramassage_id = ? OR bon_ramassage_ref = ?) AND vendeur_id = ?
              AND status_code IN ('pickup_requested','pickup_assigned')")
            ->execute([$pickup['id'], $pickup['ramassage_id'], $pickup['vendeur_id']]);
        $pdo->prepare("UPDATE colis SET statu = 'Ramassage En Cour' WHERE ramassage_id = ? AND vendeur_id = ?
            AND status_code IN ('pickup_requested','pickup_assigned')")
            ->execute([$pickup['ramassage_id'], $pickup['vendeur_id']]);
    }
}
