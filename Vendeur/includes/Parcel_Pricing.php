<?php

function sellerStockPhoto(string $photo): ?string
{
    return $photo === '' || strcasecmp($photo, 'Stock.png') === 0
        ? null : Cdn_URL_ . 'doc/Stock/' . rawurlencode(basename($photo));
}

function sellerParcelZone(PDO $pdo, array $city, string $pickupZone = ''): ?array
{
    $zones = array_filter(valimexDeliveryCityMemberships($pdo, (int) $city['id'], $pdo->inTransaction()),
        static fn (array $zone): bool => $zone['statu'] === 'Active');
    if (count($zones) <= 1) {
        return reset($zones) ?: null;
    }
    if ($pickupZone !== '') {
        $key = valimexCityKey($pickupZone);
        $matches = array_filter($zones, static fn (array $zone): bool => in_array($key,
            [(string) $zone['id'], valimexCityKey($zone['name']), valimexCityKey($zone['internal_name'])], true));
        if (count($matches) === 1) {
            return reset($matches);
        }
        return null;
    }
    foreach ($zones as $zone) {
        if ((int) $city['zones_id'] === (int) $zone['id']) {
            return $zone;
        }
    }
    return null;
}

function sellerParcelPickupCity(PDO $pdo, string $selection, string $lock): ?array
{
    if ($selection === '') {
        return null;
    }
    if ($id = valimexLocationId($selection)) {
        $stmt = $pdo->prepare("SELECT id, zones_id FROM villes WHERE id = ? AND statu = 'Active'" . $lock);
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare("SELECT v.id, v.zones_id FROM villes v WHERE v.statu = 'Active'
            AND (v.name = ? OR v.reference = ? OR EXISTS (
                SELECT 1 FROM ville_aliases a WHERE a.ville_id = v.id AND a.alias = ?
            )) LIMIT 2" . $lock);
        $stmt->execute([$selection, $selection, $selection]);
    }
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return count($matches) === 1 ? $matches[0] : null;
}

function sellerParcelPricing(PDO $pdo, int $sellerId, int $cityId): array
{
    $quote = ['fees' => ['same' => null, 'other' => null], 'applied' => null, 'personnalise' => false, 'rate' => null, 'message' => null];
    $lock = $pdo->inTransaction() ? ' LOCK IN SHARE MODE' : '';
    $stmt = $pdo->prepare("SELECT c.id, c.name, c.reference, c.zones_id, c.tariff_state,
        c.frais_livraison_m, c.frais_livraison_a, c.frais_retour_m, c.frais_retour_a,
        c.frais_refus_m, c.frais_refus_a, c.delai_min, c.delai_max,
        s.frais_livraison_defaut, s.ville_ramassage, s.zone_ramassage
        FROM villes c JOIN vendeurs s ON s.id = ? WHERE c.id = ? AND c.statu = 'Active'" . $lock);
    $stmt->execute([$sellerId, $cityId]);
    $city = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$city) {
        $quote['message'] = 'Sélectionnez une ville de livraison active.';
        return $quote;
    }
    if ($city['tariff_state'] !== 'configured') {
        $quote['message'] = 'Les tarifs de cette ville doivent être configurés ou confirmés par l’administration.';
        return $quote;
    }
    $override = $city['frais_livraison_defaut'];
    $quote['personnalise'] = $override > 0;
    foreach (['same' => 'frais_livraison_m', 'other' => 'frais_livraison_a'] as $key => $column) {
        $fee = $quote['personnalise'] ? $override : $city[$column];
        $quote['fees'][$key] = $fee !== null && $fee >= 0 ? $fee : null;
    }

    $pickup = sellerParcelPickupCity($pdo, trim((string) $city['ville_ramassage']), $lock);
    $pickupZone = $pickup ? sellerParcelZone($pdo, $pickup, trim((string) $city['zone_ramassage'])) : null;
    if (!$pickupZone) {
        $quote['message'] = 'La ville ou la zone de ramassage de votre boutique doit être confirmée par l’administration.';
        return $quote;
    }
    $destination = sellerParcelZone($pdo, $city);
    if (!$destination) {
        $quote['message'] = 'La zone de livraison de cette ville doit être confirmée par l’administration.';
        return $quote;
    }

    $sameZone = (int) $pickupZone['id'] === (int) $destination['id'];
    $case = $sameZone ? 'same' : 'other';
    $suffix = $sameZone ? 'm' : 'a';
    $fee = $quote['fees'][$case];
    $returnFee = $city['frais_retour_' . $suffix];
    $refusalFee = $city['frais_refus_' . $suffix];
    if (in_array(null, [$fee, $returnFee, $refusalFee], true)) {
        $quote['message'] = 'La grille tarifaire applicable à cette ville doit être complétée par l’administration.';
        return $quote;
    }
    $quote['applied'] = $case;
    $quote['rate'] = [
        'id' => $city['id'], 'name' => $city['name'], 'reference' => $city['reference'],
        'zones_id' => $destination['id'], 'zones_name' => $destination['name'],
        'origin_id' => $pickup['id'], 'origin_zone' => $pickupZone['id'], 'livraison' => $fee,
        'annulation' => $returnFee, 'refus' => $refusalFee, 'delai_min' => $city['delai_min'], 'delai_max' => $city['delai_max'],
    ];
    return $quote;
}

