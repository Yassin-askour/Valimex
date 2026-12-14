<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../Config/Database.php';
require __DIR__ . '/../Config/Locations.php';
require_once __DIR__ . '/../Config/City_Reference.php';

$options = getopt('', ['database:', 'report:', 'help']);
if (isset($options['help'])) {
    echo "php database/import-forcelog-zones.php [--database=valimex_test_name] [--report=report-directory]\n";
    exit;
}
$schema = $options['database'] ?? 'valimex';
if (!is_string($schema) || !preg_match('/^valimex(?:_test_[a-zA-Z0-9_]{1,48})?$/D', $schema)) {
    fwrite(STDERR, "Choose valimex or a valimex_test_<name> schema.\n");
    exit(1);
}
$reportDir = $options['report'] ?? null;
if ($reportDir !== null && !is_dir($reportDir)) throw new RuntimeException('The report directory must exist.');
$source = json_decode(file_get_contents(__DIR__ . '/forcelog-zones.json'), true, 512, JSON_THROW_ON_ERROR);
$decisions = require __DIR__ . '/forcelog-zone-decisions.php';
if (count($source) !== 46 || count(array_unique(array_column($source, 'id'))) !== 46
    || array_sum(array_map(static fn ($zone) => count($zone['members']), $source)) !== 658) {
    throw new RuntimeException('The zone snapshot must contain all 46 zone rows and 658 memberships.');
}
$tariffs = [];
$file = fopen(__DIR__ . '/forcelog-tariffs.tsv', 'r');
fgetcsv($file, 0, "\t", '"', '');
while (($line = fgetcsv($file, 0, "\t", '"', '')) !== false) {
    [$row, $name, $delivery, $return, $estimate] = $line;
    if (!ctype_digit($row) || isset($tariffs[$row]) || !ctype_digit($delivery) || !ctype_digit($return)
        || !preg_match('/^(\d+)H(?: - (\d+)H)?$/D', $estimate, $hours)
        || (int) ($hours[2] ?? $hours[1]) < (int) $hours[1]) {
        throw new RuntimeException('Invalid tariff snapshot row: ' . $row);
    }
    $tariffs[$row] = [$name, (int) $delivery, (int) $return, (int) $hours[1], (int) ($hours[2] ?? $hours[1])];
}
fclose($file);
if (count($tariffs) !== 387 || array_diff(range(1, 387), array_keys($tariffs))) {
    throw new RuntimeException('The tariff snapshot must contain rows 1 to 387.');
}

function reportRows(string $filename, array $headers, array $rows): void
{
    $file = fopen($filename, 'w');
    if (!$file) throw new RuntimeException('Could not write ' . basename($filename));
    fputcsv($file, $headers, "\t", '"', '');
    foreach ($rows as $row) fputcsv($file, $row, "\t", '"', '');
    fclose($file);
}

$settings = valimexDatabaseSettings();
$settings['name'] = $schema;
$pdo = valimexPdo($settings);
$lockName = 'valimex_migrate_' . $schema;
$lock = $pdo->prepare('SELECT GET_LOCK(?, 15)');
$lock->execute([$lockName]);
if ((int) $lock->fetchColumn() !== 1) throw new RuntimeException('Catalog is locked by another import or migration.');

$memberships = $zoneReport = $referenceReport = [];
$counts = ['zones_added' => 0, 'cities_added' => 0, 'associations_added' => 0,
    'tariffs_added' => 0, 'references_changed' => 0, 'omitted_zones' => 0, 'inactive_empty_zones' => 0];
try {
    $pdo->beginTransaction();
    $pdo->query('SELECT id FROM villes ORDER BY id FOR UPDATE')->fetchAll();
    $cities = valimexCityCatalog($pdo, false);
    if (count(array_filter($cities, static fn ($city) => str_starts_with($city['tariff_source_key'] ?? '', 'forcelog:'))) < 356) {
        throw new RuntimeException('Run the complete tariff importer before importing delivery memberships.');
    }
    $referenceConstraint = (bool) $pdo->query("SHOW INDEX FROM villes WHERE Key_name = 'uq_villes_reference'")->fetch();
    $index = valimexCityIndex($cities, false);
    $keyed = array_column(array_filter($cities, static fn ($city) => $city['delivery_source_key'] !== null), null, 'delivery_source_key');
    $zoneAdd = $pdo->prepare("INSERT INTO zones (name, reference, villes_ids, livreurs, statu, code_envoie, code_retour, delivery_source_id, delivery_source_name)
        VALUES (?, ?, '', 0, ?, '', '', ?, ?)");
    $zoneClaim = $pdo->prepare('UPDATE zones SET delivery_source_id = ?, delivery_source_name = ? WHERE id = ?');
    $zoneIndex = $pdo->query('SELECT id, name, delivery_source_id FROM zones ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_ASSOC);
    $catalog = [];
    $tariffLocations = [];
    foreach ($decisions['tariffs'] as $row => $name) $tariffLocations[valimexCityKey($name)] = $row;
    foreach ($source as $zone) {
        $zoneName = trim($zone['name']);
        if (!$zone['members'] && ($zoneName === '' || preg_match('/^Zone - \d+$/iD', $zoneName))) {
            $counts['omitted_zones']++;
            $zoneReport[] = [$zone['id'], $zoneName, '', 0, 'omitted placeholder'];
            continue;
        }
        $zoneId = 0;
        $existing = array_filter($zoneIndex, static fn ($record) => (int) $record['delivery_source_id'] === $zone['id']);
        if (!$existing) {
            $key = valimexCityKey($zoneName);
            $existing = array_filter($zoneIndex, static fn ($record) => $record['delivery_source_id'] === null
                && (valimexCityKey($record['name']) === $key || ($zone['id'] === 34 && valimexCityKey($record['name']) === 'casablanca')));
            if (count($existing) > 1) throw new RuntimeException('Multiple existing zones match ' . $zoneName);
        }
        if ($existing) {
            $zoneId = (int) reset($existing)['id'];
            $zoneClaim->execute([$zone['id'], $zoneName, $zoneId]);
        } else {
            $zoneAdd->execute([$zoneName, 'FLZ' . $zone['id'], $zone['members'] ? 'Active' : 'Inactive', $zone['id'], $zoneName]);
            $zoneId = (int) $pdo->lastInsertId();
            $counts['zones_added']++;
        }
        if (!$zone['members']) $counts['inactive_empty_zones']++;
        $zoneReport[] = [$zone['id'], $zoneName, $zoneId, count($zone['members']), $zone['members'] ? 'populated' : 'inactive empty zone'];

        foreach ($zone['members'] as $member) {
            $name = $decisions['aliases'][$zone['id']][valimexCityKey($member)] ?? $member;
            $name = mb_convert_case(trim($name), MB_CASE_TITLE);
            $baseKey = valimexCityKey($name);
            $sourceKey = 'forcelog-zone:' . str_replace(' ', '-', $baseKey);
            $matches = $index[$baseKey] ?? [];
            $existingCity = $keyed[$sourceKey] ?? (count($matches) === 1 ? reset($matches) : null);
            $issue = count($matches) > 1 && !$existingCity ? 'Multiple existing catalog identities match this source label.' : '';
            if ($issue) {
                $name .= ' (' . $zoneName . ')';
                $sourceKey .= '-zone-' . $zone['id'];
                $existingCity = $keyed[$sourceKey] ?? null;
            }
            $key = $existingCity ? 'id:' . $existingCity['id'] : $sourceKey;
            $catalog[$key] ??= [
                'name' => $existingCity['name'] ?? $name,
                'source_key' => $existingCity['delivery_source_key'] ?? $sourceKey,
                'existing' => $existingCity, 'tariff' => $tariffLocations[$baseKey] ?? null, 'zones' => [], 'aliases' => [],
                'issue' => $issue ?: ($decisions['review'][$member] ?? ''),
            ];
            $catalog[$key]['aliases'][$member] = true;
            $catalog[$key]['zones'][$zoneId] = true;
            $memberships[] = [$zone['id'], $zoneName, $member, $zoneId, $key];
        }
    }

    // Reserve the documented examples, then retain valid existing references.
    $names = [];
    foreach ($cities as $city) $names['id:' . $city['id']] = $city['name'];
    foreach ($catalog as $key => $city) $names[$key] = $city['name'];
    uasort($names, static fn ($a, $b) => [strlen(valimexCityReferenceLetters($a)), valimexCityKey($a), $a]
        <=> [strlen(valimexCityReferenceLetters($b)), valimexCityKey($b), $b]);
    $examples = array_combine(array_map('valimexCityKey', array_keys($decisions['references'])), array_values($decisions['references']));
    $assigned = $used = $fixed = $candidates = [];
    foreach ($names as $key => $name) {
        $reference = $examples[valimexCityKey($name)] ?? null;
        if (!$referenceConstraint && $reference && !isset($used[$reference]) && valimexValidCityReference($name, $reference)) {
            $assigned[$key] = $reference;
            $used[$reference] = $key;
            $fixed[$key] = true;
        }
    }
    foreach ($cities as $city) {
        $key = 'id:' . $city['id'];
        $reference = $city['reference'];
        if (!isset($assigned[$key]) && !isset($used[$reference])
            && valimexValidCityReference($city['name'], $reference)) {
            $assigned[$key] = $reference;
            $used[$reference] = $key;
            if ($referenceConstraint) $fixed[$key] = true;
        }
    }
    $allocate = static function (string $key, array &$visited) use (&$allocate, &$used, &$assigned, &$candidates, $names, $fixed): bool {
        $candidates[$key] ??= valimexCityReferenceCandidates($names[$key]);
        foreach ($candidates[$key] as $reference) {
            if (!isset($used[$reference])) {
                $assigned[$key] = $reference;
                $used[$reference] = $key;
                return true;
            }
        }
        foreach ($candidates[$key] as $reference) {
            $other = $used[$reference];
            if (!isset($visited[$reference]) && !isset($fixed[$other])) {
                $visited[$reference] = true;
                if ($allocate($other, $visited)) {
                    $assigned[$key] = $reference;
                    $used[$reference] = $key;
                    return true;
                }
            }
        }
        return false;
    };
    foreach ($names as $key => $name) {
        $visited = [];
        if (!isset($assigned[$key]) && !$allocate($key, $visited)) {
            throw new RuntimeException('No unique reference made of the letters in ' . $name . '. Import rolled back.');
        }
    }
    $refUpdate = $pdo->prepare('UPDATE villes SET reference = ? WHERE id = ? AND BINARY reference <> BINARY ?');
    foreach ($cities as $city) {
        $reference = $assigned['id:' . $city['id']];
        $refUpdate->execute([$reference, $city['id'], $reference]);
        $counts['references_changed'] += $refUpdate->rowCount();
    }

    $add = $pdo->prepare("INSERT INTO villes (name, zones_name, reference, code_retour, delivery_source_key,
        tariff_state) VALUES (?, '', ?, '', ?, ?)");
    $claim = $pdo->prepare("UPDATE villes SET delivery_source_key = ?, tariff_state = ? WHERE id = ?");
    $link = $pdo->prepare('INSERT INTO delivery_zone_cities (zone_id, ville_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE zone_id = VALUES(zone_id)');
    $alias = $pdo->prepare('INSERT INTO ville_aliases (ville_id, alias) VALUES (?, ?) ON DUPLICATE KEY UPDATE alias = VALUES(alias)');
    $price = $pdo->prepare("UPDATE villes SET tariff_source_key = ?, tariff_state = 'configured', frais_livraison_m = ?,
        frais_livraison_a = ?, frais_retour_m = ?, frais_retour_a = ?, delai_min = ?, delai_max = ? WHERE id = ? AND tariff_source_key IS NULL");
    foreach ($catalog as $key => &$city) {
        $existing = $city['existing'];
        $firstImport = !$existing || $existing['delivery_source_key'] === null;
        $tariff = $city['tariff'];
        $state = $existing['tariff_state'] ?? ($city['issue'] ? 'review' : 'missing');
        if ($existing) {
            $id = (int) $existing['id'];
            if ($firstImport) $claim->execute([$city['source_key'], $state, $id]);
        } else {
            $add->execute([$city['name'], $assigned[$key], $city['source_key'], $state]);
            $id = (int) $pdo->lastInsertId();
            $counts['cities_added']++;
        }
        if ($tariff && $firstImport && (!$existing || $existing['tariff_state'] !== 'configured')) {
            [$raw, $shipping, $returnFee, $min, $max] = $tariffs[$tariff];
            $price->execute(['forcelog:' . str_replace(' ', '-', valimexCityKey($raw)), $shipping, $shipping, $returnFee, $returnFee, $min, $max, $id]);
            $counts['tariffs_added'] += $price->rowCount();
            $alias->execute([$id, $raw]);
        }
        foreach (array_keys($city['zones']) as $zoneId) {
            $link->execute([$zoneId, $id]);
            $counts['associations_added'] += $link->rowCount();
        }
        foreach (array_keys($city['aliases']) as $name) $alias->execute([$id, $name]);
        $city['id'] = $id;
    }
    unset($city);
    if (!$referenceConstraint) {
        $pdo->exec("UPDATE villes SET tariff_state = 'review' WHERE tariff_source_key = 'forcelog:houara' AND zones_id IS NULL");
    }
    $pdo->commit();
    // MariaDB DDL commits implicitly, so enforce the format after the transactional backfill.
    if (!$referenceConstraint) {
        $pdo->exec("ALTER TABLE villes ADD UNIQUE KEY uq_villes_reference (reference),
            ADD CONSTRAINT chk_villes_reference CHECK (reference REGEXP BINARY '^[A-Z]{3}$')");
    }

    $dbCities = array_column(valimexCityCatalog($pdo, false), null, 'id');
    $zoneNames = $pdo->query('SELECT id, COALESCE(delivery_source_name, name) FROM zones')->fetchAll(PDO::FETCH_KEY_PAIR);
    $idsByZone = [];
    foreach ($pdo->query('SELECT zone_id, ville_id FROM delivery_zone_cities ORDER BY zone_id, ville_id') as $row) {
        $idsByZone[$row['ville_id']][] = $zoneNames[$row['zone_id']];
    }
    foreach ($dbCities as $dbCity) {
        $referenceReport[] = [$dbCity['id'], $dbCity['name'], $dbCity['reference'], $dbCity['zone_name'] ?? '',
            implode(' | ', $idsByZone[$dbCity['id']] ?? []), $dbCity['tariff_state'], $dbCity['tariff_source_key'] ?? ''];
    }
    $seen = [];
    foreach ($memberships as &$row) {
        $city = $catalog[$row[4]];
        $dbCity = $dbCities[$city['id']];
        $pair = $row[3] . ':' . $city['id'];
        $mapping = isset($seen[$pair]) ? 'repeated membership'
            : (count($city['zones']) > 1 ? 'shared across zones' : 'member');
        $seen[$pair] = true;
        $row = [ ...array_slice($row, 0, 4), $city['id'], $city['name'], $dbCity['reference'], $mapping,
            $dbCity['tariff_state'], $dbCity['tariff_source_key'] ?? '', $city['tariff'] ?? '',
            $city['issue'] ?: ($decisions['unconfirmed_aliases'][$row[2]] ?? '')];
    }
    unset($row);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
} finally {
    $pdo->query('SELECT RELEASE_LOCK(' . $pdo->quote($lockName) . ')')->fetchColumn();
}

echo json_encode(['source_zones' => count($source), 'source_memberships' => count($memberships),
    'source_tariffs' => count($tariffs), 'catalog_cities' => count($dbCities), 'mapped_cities' => count($idsByZone),
    'unique_memberships' => count($seen), ...$counts], JSON_UNESCAPED_SLASHES) . PHP_EOL;
if ($reportDir !== null) {
    reportRows($reportDir . '/forcelog-zone-report.tsv', ['Source zone ID', 'Source zone', 'Zone ID', 'Source members', 'Result'], $zoneReport);
    reportRows($reportDir . '/forcelog-memberships-report.tsv', ['Source zone ID', 'Source zone', 'Source locality',
        'Zone ID', 'City ID', 'Catalog name', 'Reference', 'Result', 'Tariff state', 'Tariff key', 'New tariff row', 'Review note'], $memberships);
    reportRows($reportDir . '/forcelog-references-report.tsv', ['City ID', 'City', 'Reference', 'Operational zone',
        'Delivery zones', 'Tariff state', 'Tariff key'], $referenceReport);
}
