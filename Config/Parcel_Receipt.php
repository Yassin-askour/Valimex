<?php

require_once __DIR__ . '/Locations.php';

final class ParcelReceiptScanError extends DomainException
{
    public function __construct(public readonly string $outcome, string $message)
    {
        parent::__construct($message);
    }
}

function parcelReceiptTransaction(PDO $pdo, callable $operation): mixed
{
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        $result = $operation();
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function parcelReceipt(PDO $pdo, string $reference, string $role): array
{
    if ($reference === '' || strlen($reference) > 100) {
        throw new DomainException('Saisissez une référence de bon valide.');
    }
    $lock = $pdo->inTransaction() ? ' FOR UPDATE' : '';
    $stmt = $pdo->prepare('SELECT * FROM bons_reception WHERE reference = ?' . $lock);
    $stmt->execute([$reference]);
    $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$receipt) throw new DomainException('Bon de réception introuvable.');
    if ($role === 'courier') {
        $hub = $pdo->prepare('SELECT hub_id FROM livreurs WHERE id = ?');
        $hub->execute([$_SESSION['user_id']]);
        if ((int) $hub->fetchColumn() !== (int) $receipt['hub_id']) {
            throw new DomainException('Ce bon appartient à un autre dépôt.');
        }
    }
    return $receipt;
}

function parcelReceiptOpen(array $receipt): bool
{
    return $receipt['statut'] === 'Nouveau' && !$receipt['deleted_at'];
}

function parcelReceiptLocation(PDO $pdo, int $hubId, ?int $zoneId = null): array
{
    $query = $pdo->prepare("SELECT h.id, h.nom, h.zone_id, h.ville_id, v.name AS city, z.name AS zone
        FROM hubs h JOIN villes v ON v.id = h.ville_id AND v.zones_id = h.zone_id
        JOIN zones z ON z.id = h.zone_id
        WHERE h.id = ? AND h." . VALIMEX_ACTIVE_HUBS . " AND z.statu = 'Active' AND v.statu = 'Active'
        LOCK IN SHARE MODE");
    $query->execute([$hubId]);
    $hub = $query->fetch(PDO::FETCH_ASSOC);
    if (!$hub || ($zoneId !== null && (int) $hub['zone_id'] !== $zoneId)) {
        throw new DomainException('Sélectionnez un hub actif dont la ville appartient à la zone indiquée.');
    }
    return $hub;
}

function parcelReceiptOpenLocation(PDO $pdo, array $receipt): array
{
    $hub = parcelReceiptLocation($pdo, (int) $receipt['hub_id']);
    if (($receipt['reception_zone_id'] !== null && (int) $receipt['reception_zone_id'] !== (int) $hub['zone_id'])
        || ($receipt['reception_city_id'] !== null && (int) $receipt['reception_city_id'] !== (int) $hub['ville_id'])) {
        throw new DomainException('Le hub a changé de ville ou de zone depuis la création de ce bon.');
    }
    return $hub;
}

function parcelReceiptEvent(PDO $pdo, array $receipt, string $role, string $action, array $details = []): void
{
    $stmt = $pdo->prepare('INSERT INTO reception_events
        (receipt_id, receipt_ref, parcel_id, tracking_code, action, outcome, actor_role, actor_id, actor_name,
         previous_status, new_status, reason, request_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $receipt['id'], $receipt['reference'], $details['parcel_id'] ?? null, $details['tracking'] ?? null,
        $action, $details['outcome'] ?? null, $role, (int) $_SESSION['user_id'],
        mb_substr((string) ($_SESSION['name'] ?? 'Compte ' . $_SESSION['user_id']), 0, 255),
        $details['before'] ?? null, $details['after'] ?? null, mb_substr($details['reason'] ?? '', 0, 255),
        $details['request'] ?? null,
    ]);
}

function parcelReceiptRequestEvent(PDO $pdo, array $receipt, string $request): ?array
{
    $query = $pdo->prepare('SELECT action, tracking_code, outcome, reason, actor_role, actor_id
        FROM reception_events WHERE receipt_id = ? AND request_key = ?');
    $query->execute([$receipt['id'], $request]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function parcelReceiptCreate(PDO $pdo, int $hubId, ?int $zoneId, string $role, ?string $request): string
{
    $actor = $role === 'courier' ? 'created_by_courier' : 'created_by';
    $actorId = (int) $_SESSION['user_id'];
    try {
        return parcelReceiptTransaction($pdo, function () use ($pdo, $hubId, $zoneId, $role, $request, $actor, $actorId) {
            $hub = parcelReceiptLocation($pdo, $hubId, $zoneId);
            if ($role === 'courier') {
                $query = $pdo->prepare('SELECT id FROM livreurs WHERE id = ? AND hub_id = ? AND zone_id = ?');
                $query->execute([$actorId, $hubId, $hub['zone_id']]);
                if (!$query->fetchColumn()) throw new DomainException('Sélectionnez votre dépôt de rattachement.');
            }

            $reference = 'RECEPTION-VL-' . date('dmy') . '-' . $hubId . '-' . strtoupper(bin2hex(random_bytes(5)));
            $insert = $pdo->prepare("INSERT INTO bons_reception
                (reference, hub_id, reception_zone_id, reception_city_id, $actor, statut, total_colis, creation_request)
                VALUES (?, ?, ?, ?, ?, 'Nouveau', 0, ?)");
            $insert->execute([$reference, $hubId, $hub['zone_id'], $hub['ville_id'], $actorId, $request]);
            $receipt = ['id' => $pdo->lastInsertId(), 'reference' => $reference];
            parcelReceiptEvent($pdo, $receipt, $role, 'created', ['reason' => $hub['nom'] . ' · ' . $hub['city'] . ' · ' . $hub['zone']]);
            parcelReceiptEvent($pdo, $receipt, $role, 'opened');
            return $reference;
        });
    } catch (PDOException $error) {
        if ($request !== null && ($error->errorInfo[1] ?? null) === 1062) {
            $find = $pdo->prepare("SELECT reference FROM bons_reception
                WHERE creation_request = ? AND $actor = ? AND hub_id = ? AND reception_zone_id = ?");
            $find->execute([$request, $actorId, $hubId, $zoneId]);
            if ($reference = $find->fetchColumn()) return $reference;
        }
        throw $error;
    }
}

function parcelReceiptDestination(PDO $pdo, array $parcel): int
{
    $cityId = (int) $parcel['ville_livraison_id'];
    if (!$cityId) {
        $zoneId = (int) $parcel['zone_livraison_id'];
        $index = valimexCityIndex(valimexCityCatalog($pdo, false), false);
        $matches = $index[valimexCityKey((string) $parcel['client_ville'])] ?? [];
        if ($zoneId) $matches = array_filter($matches, static fn ($city) => (int) $city['zones_id'] === $zoneId
            || in_array($zoneId, $city['delivery_zone_ids'], true));
        if (count($matches) === 1) $cityId = (int) array_key_first($matches);
    }
    $query = $pdo->prepare('SELECT id FROM villes WHERE id = ? LOCK IN SHARE MODE');
    $query->execute([$cityId]);
    if (!$query->fetchColumn()) {
        throw new DomainException('La ville de destination est introuvable ou ambiguë. Vérifiez l’adresse du colis.');
    }
    return $cityId;
}

function parcelReceiptTarget(PDO $pdo, array $parcel, array $hub, string $role): string
{
    // A physical intake can follow creation, the existing pickup stages, or a prior depot.
    $intake = ['created', 'pickup_requested', 'pickup_assigned', 'picked_up', 'at_hub'];
    if (!in_array($parcel['status_code'], $intake, true)
        || !parcelTransitionAllowed($pdo, $role, $parcel['status_code'], 'at_hub')) {
        $state = parcelStatusView($parcel['status_code'], $parcel['statut'])['label'];
        throw new DomainException('Le statut « ' . $state . ' » ne permet pas la réception de ce colis.');
    }
    if (parcelStatusCode($parcel['statut']) !== $parcel['status_code']) {
        throw new DomainException('Les statuts enregistrés du colis sont incohérents.');
    }
    if (!empty($parcel['bon_distribution_id'])) {
        $dispatch = $pdo->prepare("SELECT 1 FROM bon_distribution WHERE id = ? AND statu = 'Brouillon'");
        $dispatch->execute([$parcel['bon_distribution_id']]);
        if ($dispatch->fetchColumn()) throw new DomainException('Ce colis est déjà affecté à un bon de distribution ouvert.');
    }
    return parcelReceiptDestination($pdo, $parcel) === (int) $hub['ville_id'] ? 'Reçu Ville' : 'Reçu Hub';
}

function parcelReceiptResult(array $parcel): array
{
    return [
        'id' => $parcel['id'], 'code_suivi' => $parcel['tracking_code'], 'destinataire' => $parcel['client_name'] ?? '-',
        'produit' => $parcel['title'] ?? '-', 'date_creation' => $parcel['creation_date'],
        'prix' => number_format((float) $parcel['prix'], 2, '.', '') . ' DH',
        'frais' => number_format((float) $parcel['tarif'], 2, '.', '') . ' DH', 'ville' => $parcel['client_ville'] ?? '-',
        'statut' => $parcel['statut'], 'status_code' => $parcel['status_code'],
        'status_label' => parcelStatusView($parcel['status_code'], $parcel['statut'])['label'],
        'status_style' => parcelStatusStyle($parcel['status_code']),
    ];
}

function parcelReceiptApply(PDO $pdo, array $receipt, array $parcel, array $hub, string $target): void
{
    $pdo->prepare('SET @parcel_note = ?')->execute(['Réception sur le bon ' . $receipt['reference'] . ' · ' . $hub['nom']]);
    try {
        $pdo->prepare('UPDATE expeditions SET bon_reception_id = ?, bon_reception_ref = ?,
            hub_id = ?, hub_name = ?, date_reception = CURRENT_TIMESTAMP, statut = ? WHERE id = ?')
            ->execute([$receipt['id'], $receipt['reference'], $hub['id'], $hub['nom'], $target, $parcel['id']]);
    } finally {
        $pdo->exec('SET @parcel_note = NULL');
    }
}

function parcelReceiptScan(PDO $pdo, string $reference, string $tracking, string $role, ?string $request = null): array
{
    $result = parcelReceiptTransaction($pdo, function () use ($pdo, $reference, $tracking, $role, $request) {
        $receipt = parcelReceipt($pdo, $reference, $role);
        $attempt = ['tracking' => mb_substr($tracking, 0, 255), 'request' => $request];
        $reject = static function (string $outcome, string $reason, ?array $parcel = null) use ($pdo, $receipt, $role, $attempt) {
            parcelReceiptEvent($pdo, $receipt, $role, 'scan', $attempt + [
                'outcome' => $outcome, 'reason' => $reason, 'parcel_id' => $parcel['id'] ?? null, 'before' => $parcel['statut'] ?? null,
            ]);
            return new ParcelReceiptScanError($outcome, $reason);
        };
        $query = $pdo->prepare('SELECT * FROM expeditions WHERE tracking_code = ? FOR UPDATE');

        if ($request !== null && ($saved = parcelReceiptRequestEvent($pdo, $receipt, $request))) {
            if ($saved['action'] !== 'scan' || $saved['actor_role'] !== $role
                || (int) $saved['actor_id'] !== (int) $_SESSION['user_id'] || $saved['tracking_code'] !== $attempt['tracking']) {
                return new ParcelReceiptScanError('duplicate_request', 'Cette tentative a déjà été utilisée.');
            }
            if ($saved['outcome'] !== 'added') return new ParcelReceiptScanError($saved['outcome'], $saved['reason']);
            $query->execute([$tracking]);
            $parcel = $query->fetch(PDO::FETCH_ASSOC);
            if (!$parcel || (int) $parcel['is_archive'] !== 0 || (int) $parcel['bon_reception_id'] !== (int) $receipt['id']) {
                return new ParcelReceiptScanError('obsolete', 'Cette tentative a déjà été traitée. Actualisez le bon.');
            }
            return parcelReceiptResult($parcel);
        }
        if (!parcelReceiptOpen($receipt)) return $reject('closed', 'Ce bon ne peut plus recevoir de colis.');
        if ($tracking === '' || !preg_match('/\A[^\s\p{C}]{1,100}\z/u', $tracking)) {
            return $reject('invalid', 'Saisissez un code de suivi valide.');
        }
        $query->execute([$tracking]);
        $parcel = $query->fetch(PDO::FETCH_ASSOC);
        if (!$parcel) return $reject('not_found', 'Aucun colis ne correspond à ce code de suivi.');
        if ((int) $parcel['is_archive'] !== 0) return $reject('ineligible', 'Ce colis est archivé. Un administrateur peut le restaurer.', $parcel);

        $claim = $pdo->prepare('SELECT bon_reception_id FROM bon_reception_colis WHERE open_colis_id = ? FOR UPDATE');
        $claim->execute([$parcel['id']]);
        $linked = $claim->fetchColumn();
        if (!$linked) {
            // Older open receipts were scanned before open-claim snapshots existed.
            $legacy = $pdo->prepare("SELECT b.id FROM bons_reception b WHERE b.statut = 'Nouveau' AND b.deleted_at IS NULL
                AND (b.id = ? OR b.reference = ? OR EXISTS (
                    SELECT 1 FROM bon_reception_colis m WHERE m.colis_id = ? AND m.bon_reception_id = b.id
                )) ORDER BY b.id = ? DESC LIMIT 1");
            $legacy->execute([$parcel['bon_reception_id'], $parcel['bon_reception_ref'], $parcel['id'], $receipt['id']]);
            $linked = $legacy->fetchColumn();
        }
        if ($linked) {
            return (int) $linked === (int) $receipt['id']
                ? $reject('duplicate', 'Ce colis est déjà scanné dans ce bon.', $parcel)
                : $reject('conflict', 'Ce colis appartient déjà à un autre bon de réception ouvert.', $parcel);
        }

        try {
            $hub = parcelReceiptOpenLocation($pdo, $receipt);
            $target = parcelReceiptTarget($pdo, $parcel, $hub, $role);
        } catch (DomainException $error) {
            return $reject('ineligible', $error->getMessage(), $parcel);
        }
        $location = array_intersect_key($parcel, array_flip(['hub_id', 'hub_name', 'date_reception', 'bon_reception_id', 'bon_reception_ref']));
        $pdo->prepare('INSERT INTO bon_reception_colis
            (bon_reception_id, colis_id, open_colis_id, previous_status, previous_status_code, previous_location, received_status, received_revision)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$receipt['id'], $parcel['id'], $parcel['id'], $parcel['statut'], $parcel['status_code'],
                json_encode($location, JSON_THROW_ON_ERROR), $target, (int) $parcel['receipt_revision'] + 1]);
        parcelReceiptApply($pdo, $receipt, $parcel, $hub, $target);
        $pdo->prepare('UPDATE bons_reception SET total_colis = COALESCE(total_colis, 0) + 1,
            reception_zone_id = ?, reception_city_id = ? WHERE id = ?')->execute([$hub['zone_id'], $hub['ville_id'], $receipt['id']]);
        $change = ['parcel_id' => $parcel['id'], 'tracking' => $parcel['tracking_code'], 'before' => $parcel['statut'], 'after' => $target];
        parcelReceiptEvent($pdo, $receipt, $role, 'scan', $attempt + $change + ['outcome' => 'added', 'reason' => 'Colis reconnu et accepté.']);
        parcelReceiptEvent($pdo, $receipt, $role, 'added', $change);
        parcelReceiptEvent($pdo, $receipt, $role, 'status', $change + ['reason' => $hub['city']]);
        $parcel['statut'] = $target;
        $parcel['status_code'] = 'at_hub';
        return parcelReceiptResult($parcel);
    });
    if ($result instanceof ParcelReceiptScanError) throw $result;
    return $result;
}

function parcelReceiptMembers(PDO $pdo, array $receipt, array $ids = []): array
{
    $where = $ids ? ' AND m.colis_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '';
    $stmt = $pdo->prepare('SELECT e.*, m.id AS membership_id, m.previous_status, m.previous_location,
        m.received_status, m.received_revision, m.open_colis_id
        FROM bon_reception_colis m JOIN expeditions e ON e.id = m.colis_id
        WHERE m.bon_reception_id = ?' . $where . ' ORDER BY e.id, m.id FOR UPDATE');
    $stmt->execute([$receipt['id'], ...$ids]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function parcelReceiptAssertMember(array $receipt, array $parcel): void
{
    if ((int) $parcel['bon_reception_id'] !== (int) $receipt['id'] || $parcel['bon_reception_ref'] !== $receipt['reference']) {
        throw new DomainException('Le lien du colis ' . $parcel['tracking_code'] . ' avec ce bon a changé.');
    }
    if ($parcel['previous_status'] !== null && ($parcel['status_code'] !== 'at_hub'
        || $parcel['statut'] !== $parcel['received_status'] || (int) $parcel['open_colis_id'] !== (int) $parcel['id']
        || (int) $parcel['receipt_revision'] !== (int) $parcel['received_revision'])) {
        throw new DomainException('Le colis ' . $parcel['tracking_code'] . ' a évolué depuis sa réception. Le bon n’a pas été modifié.');
    }
}

function parcelReceiptPointerCount(PDO $pdo, array $receipt): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM expeditions WHERE bon_reception_id = ? OR bon_reception_ref = ?');
    $stmt->execute([$receipt['id'], $receipt['reference']]);
    return (int) $stmt->fetchColumn();
}

function parcelReceiptConfirm(PDO $pdo, string $reference, string $role): void
{
    parcelReceiptTransaction($pdo, function () use ($pdo, $reference, $role) {
        $receipt = parcelReceipt($pdo, $reference, $role);
        if ($receipt['deleted_at']) throw new DomainException('Ce bon a été supprimé.');
        if ($receipt['statut'] === 'Enregistré') return;
        if (!parcelReceiptOpen($receipt)) throw new DomainException('Ce bon n’est pas ouvert.');
        $parcels = parcelReceiptMembers($pdo, $receipt);
        if (!$parcels) throw new DomainException('Ajoutez au moins un colis avant de clôturer le bon.');
        if (count($parcels) !== (int) $receipt['total_colis'] || count($parcels) !== parcelReceiptPointerCount($pdo, $receipt)
            || count(array_unique(array_column($parcels, 'id'))) !== count($parcels)) {
            throw new DomainException('Le nombre de colis et les liens du bon ne correspondent pas.');
        }
        $hub = parcelReceiptOpenLocation($pdo, $receipt);
        foreach ($parcels as $parcel) {
            parcelReceiptAssertMember($receipt, $parcel);
            if ($parcel['previous_status'] === null) {
                // Older scans attached the parcel and left the status pending until closure.
                $target = parcelReceiptTarget($pdo, $parcel, $hub, $role);
                parcelReceiptApply($pdo, $receipt, $parcel, $hub, $target);
                $pdo->prepare('UPDATE bon_reception_colis SET received_status = ? WHERE id = ?')
                    ->execute([$target, $parcel['membership_id']]);
                parcelReceiptEvent($pdo, $receipt, $role, 'status', [
                    'parcel_id' => $parcel['id'], 'tracking' => $parcel['tracking_code'], 'before' => $parcel['statut'],
                    'after' => $target, 'reason' => 'Réception confirmée pour un scan historique.',
                ]);
            } else {
                $expected = parcelReceiptTarget($pdo, $parcel, $hub, $role);
                if ($expected !== $parcel['received_status'] || (int) $parcel['hub_id'] !== (int) $hub['id']) {
                    throw new DomainException('La destination du colis ' . $parcel['tracking_code'] . ' a changé. Vérifiez sa réception avant de clôturer.');
                }
            }
        }
        $pdo->prepare('UPDATE bon_reception_colis SET open_colis_id = NULL WHERE bon_reception_id = ?')->execute([$receipt['id']]);
        $actor = $role === 'courier' ? 'registered_by_courier' : 'registered_by';
        $pdo->prepare("UPDATE bons_reception SET statut = 'Enregistré', $actor = ?, date_enregistrement = NOW(),
            reception_zone_id = ?, reception_city_id = ? WHERE id = ?")
            ->execute([$_SESSION['user_id'], $hub['zone_id'], $hub['ville_id'], $receipt['id']]);
        parcelReceiptEvent($pdo, $receipt, $role, 'closed', ['reason' => count($parcels) . ' colis confirmés.']);
    });
}

function parcelReceiptRemove(PDO $pdo, string $reference, array $ids, string $role, ?string $request = null): int
{
    $ids = array_values(array_unique(array_map('valimexLocationId', $ids)));
    if (!$ids || count($ids) > 500 || in_array(0, $ids, true)) throw new DomainException('Sélection de colis invalide.');

    return parcelReceiptTransaction($pdo, function () use ($pdo, $reference, $ids, $role, $request) {
        $receipt = parcelReceipt($pdo, $reference, $role);
        if ($request !== null && ($saved = parcelReceiptRequestEvent($pdo, $receipt, $request))) {
            if ($saved['action'] !== 'remove_batch' || $saved['actor_role'] !== $role
                || (int) $saved['actor_id'] !== (int) $_SESSION['user_id']) {
                throw new DomainException('Cette tentative a déjà été utilisée.');
            }
            return (int) $saved['outcome'];
        }
        if (!parcelReceiptOpen($receipt)) throw new DomainException('Ce bon ne peut plus être modifié.');
        $members = parcelReceiptMembers($pdo, $receipt, $ids);
        if (count(array_unique(array_column($members, 'id'))) !== count($members)) {
            throw new DomainException('Des lignes en double empêchent le retrait de ce colis.');
        }
        foreach ($members as $parcel) parcelReceiptAssertMember($receipt, $parcel);
        foreach ($members as $parcel) {
            $previous = $parcel['previous_status'];
            if ($previous === null) {
                $pdo->prepare('UPDATE expeditions SET bon_reception_id = NULL, bon_reception_ref = NULL WHERE id = ?')
                    ->execute([$parcel['id']]);
            } else {
                $location = json_decode($parcel['previous_location'], true, flags: JSON_THROW_ON_ERROR);
                $pdo->prepare('SET @parcel_receipt_undo_id = ?, @parcel_note = ?')
                    ->execute([$parcel['membership_id'], 'Retrait du bon de réception ' . $receipt['reference'] . ' · statut restauré']);
                try {
                    $pdo->prepare('UPDATE expeditions SET statut = ?, hub_id = ?, hub_name = ?, date_reception = ?,
                        bon_reception_id = ?, bon_reception_ref = ? WHERE id = ?')->execute([
                        $previous, $location['hub_id'], $location['hub_name'], $location['date_reception'],
                        $location['bon_reception_id'], $location['bon_reception_ref'], $parcel['id'],
                    ]);
                } finally {
                    $pdo->exec('SET @parcel_receipt_undo_id = NULL, @parcel_note = NULL');
                }
            }
            parcelReceiptEvent($pdo, $receipt, $role, 'removed', [
                'parcel_id' => $parcel['id'], 'tracking' => $parcel['tracking_code'], 'before' => $parcel['statut'],
                'after' => $previous ?? $parcel['statut'],
                'reason' => $previous === null ? 'Scan historique retiré. Le statut du colis est conservé.' : 'Statut et emplacement antérieurs restaurés.',
            ]);
            $pdo->prepare('DELETE FROM bon_reception_colis WHERE id = ?')->execute([$parcel['membership_id']]);
        }
        if ($members) {
            $pdo->prepare('UPDATE bons_reception SET total_colis = (
                SELECT COUNT(*) FROM bon_reception_colis WHERE bon_reception_id = ?
            ) WHERE id = ?')->execute([$receipt['id'], $receipt['id']]);
        }
        if ($request !== null) {
            parcelReceiptEvent($pdo, $receipt, $role, 'remove_batch', [
                'request' => $request, 'outcome' => (string) count($members),
                'reason' => count($members) . ' colis retirés sur ' . count($ids) . ' sélectionnés.',
            ]);
        }
        return count($members);
    });
}

function parcelReceiptDelete(PDO $pdo, string $reference): void
{
    parcelReceiptTransaction($pdo, function () use ($pdo, $reference) {
        $receipt = parcelReceipt($pdo, $reference, 'admin');
        if ($receipt['deleted_at']) return;
        if (!parcelReceiptOpen($receipt) || (int) $receipt['total_colis'] !== 0
            || parcelReceiptMembers($pdo, $receipt) || parcelReceiptPointerCount($pdo, $receipt)) {
            throw new DomainException('Seul un bon ouvert et sans colis peut être supprimé.');
        }
        $pdo->prepare('UPDATE bons_reception SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id = ?')
            ->execute([$_SESSION['user_id'], $receipt['id']]);
        parcelReceiptEvent($pdo, $receipt, 'admin', 'deleted', ['reason' => 'Bon vide retiré de la liste des bons actifs.']);
    });
}
