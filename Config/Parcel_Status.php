<?php

const PARCEL_RECEIPT_LABELS = ['Reçu Ville' => 'Reçu en ville', 'Reçu Hub' => 'Reçu au hub'];

function parcelSetActor(PDO $pdo, string $role, int $id): void
{
    $pdo->prepare('SET @parcel_role = CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci, @parcel_actor_id = ?')
        ->execute([$role, $id]);
}

function parcelStatusKey(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');
    return strtr($value, ['à' => 'a', 'â' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u']);
}

function parcelCatalog(): array
{
    global $pdo;
    static $catalog;
    if ($catalog === null) {
        $statuses = $pdo->query('SELECT s.*, p.background, p.foreground, p.chart_color
            FROM parcel_statuses s JOIN parcel_status_palette p ON p.tone = s.tone ORDER BY s.sort_order')
            ->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $aliases = [];
        foreach ($pdo->query('SELECT * FROM parcel_status_aliases') as $alias) {
            $aliases[parcelStatusKey($alias['legacy_status'])] = $alias;
        }
        $catalog = ['statuses' => $statuses, 'aliases' => $aliases];
    }
    return $catalog;
}

function parcelStatusCode(string $status): string
{
    $catalog = parcelCatalog();
    return isset($catalog['statuses'][$status]) ? $status
        : ($catalog['aliases'][parcelStatusKey($status)]['status_code'] ?? 'legacy');
}

function parcelStatusView(string $status, string $legacy = ''): array
{
    $code = parcelStatusCode($status);
    $view = parcelCatalog()['statuses'][$code];
    if ($code === 'at_hub') {
        $view['label'] = PARCEL_RECEIPT_LABELS[$legacy ?: $status] ?? $view['label'];
    }
    if ($code === 'legacy') {
        $raw = $legacy !== '' ? $legacy : $status;
        if ($raw !== '' && $raw !== 'legacy') {
            $view['label'] = $raw;
        }
    }
    $view['code'] = $code;
    $token = '--parcel-' . $view['tone'];
    $view['style'] = "background-color:var($token-background,{$view['background']})!important;"
        . "color:var($token-foreground,{$view['foreground']})!important";
    return $view;
}

function parcelText($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function parcelStatusStyle(string $status): string
{
    return parcelStatusView($status)['style'];
}

function parcelTransitionAllowed(PDO $pdo, string $role, string $from, string $to): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM parcel_transitions WHERE actor_role = ? AND from_code = ? AND to_code = ?');
    $stmt->execute([$role, $from, $to]);
    return (bool) $stmt->fetchColumn();
}

function parcelStatusBadge(string $status, string $legacy = '', string $classes = '', string $icon = ''): string
{
    $view = parcelStatusView($status, $legacy);
    return '<span class="badge ' . parcelText($classes) . '" data-parcel-status="' . parcelText($view['code'])
        . '" style="' . parcelText(parcelStatusStyle($view['code'])) . '">'
        . ($icon === '' ? '' : '<i class="ti ' . parcelText($icon) . '" aria-hidden="true"></i>')
        . parcelText($view['label']) . '</span>';
}

function parcelStatusOptions(?string $selected, bool $includeReturns = true): string
{
    $code = $selected !== null ? parcelStatusCode($selected) : '';
    $html = '';
    if ($includeReturns) {
        $html .= '<option value="Retour_Tout"' . ($selected === 'Retour_Tout' ? ' selected' : '') . '>Tous les retours</option>';
    }
    foreach (parcelCatalog()['statuses'] as $key => $state) {
        $html .= '<option value="' . parcelText($key) . '"'
            . (($code === $key && $selected !== 'Retour_Tout') ? ' selected' : '') . '>' . parcelText($state['label']) . '</option>';
    }
    return $html;
}

function parcelStatusFilter(string $value, array &$params, string $tableAlias = ''): string
{
    $prefix = $tableAlias !== '' ? $tableAlias . '.' : '';
    if ($value === 'Retour_Tout') {
        $keys = [];
        foreach (parcelCatalog()['statuses'] as $code => $state) {
            if ($state['phase'] === 'return' || in_array($code, ['delivery_issue','postponed','refused','cancelled'], true)) {
                $key = ':return_status_' . count($keys);
                $params[$key] = $code;
                $keys[] = $key;
            }
        }
        return " AND {$prefix}status_code IN (" . implode(',', $keys) . ')';
    }
    $code = parcelStatusCode($value);
    if ($code === 'legacy' && $value !== 'legacy') {
        $params[':legacy_parcel_status'] = $value;
        return " AND {$prefix}statut = :legacy_parcel_status";
    }
    $params[':main_parcel_status'] = $code;
    return " AND {$prefix}status_code = :main_parcel_status";
}

function parcelEventDescription(string $raw, string $kind): string
{
    $labels = [
        'stock_created' => 'Colis créé depuis le stock disponible.',
        'receipt_scan' => 'Colis scanné sur le bon de réception.',
        'dispatch_assignment' => 'Affectation au bon de distribution.',
        'courier_assignment' => 'Livreur de distribution modifié.',
        'return_manifest' => 'Colis ajouté à un bon de retour.',
        'recipient_details' => 'Coordonnées de livraison mises à jour.',
        'rescheduled' => 'Nouvelle date de livraison enregistrée.',
        'document_change' => 'Référence opérationnelle modifiée.',
        'archived' => 'Colis déplacé vers les archives.',
        'restored' => 'Colis restauré dans les listes actives.',
    ];
    return $labels[$kind] ?? PARCEL_RECEIPT_LABELS[$raw] ?? parcelCatalog()['aliases'][parcelStatusKey($raw)]['event_label']
        ?? 'Activité enregistrée dans le suivi.';
}

function parcelTrackingTimeline(PDO $pdo, array $parcel, bool $staff = false, bool $includeArchiveEvents = false): array
{
    $source = $parcel['source'] ?? 'expeditions';
    $tracking = $parcel['tracking_code'] ?? $parcel['colis_id'];
    $visibility = $includeArchiveEvents ? "(customer_visible = 1 OR kind IN ('archived', 'restored'))" : 'customer_visible = 1';
    $stmt = $pdo->prepare('SELECT * FROM parcel_events WHERE parcel_source = ? AND parcel_id = ?'
        . ($staff ? '' : ' AND ' . $visibility) . ' ORDER BY happened_at DESC, id DESC');
    $stmt->execute([$source, $parcel['id']]);
    $timeline = [];
    $seenStates = [];
    foreach ($stmt as $row) {
        $state = $row['status_code'];
        $raw = $row['legacy_status'];
        $occurred = $row['happened_at'];
        $archiveEvent = in_array($row['kind'], ['archived', 'restored'], true);
        if (!$archiveEvent) $seenStates[parcelStatusKey($raw)][] = count($timeline);
        $hasLocation = !empty($row['hub_id']) || in_array($state, ['out_for_delivery','postponed','delivery_issue','delivered','refused'], true);
        $row['date_text'] = date('d/m/Y H:i', strtotime($occurred));
        $row['statu'] = $raw;
        $row['description'] = parcelEventDescription($raw, $row['kind']);
        $row['location'] = $hasLocation ? ($staff ? ($row['hub_name'] ?: $row['city'])
            : (!empty($row['hub_id']) && $row['city'] ? 'Dépôt de ' . $row['city'] : $row['city'])) : '';
        $row['commentaire'] = $staff ? ($row['note'] ?? '') : '';
        $row['action_par'] = $staff ? $row['actor_role'] . ($row['actor_id'] ? ' #' . $row['actor_id'] : '') : '';
        if (!$staff && $archiveEvent) {
            $row['action_par'] = $row['actor_role'] === 'admin' ? 'Administration' : 'Vendeur';
        }
        $row['fille'] = null;
        $row['timestamp'] = strtotime($occurred);
        $timeline[] = $row;
    }

    $legacy = $pdo->prepare('SELECT id, statu, fille, date_text, creation_date, action_par, commentaire
        FROM historique WHERE code = ? AND (vendeur_id = ? OR vendeur_id IS NULL) ORDER BY creation_date DESC, id DESC');
    $legacy->execute([$tracking, $parcel['vendeur_id']]);
    foreach ($legacy as $row) {
        $key = parcelStatusKey($row['statu']);
        $alias = parcelCatalog()['aliases'][$key] ?? null;
        $when = strtotime($row['creation_date']);
        foreach ($seenStates[$key] ?? [] as $index) {
            if (abs($timeline[$index]['timestamp'] - $when) >= 3) {
                continue;
            }
            if (!$staff) {
                continue 2;
            }
            // The proof handler also writes a compatibility row for the same event.
            if ($row['fille'] && !$timeline[$index]['fille'] && in_array($timeline[$index]['kind'], ['status', 'rescheduled'], true)
                && trim((string) $row['commentaire']) === trim($timeline[$index]['commentaire'])) {
                $timeline[$index]['fille'] = $row['fille'];
                continue 2;
            }
        }
        $row['timestamp'] = $when;
        $row['date_text'] = date('d/m/Y H:i', $when);
        $row['status_code'] = $alias['status_code'] ?? 'legacy';
        $row['description'] = $staff && !$alias ? 'Journal historique' : parcelEventDescription($row['statu'], '');
        $row['location'] = '';
        if (!$staff) {
            if (!$alias || !$alias['customer_visible']) {
                $row['status_code'] = 'legacy';
                $row['statu'] = '';
                $row['description'] = 'Événement historique enregistré.';
            }
            $row['action_par'] = $row['commentaire'] = '';
            $row['fille'] = null;
        }
        $timeline[] = $row;
    }
    usort($timeline, static fn ($a, $b) => [$b['timestamp'],$b['id']] <=> [$a['timestamp'],$a['id']]);
    return $timeline;
}

