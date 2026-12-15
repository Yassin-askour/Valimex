<?php

require_once __DIR__ . '/City_Reference.php';

const VALIMEX_ACTIVE_HUBS = "statut IN ('Active', 'Activer')";

function valimexLocationId(mixed $value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) ?: 0;
}

function valimexHubIsActive(?string $status): bool
{
    return in_array($status, ['Active', 'Activer'], true);
}

function valimexCityKey(string $name): string
{
    $name = Normalizer::normalize(mb_strtolower($name), Normalizer::FORM_KD) ?: $name;
    $name = preg_replace('/\p{M}+/u', '', $name);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name));
}

function valimexCityCatalog(PDO $pdo, bool $activeOnly = true, ?int $includeCity = null): array
{
    $where = $activeOnly ? "WHERE (v.statu = 'Active' OR v.id = " . (int) $includeCity . ')' : '';
    $rows = $pdo->query("SELECT v.*, v.name AS ville_name, z.name AS zone_name,
        IF(COUNT(*) OVER (PARTITION BY v.name) > 1, CONCAT(v.name, ' · ', COALESCE(z.name, 'Sans zone'), ' #', v.id), v.name) AS city_label
        FROM villes v LEFT JOIN zones z ON z.id = v.zones_id $where ORDER BY v.name, v.id")->fetchAll(PDO::FETCH_ASSOC);
    $aliases = [];
    foreach ($pdo->query('SELECT ville_id, alias FROM ville_aliases ORDER BY ville_id, alias') as $alias) {
        $aliases[$alias['ville_id']][] = $alias['alias'];
    }
    $memberships = [];
    foreach ($pdo->query('SELECT d.ville_id, z.id, COALESCE(z.delivery_source_name, z.name) AS name, z.statu
        FROM delivery_zone_cities d JOIN zones z ON z.id = d.zone_id ORDER BY name, z.id') as $zone) {
        $memberships[$zone['ville_id']][] = ['id' => (int) $zone['id'], 'name' => $zone['name'], 'active' => $zone['statu'] === 'Active'];
    }
    foreach ($rows as &$city) {
        $city['aliases'] = $aliases[$city['id']] ?? [];
        $city['search_names'] = [...$city['aliases'], $city['reference']];
        $city['delivery_zones'] = $memberships[$city['id']] ?? [];
        $city['delivery_zone_ids'] = $city['delivery_zones'] ? array_column($city['delivery_zones'], 'id')
            : ($city['zones_id'] === null ? [] : [(int) $city['zones_id']]);
    }
    return $rows;
}

function valimexCityIndex(array $cities, bool $includeReferences = true): array
{
    $index = [];
    foreach ($cities as $city) {
        foreach ([$city['name'], ...($includeReferences ? $city['search_names'] : $city['aliases'])] as $name) {
            $index[valimexCityKey($name)][$city['id']] = $city;
        }
    }
    return $index;
}

function valimexDeliveryZones(PDO $pdo): array
{
    return $pdo->query("SELECT z.id, COALESCE(z.delivery_source_name, z.name) AS name FROM zones z WHERE z.statu = 'Active' AND (
        EXISTS (SELECT 1 FROM delivery_zone_cities d JOIN villes v ON v.id = d.ville_id AND v.statu = 'Active' WHERE d.zone_id = z.id)
        OR EXISTS (SELECT 1 FROM villes v WHERE v.zones_id = z.id AND v.statu = 'Active'
            AND NOT EXISTS (SELECT 1 FROM delivery_zone_cities d WHERE d.ville_id = v.id)))
        ORDER BY name, z.id")->fetchAll(PDO::FETCH_ASSOC);
}

function valimexDraftDeliveryZoneId(?array $city): ?int
{
    $zones = $city['delivery_zone_ids'] ?? [];
    return count($zones) === 1 ? $zones[0] : null;
}

function valimexBulkCityCatalog(PDO $pdo): array
{
    return array_map(static fn ($city) => [
        'ville_name' => $city['name'],
        'aliases' => $city['search_names'],
        'frais_livraison_m' => valimexCityDeliveryFee($city, 'same'),
        'frais_livraison_a' => valimexCityDeliveryFee($city, 'other'),
    ], valimexCityCatalog($pdo));
}

function valimexDeliveryCityMemberships(PDO $pdo, int $cityId, bool $lock = false): array
{
    $lockClause = $lock ? ' LOCK IN SHARE MODE' : '';
    $query = $pdo->prepare("SELECT z.id, COALESCE(z.delivery_source_name, z.name) AS name, z.name AS internal_name, z.statu FROM delivery_zone_cities d
        JOIN zones z ON z.id = d.zone_id WHERE d.ville_id = ? ORDER BY z.id" . $lockClause);
    $query->execute([$cityId]);
    $memberships = $query->fetchAll(PDO::FETCH_ASSOC);
    if (!$memberships) {
        $query = $pdo->prepare('SELECT z.id, z.name, z.name AS internal_name, z.statu FROM villes v JOIN zones z ON z.id = v.zones_id WHERE v.id = ?' . $lockClause);
        $query->execute([$cityId]);
        $memberships = $query->fetchAll(PDO::FETCH_ASSOC);
    }
    return $memberships;
}

function valimexDeliveryCityZone(PDO $pdo, int $cityId, int $selectedZone = 0, bool $lock = false): array
{
    $memberships = valimexDeliveryCityMemberships($pdo, $cityId, $lock);
    if (!$memberships && !$selectedZone) return ['id' => null, 'name' => null];
    $eligible = array_values(array_filter($memberships, static fn ($zone) => $zone['statu'] === 'Active'
        && (!$selectedZone || (int) $zone['id'] === $selectedZone)));
    if (count($eligible) === 1) return $eligible[0];
    throw new DomainException(count($eligible) > 1
        ? 'Sélectionnez la zone de livraison correspondant à cette ville.'
        : 'La ville sélectionnée ne fait pas partie de cette zone de livraison active.');
}

function valimexDeliveryRate(PDO $pdo, int $sellerId, int $cityId, bool $lock = false, int $selectedZone = 0, int $pickupCity = 0): ?array
{
    return valimexCityDeliveryQuote($pdo, $sellerId, $cityId, $lock, $selectedZone, $pickupCity)['rate'];
}

function valimexCityDeliveryState(array $city, string $case): string
{
    return $city['tariff_' . $case . '_state'] ?? $city['tariff_state'];
}

function valimexCityDeliveryFee(array $city, string $case): ?int
{
    $fee = $city[$case === 'same' ? 'frais_livraison_m' : 'frais_livraison_a'];
    return valimexCityDeliveryState($city, $case) === 'configured' && $fee !== null && $fee >= 0 ? (int) $fee : null;
}

function valimexAutomaticCityDeliveryZone(PDO $pdo, array $city, bool $lock, string $preferred = ''): ?array
{
    $zones = array_values(array_filter(valimexDeliveryCityMemberships($pdo, (int) $city['id'], $lock),
        static fn (array $zone): bool => $zone['statu'] === 'Active'));
    if (count($zones) <= 1) return $zones[0] ?? null;

    if ($preferred !== '') {
        $key = valimexCityKey($preferred);
        $matches = array_values(array_filter($zones, static fn (array $zone): bool => in_array($key,
            [(string) $zone['id'], valimexCityKey($zone['name']), valimexCityKey($zone['internal_name'])], true)));
        if (count($matches) === 1) return $matches[0];
    }
    foreach ($zones as $zone) {
        if ((int) $city['zones_id'] === (int) $zone['id']) return $zone;
    }
    return null;
}

function valimexPickupCity(PDO $pdo, string $selection, bool $lock): ?array
{
    if ($selection === '') return null;
    $lockClause = $lock ? ' LOCK IN SHARE MODE' : '';
    if ($id = valimexLocationId($selection)) {
        $stmt = $pdo->prepare("SELECT id, zones_id FROM villes WHERE id = ? AND statu = 'Active'" . $lockClause);
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare("SELECT v.id, v.zones_id FROM villes v WHERE v.statu = 'Active'
            AND (v.name = ? OR v.reference = ? OR EXISTS (
                SELECT 1 FROM ville_aliases a WHERE a.ville_id = v.id AND a.alias = ?
            )) LIMIT 2" . $lockClause);
        $stmt->execute([$selection, $selection, $selection]);
    }
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return count($matches) === 1 ? $matches[0] : null;
}

function valimexCityDeliveryQuote(PDO $pdo, int $sellerId, int $cityId, bool $lock = false, int $selectedZone = 0, int $pickupCity = 0): array
{
    $quote = ['fees' => ['same' => null, 'other' => null], 'applied' => null, 'personnalise' => false, 'rate' => null, 'message' => null];
    $stmt = $pdo->prepare("SELECT c.*, s.frais_livraison_defaut, s.ville_ramassage, s.zone_ramassage
        FROM villes c JOIN vendeurs s ON s.id = ? WHERE c.id = ? AND c.statu = 'Active'" . ($lock ? ' LOCK IN SHARE MODE' : ''));
    $stmt->execute([$sellerId, $cityId]);
    $city = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$city) {
        $quote['message'] = 'Sélectionnez une ville de livraison active.';
        return $quote;
    }

    $override = $city['frais_livraison_defaut'] > 0 ? $city['frais_livraison_defaut'] : null;
    foreach (['same', 'other'] as $case) {
        if (($fee = valimexCityDeliveryFee($city, $case)) !== null) $quote['fees'][$case] = $override ?? $fee;
    }

    $pickup = valimexPickupCity($pdo, $pickupCity ? (string) $pickupCity : trim((string) $city['ville_ramassage']), $lock);
    if (!$pickup) {
        $quote['message'] = 'La ville de ramassage doit être renseignée ou confirmée avant de calculer le tarif.';
        return $quote;
    }
    $sameCity = (int) $pickup['id'] === (int) $city['id'];
    $case = $sameCity ? 'same' : 'other';
    if ($quote['fees'][$case] === null) {
        $label = $sameCity ? 'Même ville' : 'Autre ville';
        $quote['message'] = valimexCityDeliveryState($city, $case) === 'review'
            ? "Le tarif « $label » doit être vérifié par l’administration."
            : "Le tarif « $label » doit être configuré par l’administration.";
        return $quote;
    }

    $destination = $selectedZone ? valimexDeliveryCityZone($pdo, $cityId, $selectedZone, $lock)
        : valimexAutomaticCityDeliveryZone($pdo, $city, $lock);
    $origin = valimexAutomaticCityDeliveryZone($pdo, $pickup, $lock, $pickupCity ? '' : trim((string) $city['zone_ramassage']));
    $sameZone = $origin && $destination && (int) $origin['id'] === (int) $destination['id'];
    // Return and refusal keep their existing zone-based selection.
    $suffix = $sameZone ? 'm' : 'a';
    $quote['applied'] = $case;
    $quote['personnalise'] = $override !== null;
    $quote['rate'] = [
        'id' => $city['id'], 'name' => $city['name'], 'reference' => $city['reference'],
        'zones_id' => $destination['id'] ?? null, 'zones_name' => $destination['name'] ?? null,
        'origin_id' => $pickup['id'], 'origin_zone' => $origin['id'] ?? null,
        'same_city' => $sameCity, 'same_zone' => $sameZone, 'livraison' => $quote['fees'][$case],
        'annulation' => $city['frais_retour_' . $suffix], 'refus' => $city['frais_refus_' . $suffix],
        'delai_min' => $city['delai_min'], 'delai_max' => $city['delai_max'], 'personnalise' => $quote['personnalise'],
    ];
    return $quote;
}

function valimexRequireDeliveryCity(PDO $pdo, int $cityId): array
{
    $query = $pdo->prepare("SELECT v.id, v.name, v.reference, v.zones_id, z.name AS zone_name
        FROM villes v LEFT JOIN zones z ON z.id = v.zones_id WHERE v.id = ? AND v.statu = 'Active'"
        . ($pdo->inTransaction() ? ' LOCK IN SHARE MODE' : ''));
    $query->execute([$cityId]);
    $city = $query->fetch(PDO::FETCH_ASSOC);
    if (!$city) {
        throw new DomainException('Sélectionnez une ville de livraison active.');
    }
    return $city;
}

function valimexHubLocation(PDO $pdo, int $hubId, bool $activeOnly): ?array
{
    $query = $pdo->prepare("SELECT h.id, h.nom, h.zone_id, COALESCE(z.name, h.zone) AS zone
        FROM hubs h LEFT JOIN zones z ON z.id = h.zone_id WHERE h.id = ?"
        . ($activeOnly ? ' AND h.' . VALIMEX_ACTIVE_HUBS : '')
        . ($pdo->inTransaction() ? ' FOR UPDATE' : ''));
    $query->execute([$hubId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function valimexRequireActiveHub(PDO $pdo, int $hubId, ?int $zoneId = null): array
{
    $hub = valimexHubLocation($pdo, $hubId, true);
    if (!$hub || ($zoneId !== null && (int) $hub['zone_id'] !== $zoneId)) {
        throw new DomainException('Sélectionnez un hub actif dans la zone indiquée.');
    }
    return $hub;
}

function valimexRequireNoActiveHubs(PDO $pdo, string $column, int $id): void
{
    $query = $pdo->prepare("SELECT id FROM hubs WHERE $column = ? AND " . VALIMEX_ACTIVE_HUBS . ' LIMIT 1');
    $query->execute([$id]);
    if ($query->fetchColumn()) {
        throw new DomainException('Désactivez d’abord les hubs actifs rattachés à cet emplacement.');
    }
}

function valimexHubHasReferences(PDO $pdo, int $hubId): bool
{
    // Include legacy documents and tracking history, even when a parcel has since changed hubs.
    $tables = [
        'livreurs', 'expeditions', 'colis', 'parcel_events', 'bons_reception',
        'bon_distribution', 'bon', 'bons_retour_livreur', 'bons_retour_vendeur',
        'bons_verification', 'bons_paiement_livreur',
    ];
    foreach ($tables as $table) {
        $query = $pdo->prepare("SELECT 1 FROM $table WHERE hub_id = ? LIMIT 1");
        $query->execute([$hubId]);
        if ($query->fetchColumn()) {
            return true;
        }
    }
    return false;
}
