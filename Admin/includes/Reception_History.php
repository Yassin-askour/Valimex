<?php
$historyPage = max(1, min(100000, (int) (is_string($_GET['historique'] ?? null) ? $_GET['historique'] : 1)));
$limit = 40;
$offset = ($historyPage - 1) * $limit;
$existing = $pdo->prepare("SELECT DISTINCT action FROM reception_events WHERE receipt_id = ? AND action IN ('created', 'closed')");
$existing->execute([$receipt['id']]);
$recorded = $existing->fetchAll(PDO::FETCH_COLUMN);

$historySql = 'SELECT id AS event_id, 3 AS source_order, happened_at, action, outcome, tracking_code, actor_name,
    previous_status, new_status, reason FROM reception_events WHERE receipt_id = ?';
$parameters = [$receipt['id']];
if (!in_array('created', $recorded, true) && $receipt['date_creation']) {
    // Include legacy entries before pagination so they follow the same order as the bon's audit events.
    $historySql .= " UNION ALL
        SELECT id, 2, happened_at, IF(kind = 'receipt_scan', 'scan', 'status'),
            IF(kind = 'receipt_scan', 'added', NULL), tracking_code,
            CONCAT(CASE actor_role WHEN 'courier' THEN 'Livreur' WHEN 'admin' THEN 'Admin' ELSE 'Compte' END,
                IF(actor_id IS NULL, '', CONCAT(' #', actor_id))),
            NULL, legacy_status, 'Suivi historique du colis.'
        FROM parcel_events WHERE receipt_ref = ? AND parcel_source = 'expeditions'
        AND happened_at < (SELECT applied_at FROM schema_migrations WHERE version = '017_parcel_reception.sql')
        AND (kind = 'receipt_scan' OR (kind = 'status' AND legacy_status IN ('Reçu Ville', 'Reçu Hub')))
        UNION ALL
        SELECT 0, 0, CAST(? AS DATETIME(6)), 'created', NULL, NULL, ?, NULL, NULL, 'Création et ouverture du bon historique.'";
    array_push($parameters, $reference, $receipt['date_creation'], $receipt['creator']);
    if (!in_array('closed', $recorded, true) && $receipt['date_enregistrement']) {
        $historySql .= " UNION ALL
            SELECT 0, 1, CAST(? AS DATETIME(6)), 'closed', NULL, NULL, ?, NULL, NULL, 'Clôture du bon historique.'";
        array_push($parameters, $receipt['date_enregistrement'], $receipt['closer']);
    }
}

$query = $pdo->prepare($historySql . ' ORDER BY happened_at DESC, event_id DESC, source_order DESC LIMIT ' . ($limit + 1) . ' OFFSET ' . $offset);
$query->execute($parameters);
$events = $query->fetchAll(PDO::FETCH_ASSOC);
$hasOlder = count($events) > $limit;
$events = array_slice($events, 0, $limit);

$labels = [
    'created' => ['ti-plus', 'Bon créé', 'blue'],
    'opened' => ['ti-lock-open', 'Bon ouvert', 'blue'],
    'closed' => ['ti-lock', 'Bon clôturé', 'purple'],
    'added' => ['ti-package', 'Colis ajouté', 'green'],
    'removed' => ['ti-arrow-back-up', 'Colis retiré', 'neutral'],
    'status' => ['ti-arrows-exchange', 'Statut de réception mis à jour', 'green'],
    'deleted' => ['ti-trash', 'Bon supprimé', 'neutral'],
    'remove_batch' => ['ti-list-check', 'Retrait traité', 'neutral'],
];
$scanLabels = [
    'added' => ['ti-circle-check', 'Scan accepté', 'green'],
    'duplicate' => ['ti-alert-triangle', 'Scan en double', 'amber'],
    'conflict' => ['ti-alert-triangle', 'Colis dans un autre bon', 'amber'],
    'duplicate_request' => ['ti-alert-triangle', 'Tentative déjà utilisée', 'amber'],
    'obsolete' => ['ti-alert-triangle', 'Tentative déjà traitée', 'amber'],
    'not_found' => ['ti-circle-x', 'Colis introuvable', 'red'],
    'ineligible' => ['ti-circle-x', 'Colis refusé à la réception', 'red'],
    'invalid' => ['ti-circle-x', 'Code de suivi invalide', 'red'],
    'closed' => ['ti-circle-x', 'Scan refusé · bon indisponible', 'red'],
    'error' => ['ti-circle-x', 'Échec du scan', 'red'],
];
?>
<?php if (!$events): ?>
    <p class="receipt-empty">Aucun événement enregistré sur cette page.</p>
<?php else: ?>
    <div class="receipt-history-scroll" tabindex="0" role="region" aria-labelledby="receipt-history-title">
        <ol class="receipt-timeline">
            <?php foreach ($events as $event):
                [$icon, $label, $tone] = $event['action'] === 'scan'
                    ? ($scanLabels[$event['outcome'] ?? ''] ?? ['ti-barcode', 'Scan enregistré', 'neutral'])
                    : ($labels[$event['action']] ?? ['ti-info-circle', 'Événement enregistré', 'neutral']);
                $before = $event['previous_status'];
                $after = $event['new_status'];
                $timestamp = $event['happened_at'];
                ?>
                <li data-tone="<?= $tone ?>">
                    <span class="receipt-event-icon"><i class="ti <?= $icon ?>" aria-hidden="true"></i></span>
                    <div>
                        <div class="receipt-event-title">
                            <strong><?= parcelText($label) ?></strong>
                            <?php if ($event['tracking_code']): ?><span class="receipt-event-code"><?= parcelText($event['tracking_code']) ?></span><?php endif; ?>
                        </div>
                        <p class="receipt-event-meta"><time datetime="<?= parcelText(str_replace(' ', 'T', $timestamp)) ?>"><?= parcelText(date('d/m/Y H:i:s', strtotime($timestamp))) ?></time>
                            <span aria-hidden="true">·</span> <?= parcelText($event['actor_name'] ?: 'Auteur non enregistré') ?></p>
                        <?php if ($before || $after): ?>
                            <p class="receipt-event-detail"><?php if ($before): ?><?= parcelText(parcelStatusView($before)['label']) ?><?php endif; ?>
                                <?php if ($before && $after): ?>→<?php endif; ?>
                                <?php if ($after): ?><?= parcelText(parcelStatusView($after)['label']) ?><?php endif; ?></p>
                        <?php endif; ?>
                        <?php if ($event['reason']): ?><p class="receipt-event-detail text-muted"><?= parcelText($event['reason']) ?></p><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
<?php endif; ?>
<?php if ($historyPage > 1 || $hasOlder): ?>
    <nav class="d-flex flex-wrap gap-2 mt-3" aria-label="Pages de l’historique">
        <?php if ($hasOlder): ?><a class="btn btn-sm btn-outline-primary" href="<?= parcelText($receiptUrl . '&historique=' . ($historyPage + 1) . '#receipt-history') ?>">Événements plus anciens</a><?php endif; ?>
        <?php if ($historyPage > 1): ?><a class="btn btn-sm btn-outline-primary" href="<?= parcelText($receiptUrl . '&historique=' . ($historyPage - 1) . '#receipt-history') ?>">Événements plus récents</a><?php endif; ?>
    </nav>
<?php endif; ?>
