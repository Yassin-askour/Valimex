<?php
require __DIR__ . '/../../Config/config.php';
$adminUsesPageFlash = true;
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Pickup_Assignment.php';

valimexRequireFormToken('admin-pickup-list');
try {
    $ids = adminPickupIds();
    $expected = adminPickupExpectedCourier($ids);
    $selection = adminPickupSelection($pdo, $ids, $expected);
    $couriers = adminPickupCouriers($pdo);
    $available = [];
    $issuesByZone = [];
    foreach ($couriers as $courier) {
        if ($issue = adminPickupCourierIssue($courier)) {
            $issuesByZone[(int) $courier['depot_zone']][$issue] = true;
            continue;
        }
        $issues = adminPickupConflicts($selection, $courier, $expected);
        if (count($issues) < count($ids)) {
            $available[] = ['id' => (int) $courier['id'], 'name' => $courier['nom_complet'], 'role' => $courier['type'],
                'city' => $courier['city'], 'zone' => $courier['zone'], 'issues' => $issues];
        }
    }
    $covered = [];
    foreach ($available as $courier) {
        foreach (array_diff($ids, array_column($courier['issues'], 'id')) as $id) $covered[$id] = true;
    }
    $pickups = [];
    foreach ($selection as $item) {
        $id = $item['id'];
        $reason = $item['issue'];
        if ($reason === null && !isset($covered[$id])) {
            $zoneIssues = array_keys($issuesByZone[$item['zone_id']] ?? $issuesByZone[0] ?? []);
            $reason = match (true) {
                !$couriers => 'Aucun livreur actif.',
                (bool) $zoneIssues => implode(' ', $zoneIssues),
                $expected > 0 => 'Aucun autre livreur disponible dans cette zone.',
                default => 'Aucun livreur actif et disponible dans cette zone.',
            };
        }
        $pickups[] = ['id' => $id, 'reference' => $item['reference'], 'city' => $item['city'],
            'zone' => $item['zone'], 'reason' => $reason];
    }
    adminPickupJson(['couriers' => $available, 'pickups' => $pickups]);
} catch (Throwable $error) {
    adminPickupJson(['message' => valimexSafeError($error)], $error instanceof DomainException ? 400 : 500);
}
