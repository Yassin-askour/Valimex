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
        'frais_livraison_m' => $city['tariff_state'] === 'configured' ? $city['frais_livraison_m'] : null,
        'frais_livraison_a' => $city['tariff_state'] === 'configured' ? $city['frais_livraison_a'] : null,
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

function valimexDeliveryCityZone(PDO $pdo, int $cityId, int $selectedZone = 0): array
{
    $memberships = valimexDeliveryCityMemberships($pdo, $cityId);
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
    $zone = valimexDeliveryCityZone($pdo, $cityId, $selectedZone);
    $stmt = $pdo->prepare("SELECT city.id, city.name, city.reference, dest.zone_id AS zones_id, dest.zone_name AS zones_name,
        origin.id AS origin_id, origin.network_zone AS origin_zone,
        (origin.network_zone = dest.zone_id) AS same_zone,
        CASE WHEN s.frais_livraison_defaut > 0 THEN s.frais_livraison_defaut
             WHEN origin.network_zone = dest.zone_id THEN city.frais_livraison_m
             ELSE city.frais_livraison_a END AS livraison,
        IF(origin.network_zone = dest.zone_id, city.frais_retour_m, city.frais_retour_a) AS annulation,
        IF(origin.network_zone = dest.zone_id, city.frais_refus_m, city.frais_refus_a) AS refus,
        city.delai_min, city.delai_max, (s.frais_livraison_defaut > 0) AS personnalise
        FROM villes city JOIN vendeurs s ON s.id = ?
        CROSS JOIN (SELECT ? AS zone_id, ? AS zone_name) dest
        LEFT JOIN (SELECT v.id, COALESCE(v.zones_id,
            (SELECT MIN(d.zone_id) FROM delivery_zone_cities d JOIN zones z ON z.id = d.zone_id AND z.statu = 'Active'
                WHERE d.ville_id = v.id HAVING COUNT(*) = 1)) AS network_zone FROM villes v) origin ON origin.id = COALESCE(NULLIF(?, 0), (
            SELECT MIN(v.id) FROM villes v
            WHERE CASE WHEN s.ville_ramassage REGEXP '^[0-9]+$' THEN v.id = CAST(s.ville_ramassage AS UNSIGNED)
                ELSE v.name = s.ville_ramassage COLLATE utf8mb4_unicode_ci OR EXISTS (
                    SELECT 1 FROM ville_aliases a WHERE a.ville_id = v.id
                        AND a.alias COLLATE utf8mb4_unicode_ci = s.ville_ramassage
                ) END
            HAVING COUNT(*) = 1
        ))
        WHERE city.id = ? AND city.statu = 'Active' AND city.tariff_state = 'configured'" . ($lock ? ' LOCK IN SHARE MODE' : ''));
    $stmt->execute([$sellerId, $zone['id'], $zone['name'], $pickupCity, $cityId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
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
