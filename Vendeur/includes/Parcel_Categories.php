<?php

const SELLER_LEGACY_TRANSIT_STATUS = 'En Voyage';

function sellerParcelCategories(): array
{
    return [
        'tous' => ['Tous les colis', 'ti-package'],
        'en-cours' => ['En cours', 'ti-truck-delivery'],
        'livres' => ['Livrés', 'ti-package'],
        'retours' => ['Retours', 'ti-arrow-back-up'],
        'brouillons' => ['Brouillons', 'ti-file-pencil'],
    ];
}

function sellerParcelStatusCategory(string $code, string $legacy = ''): string
{
    $phase = parcelCatalog()['statuses'][$code]['phase'] ?? '';
    return match (true) {
        $code === 'draft' => 'brouillons',
        $code === 'delivered' => 'livres',
        in_array($code, ['cancelled', 'refused'], true) || $phase === 'return' => 'retours',
        in_array($code, ['created', 'in_transit'], true)
            || in_array($phase, ['pickup', 'hub', 'transit', 'delivery'], true)
            || ($code === 'legacy' && parcelStatusKey($legacy) === parcelStatusKey(SELLER_LEGACY_TRANSIT_STATUS)) => 'en-cours',
        default => 'tous',
    };
}

function sellerParcelListSelection(mixed $category, mixed $status): array
{
    $category = is_string($category) && isset(sellerParcelCategories()[$category]) ? $category : 'tous';
    $status = is_string($status) ? mb_substr($status, 0, 60) : '';
    if ($status === 'Retour_Tout') return ['retours', ''];
    if ($category !== 'tous' && $status !== '' && sellerParcelStatusCategory(parcelStatusCode($status), $status) !== $category) {
        $status = '';
    }
    return [$category, $status];
}

function sellerParcelCategoryFilter(string $category, array &$params): string
{
    if ($category === 'tous') return '';
    $keys = [];
    foreach (array_keys(parcelCatalog()['statuses']) as $code) {
        if (sellerParcelStatusCategory($code) !== $category) continue;
        $key = ':category_status_' . count($keys);
        $params[$key] = $code;
        $keys[] = $key;
    }
    $filter = $keys ? 'status_code IN (' . implode(', ', $keys) . ')' : '0 = 1';
    if ($category === 'en-cours') {
        $params[':category_transit_legacy'] = SELLER_LEGACY_TRANSIT_STATUS;
        $filter .= " OR (status_code = 'legacy' AND statut = :category_transit_legacy)";
    }
    return ' AND (' . $filter . ')';
}

function sellerParcelStatusOptions(string $category, string $selected): string
{
    $options = [];
    foreach (parcelCatalog()['statuses'] as $code => $status) {
        if ($category === 'tous' || sellerParcelStatusCategory($code) === $category) {
            $options[$code] = $status['label'];
        }
    }
    if ($category === 'en-cours') $options[SELLER_LEGACY_TRANSIT_STATUS] = SELLER_LEGACY_TRANSIT_STATUS;
    $selectedCode = parcelStatusCode($selected);
    if ($selected !== '' && $selectedCode === 'legacy' && $selected !== 'legacy') {
        $options[$selected] = $selected;
        $selectedCode = $selected;
    }
    $html = '';
    foreach ($options as $value => $label) {
        $html .= '<option value="' . parcelText($value) . '"' . ($selected !== '' && $value === $selectedCode ? ' selected' : '')
            . '>' . parcelText($label) . '</option>';
    }
    return $html;
}

function sellerParcelStatusIcon(string $code, string $legacy = ''): string
{
    return match ($code) {
        'draft', 'import_edit' => 'ti-file-pencil',
        'pickup_requested', 'pickup_assigned' => 'ti-clock',
        'picked_up', 'in_transit', 'out_for_delivery' => 'ti-truck-delivery',
        'at_hub' => 'ti-building-warehouse',
        'delivery_issue' => 'ti-alert-circle',
        'postponed' => 'ti-calendar-time',
        'delivered' => 'ti-circle-check',
        'refused', 'cancelled' => 'ti-circle-x',
        'return_received', 'return_requested', 'return_prepared', 'returned', 'returned_to_stock' => 'ti-arrow-back-up',
        'legacy' => sellerParcelStatusCategory($code, $legacy) === 'en-cours' ? 'ti-truck-delivery' : 'ti-package',
        default => 'ti-package',
    };
}

function sellerParcelStatusBadge(string $status, string $legacy = '', string $classes = ''): string
{
    return parcelStatusBadge($status, $legacy, $classes, sellerParcelStatusIcon(parcelStatusCode($status), $legacy ?: $status));
}
