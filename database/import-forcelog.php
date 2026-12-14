<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../Config/Database.php';
require __DIR__ . '/../Config/Locations.php';

$options = getopt('', ['database:', 'report:', 'help']);
if (isset($options['help'])) {
    echo "php database/import-forcelog.php [--database=valimex_test_name] [--report=path.tsv]\n";
    exit;
}
$schema = $options['database'] ?? 'valimex';
if (!is_string($schema) || !preg_match('/^valimex(?:_test_[a-zA-Z0-9_]{1,48})?$/D', $schema)) {
    fwrite(STDERR, "Choose valimex or a valimex_test_<name> schema.\n");
    exit(1);
}

// Explicit reconciliations are keyed by the reference row, so ordinary names are never fuzzy-merged.
$canonical = [
    'Sidi Rahal' => [12], 'Nouasser' => [9], 'Médiouna' => [10], 'Tit Mellil' => [11, 13],
    'Dar Bouazza' => [4], 'Errahma' => [5], 'Meknès' => [15], 'Tétouan' => [16], 'Kénitra' => [17],
    'Salé' => [19], 'Salé El Jadida' => [20], 'Témara' => [21], 'Fès' => [23], 'Berrechid' => [24],
    'Agdz' => [31, 223], 'M’diq' => [54], 'Mechra Bel Ksiri' => [74], 'Sidi Kacem' => [76],
    'Lakhsas' => [81, 244], 'Ouarzazate' => [88], 'Ifrane' => [94], 'Inezgane' => [96],
    'Boukidan' => [108, 283], 'Benguerir' => [124], 'Sidi Smaïl' => [239, 264], 'Mellalyène' => [241],
    'Ajdir (Taza)' => [251], 'El Aïoun Sidi Mellouk' => [218, 292], 'Had Oulad Zbaïr' => [277, 370],
    'Aïn Beni Mathar' => [379, 387],
];
$alternate = [
    'Nouasser' => ['Nouasseur'], 'Errahma' => ['Al Rahma', 'Arrahma'], 'M’diq' => ['Mdiq'],
    'El Aïoun Sidi Mellouk' => ['El Aïoun Charqiya'], 'Had Oulad Zbaïr' => ['Oulad Zbaïr'],
];
$namesByRow = [];
foreach ($canonical as $name => $rows) {
    foreach ($rows as $row) $namesByRow[$row] = $name;
}
$unclear = [
    253 => 'Marina lacks a locality qualifier.',
    274 => 'Merzoqa may be a variant of Merzouga, but the separate source row gives no confirming detail.',
    278 => 'El Cap lacks a locality qualifier.',
    280 => 'Azghar occurs twice and can refer to more than one locality.',
    376 => 'Azghar occurs twice and can refer to more than one locality.',
    282 => 'Talla and Tala cannot be disambiguated from the table.',
    374 => 'Talla and Tala cannot be disambiguated from the table.',
    320 => 'Ait karmas may be a different locality from Ait Kamra. No reliable match was established.',
    334 => 'Alnifa may be a variant of Alnif, but the separate source row gives no confirming detail.',
    381 => 'Cafe maure lacks a locality qualifier.',
];

$file = fopen(__DIR__ . '/forcelog-tariffs.tsv', 'r');
$groups = $seen = [];
fgetcsv($file, 0, "\t", '"', '');
while (($line = fgetcsv($file, 0, "\t", '"', '')) !== false) {
    if (count($line) !== 5) throw new RuntimeException('Invalid tariff snapshot column count.');
    [$row, $rawName, $delivery, $return, $estimate] = $line;
    if (!ctype_digit($row) || isset($seen[$row]) || $rawName === '' || mb_strlen($rawName) > 100
        || !ctype_digit($delivery) || !ctype_digit($return)
        || !preg_match('/^(\d+)H(?: - (\d+)H)?$/D', $estimate, $hours)
        || (int) ($hours[2] ?? $hours[1]) < (int) $hours[1]) {
        throw new RuntimeException('Invalid tariff snapshot row: ' . $row);
    }
    $seen[$row] = true;
    $name = $namesByRow[$row] ?? mb_convert_case($rawName, MB_CASE_TITLE);
    $key = valimexCityKey($name);
    $groups[$key]['name'] = $name;
    $groups[$key]['rows'][] = (int) $row;
    $groups[$key]['aliases'][] = $rawName;
    $price = [(int) $delivery, (int) $return, (int) $hours[1], (int) ($hours[2] ?? $hours[1])];
    $groups[$key]['prices'][implode('/', $price)] = $price;
    if (isset($unclear[$row])) $groups[$key]['review'] = $unclear[$row];
}
fclose($file);
if (count($seen) !== 387 || array_diff(range(1, 387), array_keys($seen))) {
    throw new RuntimeException('The tariff snapshot must contain every source row from 1 to 387.');
}

$settings = valimexDatabaseSettings();
$settings['name'] = $schema;
$pdo = valimexPdo($settings);
$lock = $pdo->prepare('SELECT GET_LOCK(?, 15)');
$lock->execute(['valimex_migrate_' . $schema]);
if ((int) $lock->fetchColumn() !== 1) throw new RuntimeException('Catalog is locked by another import or migration.');

$report = [];
$counts = ['added' => 0, 'matched' => 0, 'unchanged' => 0, 'review' => 0, 'unassigned' => 0];
try {
    $pdo->beginTransaction();
    $pdo->query('SELECT id FROM villes ORDER BY id FOR UPDATE')->fetchAll();
    $cities = valimexCityCatalog($pdo, false);
    $index = valimexCityIndex($cities, false);
    $legalReferences = (bool) $pdo->query("SHOW INDEX FROM villes WHERE Key_name = 'uq_villes_reference'")->fetch();
    $references = array_fill_keys(array_column($cities, 'reference'), true);
    $known = array_column(array_filter($cities, static fn ($city) => $city['tariff_source_key'] !== null), null, 'tariff_source_key');
    $insert = $pdo->prepare("INSERT INTO villes (name, zones_name, zones_id, reference, code_retour, tariff_source_key,
        frais_livraison_m, frais_livraison_a, frais_retour_m, frais_retour_a, delai_min, delai_max)
        VALUES (?, '', NULL, ?, '', ?, ?, ?, ?, ?, ?, ?)");
    $update = $pdo->prepare('UPDATE villes SET tariff_source_key = ?, frais_livraison_m = ?, frais_livraison_a = ?,
        frais_retour_m = ?, frais_retour_a = ?, delai_min = ?, delai_max = ? WHERE id = ? AND tariff_source_key IS NULL');
    $aliasInsert = $pdo->prepare('INSERT INTO ville_aliases (ville_id, alias) VALUES (?, ?) ON DUPLICATE KEY UPDATE alias = VALUES(alias)');
    $claimed = [];

    foreach ($groups as $key => $group) {
        $name = $group['name'];
        $sourceKey = 'forcelog:' . str_replace(' ', '-', $key);
        $rows = implode(', ', $group['rows']);
        $prices = implode(' / ', array_keys($group['prices']));
        $names = array_unique([$name, ...$group['aliases'], ...($alternate[$name] ?? [])]);
        $matches = [];
        foreach ($names as $alias) $matches += $index[valimexCityKey($alias)] ?? [];
        $city = $known[$sourceKey] ?? (count($matches) === 1 ? reset($matches) : null);
        $issue = $group['review'] ?? null;
        if (count($group['prices']) !== 1) $issue = 'Conflicting delivery fees or estimates in the source rows.';
        if (count($matches) > 1 || ($city && (isset($claimed[$city['id']])
            || ($city['tariff_source_key'] !== null && $city['tariff_source_key'] !== $sourceKey)
            || ($matches && !isset($matches[$city['id']]))))) {
            $issue ??= 'More than one catalog identity matches these names, or the catalog record is already linked.';
        }
        if ($issue !== null) {
            $counts['review']++;
            $report[] = [$rows, $name, '', 'review', '', $prices, $issue];
            continue;
        }

        [$delivery, $return, $min, $max] = reset($group['prices']);
        $rate = [$delivery, $delivery, $return, $return, $min, $max];
        if (!$city) {
            $reference = 'FL' . min($group['rows']);
            if ($legalReferences) {
                $reference = current(array_diff(valimexCityReferenceCandidates($name), array_keys($references)));
                if (!$reference) throw new RuntimeException('Could not assign a unique reference to ' . $name);
                $references[$reference] = true;
            }
            $insert->execute([$name, $reference, $sourceKey, ...$rate]);
            $city = ['id' => (int) $pdo->lastInsertId(), 'name' => $name, 'zones_id' => null, 'zone_name' => null];
            $result = 'added';
        } elseif ($city['tariff_source_key'] === null) {
            $update->execute([$sourceKey, ...$rate, $city['id']]);
            $result = 'matched';
        } else {
            // Subsequent imports preserve tariff edits made through the administration interface.
            $result = 'unchanged';
        }
        $claimed[$city['id']] = true;
        $city['tariff_source_key'] = $sourceKey;
        foreach ($names as $alias) {
            $aliasInsert->execute([$city['id'], $alias]);
            $index[valimexCityKey($alias)][$city['id']] = $city;
        }
        $counts[$result]++;
        if ($city['zones_id'] === null) $counts['unassigned']++;
        $report[] = [$rows, $city['name'], $city['id'], $result, $city['zone_name'] ?? 'Unassigned', $prices,
            count($group['rows']) > 1 ? 'Equivalent rows with identical tariffs.' : ''];
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
} finally {
    $pdo->query('SELECT RELEASE_LOCK(' . $pdo->quote('valimex_migrate_' . $schema) . ')')->fetchColumn();
}

echo json_encode(['source_rows' => count($seen), ...$counts], JSON_UNESCAPED_SLASHES) . PHP_EOL;
if (isset($options['report'])) {
    $output = fopen($options['report'], 'w');
    if (!$output) throw new RuntimeException('Could not write the import report.');
    fputcsv($output, ['Source rows', 'Location', 'City ID', 'Result', 'Operational zone', 'Delivery/return/min/max', 'Note'], "\t", '"', '');
    foreach ($report as $row) fputcsv($output, $row, "\t", '"', '');
    fclose($output);
}
