<?php

function parcelArchiveSource(string $source): array
{
    return match ($source) {
        'expeditions' => ['tracking_code', 'is_archive', 'statut'],
        'colis' => ['colis_id', 'archive', 'statu'],
        default => throw new DomainException('Origine du colis invalide.'),
    };
}

function parcelArchiveActor(PDO $db, string $role, int $id): string
{
    $sql = $role === 'admin' ? 'SELECT name FROM users WHERE id = ?' : 'SELECT nom_complet FROM vendeurs WHERE id = ?';
    $actor = $db->prepare($sql);
    $actor->execute([$id]);
    $name = trim((string) $actor->fetchColumn());
    $label = $role === 'admin' ? 'Administration' : 'Vendeur';
    return $name === '' ? "$label #$id" : "$name ($label)";
}

function parcelArchiveEvent(PDO $db, string $source, array $parcel, string $kind, string $role, int $actorId, string $when): void
{
    $event = $db->prepare('INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, happened_at, kind,
        from_code, status_code, legacy_status, actor_role, actor_id, note, customer_visible)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)');
    $event->execute([$source, $parcel['id'], $parcel['archive_code'], $when, $kind, $parcel['status_code'],
        $parcel['status_code'], $parcel['archive_status'], $role, $actorId, parcelArchiveActor($db, $role, $actorId)]);
}

function parcelDeletionBlocker(PDO $db, string $source, array $parcel): ?string
{
    $references = $source === 'expeditions' ? [
        'bon_reception' => 'le bon de réception', 'bon_ramassage' => 'le ramassage',
        'bon_distribution' => 'le bon de distribution', 'bon_envoi' => 'le bon d’envoi',
        'bon_relance' => 'le bon de relance', 'bon_verification' => 'le bon de vérification',
        'bon_retour' => 'le bon de retour vendeur', 'bon_retour_livreur' => 'le bon de retour livreur',
        'bon_paiement' => 'le bon de paiement', 'bon_paiement_livreur' => 'le bon de paiement livreur',
    ] : [
        'bon_reception' => 'le bon de réception', 'ramassage_id' => 'le ramassage',
        'bon_livraison' => 'le bon de livraison', 'bon_livraison_sous_livreur' => 'le bon du sous-livreur',
    ];
    foreach ($references as $key => $label) {
        if (!empty($parcel[$key]) || !empty($parcel[$key . '_id']) || !empty($parcel[$key . '_ref'])) return $label;
    }
    if (!empty($parcel['seller_payment_id']) || !empty($parcel['payment_demanded'])
        || !in_array($parcel['statut_paiement'] ?? $parcel['payment'], ['Non Payé', ''], true)
        || $parcel['status_code'] === 'delivered' || !empty($parcel['date_livraison'])) {
        return 'le paiement ou les écritures de livraison';
    }
    if (!empty($parcel['multi_colis_id'])) return 'le lot d’import';
    if (!empty($parcel['stock_id']) || !empty($parcel['stock_code']) || !empty($parcel['stock'])) return 'le stock';
    if (!empty($parcel['reclamation_id'])) return 'la réclamation';

    $id = $parcel['id'];
    $code = $parcel['archive_code'];
    $checks = $source === 'expeditions' ? [
        ['SELECT 1 FROM colis WHERE colis_id = ?', [$code], 'l’entrée historique avec la même référence'],
        ['SELECT 1 FROM bon_reception_colis WHERE colis_id = ?', [$id], 'le bon de réception'],
        ['SELECT 1 FROM reception_events WHERE parcel_id = ? OR tracking_code = ?', [$id, $code], 'le journal des scans de réception'],
        ['SELECT 1 FROM expedition_stock_items WHERE expedition_id = ?', [$id], 'les lignes de stock'],
        ['SELECT 1 FROM seller_demo_parcels WHERE tracking_code = ?', [$code], 'le registre des colis de démonstration'],
    ] : [
        ['SELECT 1 FROM expeditions WHERE tracking_code = ?', [$code], 'l’expédition avec la même référence'],
    ];
    $checks[] = ['SELECT 1 FROM historique WHERE code = ? AND vendeur_id IS NOT NULL AND NOT (vendeur_id <=> ?)',
        [$code, $parcel['vendeur_id']], 'l’historique portant la même référence pour un autre vendeur'];
    $checks[] = ['SELECT 1 FROM parcel_events WHERE parcel_source = ? AND parcel_id = ? AND tracking_code <> ?',
        [$source, $id, $code], 'une ancienne référence dans le suivi du colis'];
    foreach ($checks as [$sql, $params, $label]) {
        $check = $db->prepare($sql . ' LIMIT 1 FOR UPDATE');
        $check->execute($params);
        if ($check->fetchColumn()) return $label;
    }

    $manifests = [
        'factures' => ['la facture', ['colis_ids'], true],
        'payment' => ['le paiement vendeur', ['colis_list'], true],
        'bon_distribution' => ['le bon de distribution', ['colis_ids'], true],
        'bons_paiement_livreur' => ['le bon de paiement livreur', ['colis_ids'], true],
        'bons_verification' => ['le bon de vérification', ['colis_ids'], true],
        'bons_retour_vendeur' => ['le bon de retour vendeur', ['colis_ids'], true],
        'bons_retour_livreur' => ['le bon de retour livreur', ['colis_ids'], true],
        'ramassage' => ['le bon de ramassage', ['colis_list'], false],
        'bon' => ['le bon livreur', ['bon_livraison_colis_list', 'bon_verification_colis_list', 'bon_payment_colis_list', 'bon_retour_colis_list'], true],
        'bon_sous_livreur' => ['le bon du sous-livreur', ['bon_livraison_colis_list', 'bon_verification_colis_list', 'bon_payment_colis_list', 'bon_retour_colis_list'], true],
        'stock' => ['le registre du stock', ['colis_list'], false],
    ];
    foreach ($manifests as $table => [$label, $columns, $containsIds]) {
        $where = $params = [];
        foreach ($columns as $column) {
            // These documents use either comma-separated references or JSON arrays.
            $tokens = "REPLACE(REPLACE(REPLACE(REGEXP_REPLACE(COALESCE($column, ''), '[[:space:]]', ''), '[', ''), ']', ''), CHAR(34), '')";
            $where[] = "FIND_IN_SET(?, $tokens) > 0";
            $params[] = $code;
            if ($containsIds && $code !== (string) $id) {
                $where[] = "FIND_IN_SET(?, $tokens) > 0";
                $params[] = $id;
            }
        }
        $type = $table === 'ramassage' ? "type = 'Colis' AND " : '';
        $check = $db->prepare("SELECT 1 FROM $table WHERE $type(" . implode(' OR ', $where) . ') LIMIT 1');
        $check->execute($params);
        if ($check->fetchColumn()) return $label;
    }
    return null;
}

function parcelArchiveChange(PDO $db, string $source, int $id, string $action, string $role, int $actor, ?int $seller = null, string $confirmation = ''): string
{
    if (!in_array($action, ['archive', 'restore', 'delete'], true)) throw new DomainException('Action inconnue.');
    if (($role !== 'admin' && ($role !== 'seller' || $seller === null))
        || ($seller !== null && ($source !== 'expeditions' || $action !== 'archive'))) {
        throw new DomainException('Action non autorisée.');
    }
    [$reference, $flag, $status] = parcelArchiveSource($source);
    $db->beginTransaction();
    try {
        $owner = $seller === null ? '' : ' AND vendeur_id = ?';
        $select = $db->prepare("SELECT *, $reference AS archive_code, $flag AS archived, $status AS archive_status
            FROM $source WHERE id = ?$owner FOR UPDATE");
        $select->execute($seller === null ? [$id] : [$id, $seller]);
        $parcel = $select->fetch(PDO::FETCH_ASSOC);
        if (!$parcel) throw new OutOfBoundsException('Colis introuvable.');
        $archived = (int) $parcel['archived'] !== 0;
        if ($action !== 'archive' && !$archived) throw new DomainException('Ce colis ne figure pas dans les archives.');
        $code = (string) $parcel['archive_code'];
        if ($code === '' && $action !== 'restore') throw new DomainException('La référence du colis est manquante.');

        if ($action === 'delete') {
            if ($confirmation !== $code) throw new DomainException('Saisissez la référence exacte du colis pour confirmer.');
            $blocker = parcelDeletionBlocker($db, $source, $parcel);
            if ($blocker !== null) throw new DomainException('Suppression impossible. Vérifiez la dépendance suivante : ' . $blocker . '.');
            $db->prepare('INSERT INTO parcel_permanent_deletions (parcel_source, parcel_id, tracking_code, admin_id)
                VALUES (?, ?, ?, ?)')->execute([$source, $id, $code, $actor]);
            $db->prepare('DELETE FROM parcel_events WHERE parcel_source = ? AND parcel_id = ?')->execute([$source, $id]);
            $db->prepare('DELETE FROM historique WHERE code = ? AND (vendeur_id <=> ? OR vendeur_id IS NULL)')
                ->execute([$code, $parcel['vendeur_id']]);
            $db->prepare('DELETE FROM seller_parcel_archives WHERE parcel_source = ? AND expedition_id = ?')->execute([$source, $id]);
            $db->prepare("DELETE FROM $source WHERE id = ?")->execute([$id]);
        } elseif (!$archived || $action === 'restore') {
            $archiving = $action === 'archive';
            $when = $db->query('SELECT CURRENT_TIMESTAMP(6)')->fetchColumn();
            $db->prepare("UPDATE $source SET $flag = ?, last_operation_date = last_operation_date WHERE id = ?")
                ->execute([(int) $archiving, $id]);
            if ($archiving) {
                $db->prepare('INSERT INTO seller_parcel_archives (parcel_source, seller_id, expedition_id, tracking_code, archived_at, archived_by_role, archived_by_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$source, (int) $parcel['vendeur_id'], $id, $code, $when, $role, $actor]);
            } else {
                $db->prepare('UPDATE seller_parcel_archives SET restored_at = ?, restored_by_role = ?, restored_by_id = ?
                    WHERE parcel_source = ? AND expedition_id = ? AND restored_at IS NULL')->execute([$when, $role, $actor, $source, $id]);
            }
            parcelArchiveEvent($db, $source, $parcel, $archiving ? 'archived' : 'restored', $role, $actor, $when);
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
    return match ($action) {
        'archive' => 'Le colis a été déplacé vers « Archive Colis ».',
        'restore' => 'Le colis a été restauré dans les listes actives.',
        'delete' => 'Le colis et son historique ont été supprimés définitivement.',
    };
}

function parcelArchiveRespond(string $message, int $status, string $location): never
{
    if (str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $status === 200, 'message' => $message], JSON_THROW_ON_ERROR);
    } else {
        $_SESSION[$status === 200 ? 'success' : 'error'] = $message;
        header('Location: ' . $location, true, 303);
    }
    exit;
}
