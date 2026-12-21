<?php

function sellerPickupBon(PDO $pdo, int $seller, string $reference, bool $lock = false): ?array
{
    if ($reference === '' || mb_strlen($reference) > 255) return null;
    $stmt = $pdo->prepare('SELECT * FROM ramassage WHERE vendeur_id = ? AND ramassage_id = ? LIMIT 2'
        . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$seller, $reference]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return count($rows) === 1 ? $rows[0] : null;
}

function sellerPickupMayManage(array $bon): bool
{
    return $bon['statu'] === 'En Attente Ramassage' && !$bon['seller_deleted_at'] && empty($bon['livreur_id']);
}

function sellerPickupManifest(array $bon): array
{
    return array_values(array_filter(array_map('trim', explode(',', $bon['colis_list'])), 'strlen'));
}

function sellerPickupSlots(array $values): string
{
    return $values ? implode(',', array_fill(0, count($values), '?')) : 'NULL';
}

function sellerPickupBonItems(PDO $pdo, array $bon, bool $lock = false, array $add = []): array
{
    $manifest = sellerPickupManifest($bon);
    $codes = array_values(array_unique([...$manifest, ...$add]));
    $slots = sellerPickupSlots($codes);
    $owner = (int) $bon['vendeur_id'];
    $reference = $bon['ramassage_id'];
    $suffix = $lock ? ' FOR UPDATE' : '';
    if ($bon['type'] === 'Stock') {
        $stmt = $pdo->prepare("SELECT s.*, 'stock' AS source, COALESCE(
                (SELECT p.stock_id FROM stock p WHERE p.id = s.parent_stock_id AND p.vendeur_id = s.vendeur_id
                    AND s.product_id IS NOT NULL), s.stock_id) AS code,
            s.statu AS raw_status, CAST(s.id AS CHAR) AS entry, (s.ramassage_id = ?) AS linked
            FROM stock s WHERE s.vendeur_id = ? AND (s.ramassage_id = ? OR CAST(s.id AS CHAR) IN ($slots))
            ORDER BY s.id$suffix");
        $stmt->execute([$reference, $owner, $reference, ...$codes]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $stmt = $pdo->prepare("SELECT *, 'expeditions' AS source, tracking_code AS code, tracking_code AS entry,
        statut AS raw_status, (bon_ramassage_ref = ? OR bon_ramassage_id = ?) AS linked
        FROM expeditions WHERE vendeur_id = ? AND
            (bon_ramassage_ref = ? OR bon_ramassage_id = ? OR tracking_code IN ($slots)) ORDER BY id$suffix");
    $stmt->execute([$reference, $bon['id'], $owner, $reference, $bon['id'], ...$codes]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $legacySlots = sellerPickupSlots($manifest);
    $stmt = $pdo->prepare("SELECT *, 'colis' AS source, colis_id AS code, colis_id AS entry, statu AS raw_status,
        (ramassage_id = ?) AS linked FROM colis WHERE vendeur_id = ? AND
            (ramassage_id = ? OR colis_id IN ($legacySlots)) ORDER BY id$suffix");
    $stmt->execute([$reference, $owner, $reference, ...$manifest]);
    return [...$result, ...$stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function sellerPickupBonDisplayItems(PDO $pdo, array $bon): array
{
    $items = [];
    foreach (sellerPickupBonItems($pdo, $bon) as $item) {
        $items[mb_strtoupper((string) $item['entry'])][] = $item;
    }
    $rows = [];
    foreach (sellerPickupManifest($bon) as $entry) {
        $matches = $items[mb_strtoupper($entry)] ?? [];
        $linked = array_filter($matches, static fn (array $item): bool => (bool) $item['linked']);
        $matches = $linked ?: $matches;
        $rows[] = count($matches) === 1 ? reset($matches) : ['code' => $entry];
    }
    if ($rows) return $rows;
    return array_values(array_filter(array_merge([], ...array_values($items)), static fn (array $item): bool => (bool) $item['linked']));
}

function sellerPickupBonText(?string $value): string
{
    return html_entity_decode($value ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function sellerPickupBonDate(?string $value, bool $withTime = true): string
{
    if (!$value || str_starts_with($value, '0000-')) return '—';
    return (new DateTimeImmutable($value))->format($withTime ? 'd/m/Y à H:i' : 'd/m/Y');
}

function sellerPickupBonHistory(PDO $pdo, array $bon): array
{
    $stmt = $pdo->prepare('SELECT statu, action_par, creation_date, commentaire, livreur_id
        FROM historique WHERE code = ? AND vendeur_id = ? ORDER BY id');
    $stmt->execute([$bon['ramassage_id'], $bon['vendeur_id']]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $events = [];
    $previous = null;
    $recordedCreation = false;
    foreach ($history as $event) {
        $state = $event['statu'];
        $note = sellerPickupBonText($event['commentaire']);
        $isCreation = $previous === null && $event['creation_date'] === $bon['creation_date']
            && in_array($state, ['En Attente Ramassage', 'Ramassage En Cour'], true);
        $recordedCreation = $recordedCreation || $isCreation;
        $action = match (true) {
            $isCreation => 'Création de la demande',
            str_starts_with($note, 'Suppression de la demande') => 'Suppression de la demande',
            str_starts_with($note, 'Restauration de la demande') => 'Restauration de la demande',
            str_starts_with($note, 'Modification de la demande') => 'Modification de la demande',
            $state === 'Ramassage En Cour' => 'Affectation',
            in_array($state, SELLER_PICKUP_COMPLETE, true) => $state === 'Ramassé' ? 'Ramassage' : 'Réception en entrepôt',
            in_array($state, SELLER_PICKUP_CANCELLED, true) => 'Annulation',
            in_array($state, ['Reporté', 'Ramassage Reporté'], true) => 'Report',
            default => 'Mise à jour de la demande',
        };
        $events[] = ['date' => $event['creation_date'], 'actor' => sellerPickupBonText($event['action_par']), 'action' => $action,
            'from' => $previous, 'to' => $state, 'note' => $note];
        $previous = $state;
    }
    if (!$recordedCreation) {
        array_unshift($events, ['date' => $bon['creation_date'], 'actor' => '', 'action' => 'Création de la demande',
            'from' => null, 'to' => '', 'note' => '']);
    }

    if ($bon['type'] === 'Stock') {
        $stmt = $pdo->prepare("SELECT code, statu, action_par, creation_date, commentaire FROM historique
            WHERE vendeur_id = ? AND creation_date >= ? AND code <> ? AND
            (LOCATE(CONCAT('Ajout au ramassage ', ?, ' · '), commentaire) = 1
            OR LOCATE(CONCAT('Retrait du ramassage ', ?, ' · '), commentaire) = 1
            OR LOCATE(CONCAT('Suppression du ramassage ', ?, ' · '), commentaire) = 1
            OR LOCATE(CONCAT('Restauration du ramassage ', ?, ' · '), commentaire) = 1) ORDER BY id");
        $reference = $bon['ramassage_id'];
        $stmt->execute([$bon['vendeur_id'], $bon['creation_date'], $reference, $reference, $reference, $reference, $reference]);
        foreach ($stmt as $event) {
            [$action, $change] = explode(' · ', $event['commentaire'], 2) + ['', ''];
            $events[] = ['date' => $event['creation_date'], 'actor' => sellerPickupBonText($event['action_par']),
                'action' => strtok($action, ' ') . ' · ' . $event['code'],
                'from' => explode(' → ', $change, 2)[0], 'to' => $event['statu'], 'note' => ''];
        }
        usort($events, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        return $events;
    }

    $stmt = $pdo->prepare("SELECT ev.* FROM parcel_events ev
        WHERE ev.pickup_ref = ? AND ev.happened_at >= ?
            AND ((ev.parcel_source = 'expeditions' AND EXISTS
                (SELECT 1 FROM expeditions p WHERE p.id = ev.parcel_id AND p.vendeur_id = ?))
            OR (ev.parcel_source = 'colis' AND EXISTS
                (SELECT 1 FROM colis p WHERE p.id = ev.parcel_id AND p.vendeur_id = ?)))
            AND ev.kind IN ('status', 'document_change', 'receipt_scan')
        ORDER BY ev.id");
    $stmt->execute([$bon['ramassage_id'], $bon['creation_date'], $bon['vendeur_id'], $bon['vendeur_id']]);
    foreach ($stmt as $event) {
        $note = sellerPickupBonText($event['note']);
        $role = match ($event['actor_role']) {
            'seller' => 'Vendeur', 'admin' => 'Administration', 'courier' => 'Livreur', default => 'Système',
        };
        $action = match (true) {
            str_starts_with($note, 'Suppression du ramassage') => 'Restauration après suppression',
            str_starts_with($note, 'Restauration du ramassage') => 'Réintégration après restauration du bon',
            str_starts_with($note, 'Retrait du ramassage') => 'Retrait du ramassage',
            (bool) $event['pickup_attached'] => 'Ajout au ramassage',
            $event['status_code'] === 'picked_up' => 'Colis ramassé',
            $event['status_code'] === 'pickup_assigned' => 'Affectation du colis',
            $event['kind'] === 'receipt_scan' => 'Réception du colis',
            $event['kind'] === 'document_change' => 'Mise à jour du bon',
            default => 'Mise à jour du colis',
        };
        $events[] = ['date' => $event['happened_at'], 'actor' => $role . ($event['actor_id'] ? ' #' . $event['actor_id'] : ''),
            'action' => $action . ' · ' . $event['tracking_code'],
            'from' => $event['previous_legacy_status'] ?? ($event['from_code'] ? parcelStatusView($event['from_code'])['label'] : null),
            'to' => $event['legacy_status'], 'note' => $note];
    }
    usort($events, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
    return $events;
}
