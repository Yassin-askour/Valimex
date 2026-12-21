<?php

const SELLER_PICKUP_OPEN = ['En Attente Ramassage', 'Ramassage En Cour', 'Reporté', 'Ramassage Reporté'];
const SELLER_PICKUP_CANCELLED = ['Annulé', 'Ramassage Annulé'];
const SELLER_PICKUP_COMPLETE = ['Ramassé', 'Entrepote'];
const SELLER_PICKUP_COLLECTED_CODES = [
    'picked_up', 'at_hub', 'out_for_delivery', 'delivery_issue', 'postponed', 'delivered', 'refused',
    'return_received', 'return_requested', 'return_prepared', 'returned', 'returned_to_stock',
];
const SELLER_PICKUP_TRACKING_STATES = [
    'waiting' => ['En attente', 'pending', 'clock'],
    'assigned' => ['En cours', 'info', 'truck-delivery'],
    'postponed' => ['Reporté', 'pending', 'calendar-time'],
    'partial' => ['Ramassage partiel', 'pending', 'package'],
    'complete' => ['Ramassé', 'success', 'circle-check'],
    'received' => ['En entrepôt', 'success', 'building-warehouse'],
    'cancelled' => ['Annulé', 'error', 'circle-x'],
    'deleted' => ['Supprimée', 'error', 'trash'],
    'review' => ['À vérifier', 'error', 'alert-circle'],
];

function sellerPickupTrackingState(array $request, ?int $total = null, int $picked = 0): array
{
    if (!empty($request['seller_deleted_at'])) {
        return ['deleted', ...SELLER_PICKUP_TRACKING_STATES['deleted']];
    }
    $state = match ($request['statu']) {
        'En Attente Ramassage' => 'waiting',
        'Ramassage En Cour' => 'assigned',
        'Reporté', 'Ramassage Reporté' => 'postponed',
        'Ramassé' => 'complete',
        'Entrepote' => 'received',
        'Annulé', 'Ramassage Annulé' => 'cancelled',
        default => 'other',
    };

    if ($total !== null && $request['type'] === 'Colis' && $state !== 'cancelled') {
        if ($picked > 0 && $picked < $total) {
            $state = 'partial';
        } elseif (in_array($request['statu'], SELLER_PICKUP_COMPLETE, true) && (!$total || $picked < $total)) {
            $state = 'review';
        } elseif ($total > 0 && $picked === $total && in_array($request['statu'], SELLER_PICKUP_OPEN, true)) {
            $state = 'complete';
        }
    }
    return [$state, ...(SELLER_PICKUP_TRACKING_STATES[$state] ?? [$request['statu'], 'info', 'info-circle'])];
}

function sellerPickupTracking(PDO $pdo, int $seller): array
{
    $query = $pdo->prepare('SELECT id, ramassage_id, statu, type, colis_list, quantite, colis_number,
            vendeur_ville, vendeur_adresse, creation_date, date_ramassage, last_uptade, seller_deleted_at, livreur_id
        FROM ramassage WHERE vendeur_id = ? ORDER BY creation_date DESC, id DESC');
    $query->execute([$seller]);
    $requests = $query->fetchAll(PDO::FETCH_ASSOC);
    $memberships = [];
    $picked = $waiting = $requested = [];
    $activeCount = 0;

    foreach ($requests as $request) {
        if ($request['seller_deleted_at'] || $request['type'] !== 'Colis') continue;
        $reference = mb_strtoupper($request['ramassage_id']);
        foreach (explode(',', $request['colis_list']) as $entry) {
            $code = mb_strtoupper(trim($entry));
            if ($code !== '') $memberships[$reference][$code] = 'unconfirmed';
        }
    }

    $quotedCollected = implode(', ', array_map([$pdo, 'quote'], SELLER_PICKUP_COLLECTED_CODES));
    foreach (['expeditions', 'colis'] as $source) {
        $modern = $source === 'expeditions';
        $tracking = $modern ? 'p.tracking_code' : 'p.colis_id';
        $rawStatus = $modern ? 'p.statut' : 'p.statu';
        $date = $modern ? 'p.date_ramassage' : 'NULL';
        $archived = $modern ? 'p.is_archive' : 'p.archive';
        $linked = $modern
            ? "(p.bon_ramassage_ref = r.ramassage_id OR p.bon_ramassage_id = r.id)"
            : 'p.ramassage_id = r.ramassage_id';
        $unlinked = $modern
            ? "(NULLIF(p.bon_ramassage_ref, '') IS NULL AND COALESCE(p.bon_ramassage_id, 0) = 0)"
            : "NULLIF(p.ramassage_id, '') IS NULL";
        $manifest = "FIND_IN_SET($tracking, REPLACE(REPLACE(REPLACE(r.colis_list, ' ', ''), CHAR(10), ''), CHAR(13), '')) > 0";

        // Preserve request-specific proof after a parcel is reassigned and include archived parcels in the history.
        $query = $pdo->prepare("SELECT r.ramassage_id, r.statu AS pickup_status, r.creation_date, $tracking AS code,
            p.status_code, $rawStatus AS raw_status, $linked AS linked, $unlinked AS unlinked, $date AS picked_at, $archived AS archived,
            EXISTS (SELECT 1 FROM parcel_events ev
                WHERE ev.parcel_source = '$source' AND ev.parcel_id = p.id AND ev.pickup_ref = r.ramassage_id
                  AND ev.happened_at >= r.creation_date
                  AND (ev.status_code IN ($quotedCollected) OR ev.legacy_status = 'En Voyage')) AS collected_event
            FROM ramassage r JOIN $source p ON p.vendeur_id = r.vendeur_id AND ($linked OR $manifest)
            WHERE r.vendeur_id = ? AND r.type = 'Colis' AND r.seller_deleted_at IS NULL");
        $query->execute([$seller]);

        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            $reference = mb_strtoupper($row['ramassage_id']);
            $code = mb_strtoupper($row['code']);
            $open = in_array($row['pickup_status'], SELLER_PICKUP_OPEN, true);
            $cancelled = in_array($row['pickup_status'], SELLER_PICKUP_CANCELLED, true);
            $downstream = in_array($row['status_code'], SELLER_PICKUP_COLLECTED_CODES, true) || $row['raw_status'] === 'En Voyage';
            $pickupDateMatches = $row['picked_at'] !== null && $row['picked_at'] >= $row['creation_date'];
            $collected = $row['collected_event'] || ($row['linked'] &&
                ($pickupDateMatches || ($row['picked_at'] === null && $downstream)));
            $awaiting = !$cancelled && !$row['archived'] && ($row['linked'] || $row['unlinked'])
                && (in_array($row['status_code'], ['pickup_requested', 'pickup_assigned'], true)
                    || ($open && $row['status_code'] === 'created' && $row['raw_status'] !== 'Ramassage Annulé'));
            $previous = $memberships[$reference][$code] ?? '';
            if ($collected || $previous === 'picked') {
                $memberships[$reference][$code] = 'picked';
            } elseif ($awaiting || $previous === 'waiting') {
                $memberships[$reference][$code] = 'waiting';
            } else {
                $memberships[$reference][$code] = 'unconfirmed';
            }
        }
    }

    foreach ($requests as &$request) {
        $members = $memberships[mb_strtoupper($request['ramassage_id'])] ?? [];
        if (!$request['seller_deleted_at']) {
            $activeCount++;
            foreach ($members as $code => $progress) {
                $requested[$code] = true;
                if ($progress === 'picked') $picked[$code] = true;
                if ($progress === 'waiting') $waiting[$code] = true;
            }
        }
        $progress = array_count_values($members);
        $request['total'] = count($members);
        $request['picked'] = $progress['picked'] ?? 0;
        $request['waiting'] = $progress['waiting'] ?? 0;
        [$request['state'], $request['label'], $request['tone'], $request['icon']] =
            sellerPickupTrackingState($request, max($request['total'], (int) $request['quantite']), $request['picked']);
    }
    unset($request);

    return [
        'requests' => $requests,
        'totals' => [$activeCount, count($requested), count($picked), count(array_diff_key($waiting, $picked))],
    ];
}
