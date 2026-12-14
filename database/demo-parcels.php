<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../Config/Database.php';
require __DIR__ . '/../Config/Parcel_Status.php';
require __DIR__ . '/../Vendeur/includes/Parcel_Pricing.php';

const DEMO_EMAIL = 'demo-vendeur@example.invalid';
const DEMO_SELLER_CODE = 'VL-DEMO';
const DEMO_REFERENCE = 'DEMO-VLX-';
const DEMO_SIZE = 30;

$options = getopt('', ['local-development', 'cleanup', 'help']);
if (isset($options['help'])) {
    echo "php database/demo-parcels.php --local-development [--cleanup]\n";
    exit;
}

function demoStatement(PDO $pdo, string $sql, array $values = []): PDOStatement
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);
    return $stmt;
}

function demoSeller(PDO $pdo, bool $cleanup): ?int
{
    $row = demoStatement($pdo, 'SELECT id, code_vendeur FROM vendeurs WHERE email = ? FOR UPDATE', [DEMO_EMAIL])->fetch();
    if ($row) {
        if ($row['code_vendeur'] !== DEMO_SELLER_CODE) {
            throw new RuntimeException('The demo email is already claimed by a different seller.');
        }
        return (int) $row['id'];
    }
    if ($cleanup) {
        return null;
    }

    $password = getenv('VALIMEX_DEMO_PASSWORD');
    if ($password === false || strlen($password) < 12 || strlen($password) > 72 || trim($password) !== $password) {
        throw new RuntimeException('Set VALIMEX_DEMO_PASSWORD to a new 12–72 byte password for the local demo seller.');
    }
    $city = demoStatement($pdo, "SELECT name, zones_name FROM villes WHERE name = 'Casablanca' AND statu = 'Active' LIMIT 1")->fetch();
    if (!$city) {
        throw new RuntimeException('The active Casablanca tariff is required by this fixture.');
    }
    demoStatement($pdo, "INSERT INTO vendeurs
        (code_vendeur, nom_store, nom_complet, email, telephone, password, ville_ramassage, zone_ramassage,
            adresse_complete, statut_compte)
        VALUES (?, 'Atelier Démo', 'Salma Benali', ?, '0600000000', ?, ?, ?, 'Adresse fictive de démonstration', 'actif')",
        [DEMO_SELLER_CODE, DEMO_EMAIL, password_hash($password, PASSWORD_DEFAULT), $city['name'], $city['zones_name']]);
    return (int) $pdo->lastInsertId();
}

function demoFixturePath(string $status): array
{
    $pickup = ['En Attente', 'En Attente Ramassage', 'Ramassage En Cour', 'Ramassé', 'Entrepote', 'En Cours de Livraison'];
    if (in_array($status, $pickup, true)) {
        return array_slice($pickup, 0, array_search($status, $pickup, true) + 1);
    }
    $returns = ['Retour Entrepot', 'Demande Retour', 'Retourné'];
    if (in_array($status, $returns, true)) {
        return [...$pickup, 'Refusé', ...array_slice($returns, 0, array_search($status, $returns, true) + 1)];
    }
    if ($status === 'Annulé') {
        return ['En Attente', 'En Attente Ramassage', 'Annulé'];
    }
    return [...$pickup, $status];
}

function seedDemoParcels(PDO $pdo, int $sellerId, array $existing): int
{
    $destinations = [
        ['Casablanca', 'Maârif'], ['Bouskoura', 'Ville Verte'], ['Dar Bouazza', 'Tamaris'],
        ['Nouasser', 'Aéropôle'], ['Had Soualem', 'Centre'], ['Errahma', 'Centre'],
    ];
    $firstNames = ['Yassine', 'Imane', 'Omar', 'Salma', 'Hamza', 'Nour', 'Aya', 'Mehdi', 'Meryem', 'Anas'];
    $lastNames = ['El Amrani', 'Bennani', 'El Fassi', 'Bouazza', 'Karimi', 'Idrissi', 'Alaoui', 'Benali', 'Berrada'];
    $products = ['Sac de sport', 'Ensemble en lin', 'Coffret de thé', 'Lampe de bureau', 'Panier tressé',
        'Carnet et stylo', 'Housse de coussin', 'Écharpe en coton', 'Organisateur de voyage', 'Gourde isotherme'];
    $statuses = [
        'Livré', 'En Cours de Livraison', 'Livré', 'Entrepote', 'Livré', 'Annulé',
        'Livré', 'Livré', 'Retour Entrepot', 'Livré', 'Ramassé', 'Livré',
        'Retourné', 'Livré', 'Refusé', 'En Attente', 'Livré', 'Ramassage En Cour',
        'Livré', 'Demande Retour', 'Entrepote', 'Livré', 'Pas De Répons 1', 'Livré',
        'En Attente Ramassage', 'Reporté', 'En Cours de Livraison', 'Annulé', 'En Attente', 'Livré',
    ];
    $transitions = $pdo->query('SELECT DISTINCT from_code, to_code FROM parcel_transitions')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    $ids = $pdo->query("SELECT name, id FROM villes WHERE statu = 'Active'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $today = new DateTimeImmutable($pdo->query('SELECT CURRENT_DATE')->fetchColumn(), new DateTimeZone('UTC'));
    $rates = [];
    foreach ($destinations as [$city]) {
        $rate = isset($ids[$city]) ? sellerParcelRate($pdo, $sellerId, (int) $ids[$city]) : null;
        if ($rate === null || in_array(null, [$rate['livraison'], $rate['annulation'], $rate['refus']], true)) {
            throw new RuntimeException("A complete real tariff is missing for $city.");
        }
        $rates[$city] = $rate;
    }

    $register = $pdo->prepare('INSERT INTO seller_demo_parcels (tracking_code, vendeur_id) VALUES (?, ?)');
    $clock = $pdo->prepare('SET timestamp = ?');
    $setClock = static function (DateTimeImmutable $date) use ($clock): void {
        $clock->bindValue(1, $date->getTimestamp(), PDO::PARAM_INT);
        $clock->execute();
    };
    $mark = $pdo->prepare('SET @valimex_fixture_tracking = CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci');
    $insert = $pdo->prepare("INSERT INTO expeditions
        (tracking_code, vendeur_id, vendeur_name, vendeur_phone, client_name, client_phone, client_ville,
         client_quartier, client_adresse, ville_livraison_id, ville_ramassage_id, zone_ramassage_id,
         zone_livraison_id, zone_livraison, title, quantites, commentaire, prix, tarif, frais_retour, frais_refus,
         statut, creation_date, last_operation_date, tarif_confirme_at, delai_min_confirme, delai_max_confirme)
        VALUES (?, ?, 'Atelier Démo', '0600000000', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Colis fictif de démonstration.',
            ?, ?, ?, ?, 'En Attente', NOW(), NOW(), NOW(), ?, ?)");
    $update = $pdo->prepare("UPDATE expeditions SET old_statut = statut, statut = ?, last_operation_date = NOW(),
        date_ramassage = COALESCE(?, date_ramassage), date_reception = COALESCE(?, date_reception),
        date_livraison = COALESCE(?, date_livraison), statut_paiement = COALESCE(?, statut_paiement)
        WHERE id = ? AND vendeur_id = ?");
    $created = 0;

    foreach ($statuses as $index => $status) {
        $reference = DEMO_REFERENCE . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
        if (isset($existing[$reference])) {
            continue;
        }
        $date = $today->modify('-' . (1 + intdiv((DEMO_SIZE - 1 - $index) * 27, DEMO_SIZE - 1)) . ' days')->setTime(8, 9 + $index);
        [$city, $district] = $destinations[$index % count($destinations)];
        $rate = $rates[$city];
        $price = max((float) $rate['livraison'], 95 + ($index * 37) % 495) + 15;
        $register->execute([$reference, $sellerId]);
        $mark->execute([$reference]);
        $setClock($date);
        $insert->execute([
            $reference, $sellerId, $firstNames[$index % count($firstNames)] . ' ' . $lastNames[intdiv($index, 3) % count($lastNames)],
            '06000000' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT), $city, $district, 'Adresse fictive, ' . $district,
            $rate['id'], $rate['origin_id'], $rate['origin_zone'], $rate['zones_id'], $rate['zones_name'],
            'Démo · ' . $products[$index % count($products)], 1 + ($index % 3 === 0), $price,
            $rate['livraison'], $rate['annulation'], $rate['refus'], $rate['delai_min'], $rate['delai_max'],
        ]);
        $parcelId = (int) $pdo->lastInsertId();
        $from = 'created';
        foreach (array_slice(demoFixturePath($status), 1) as $step) {
            $to = parcelStatusCode($step);
            if (!in_array($to, $transitions[$from] ?? [], true)) {
                throw new RuntimeException("Invalid fixture transition for $reference ($from → $to).");
            }
            $date = $date->modify('+107 minutes');
            $setClock($date);
            $recorded = $date->format('Y-m-d H:i:s');
            $delivery = match ($to) {
                'delivered' => $recorded,
                'postponed' => $today->modify('+2 days')->format('Y-m-d 11:00:00'),
                default => null,
            };
            $payment = $to === 'delivered'
                ? ($date->getTimestamp() <= time() - 86400 ? 'Facturé' : 'En Cours de Facturation') : null;
            $update->execute([$step, $from === 'pickup_assigned' && $to === 'picked_up' ? $recorded : null,
                $to === 'at_hub' ? $recorded : null, $delivery, $payment, $parcelId, $sellerId]);
            $from = $to;
        }
        $created++;
    }
    $pdo->exec('SET timestamp = DEFAULT, @valimex_fixture_tracking = NULL');
    return $created;
}

function cleanupDemoParcels(PDO $pdo, int $sellerId): int
{
    $dependent = demoStatement($pdo, "SELECT e.tracking_code FROM expeditions e JOIN seller_demo_parcels d USING (tracking_code)
        WHERE e.vendeur_id = ? AND d.vendeur_id = ? AND (
            e.seller_payment_id IS NOT NULL OR e.payment_demanded <> 0 OR e.stock_id IS NOT NULL
            OR e.bon_ramassage_id IS NOT NULL OR e.bon_ramassage_ref IS NOT NULL
            OR e.bon_reception_id IS NOT NULL OR e.bon_reception_ref IS NOT NULL
            OR e.bon_distribution_id IS NOT NULL OR e.bon_distribution_ref IS NOT NULL
            OR e.bon_retour_id IS NOT NULL OR e.bon_retour_ref IS NOT NULL
            OR e.bon_retour_livreur_id IS NOT NULL OR e.bon_retour_livreur_ref IS NOT NULL
            OR e.multi_colis_id IS NOT NULL OR e.reclamation_id IS NOT NULL
            OR e.bon_paiement_id IS NOT NULL OR e.bon_paiement_livreur_id IS NOT NULL
            OR EXISTS (SELECT 1 FROM expedition_stock_items i WHERE i.expedition_id = e.id)
            OR EXISTS (SELECT 1 FROM bon_reception_colis i WHERE i.colis_id = e.id)
            OR EXISTS (SELECT 1 FROM historique h WHERE h.code = e.tracking_code)
            OR EXISTS (SELECT 1 FROM parcel_events p WHERE p.parcel_source = 'expeditions' AND p.parcel_id = e.id
                AND p.demo_tracking_code IS NULL)
        ) LIMIT 1", [$sellerId, $sellerId])->fetchColumn();
    if ($dependent) {
        throw new RuntimeException("Cleanup stopped because $dependent has activity outside the fixture.");
    }
    $deleted = demoStatement($pdo, 'DELETE e FROM expeditions e JOIN seller_demo_parcels d USING (tracking_code)
        WHERE e.vendeur_id = ? AND d.vendeur_id = ?', [$sellerId, $sellerId])->rowCount();
    demoStatement($pdo, 'DELETE FROM seller_demo_parcels WHERE vendeur_id = ?', [$sellerId]);
    return $deleted;
}

$pdo = null;
$locked = false;
$exit = 0;
try {
    $settings = valimexDatabaseSettings();
    $appHost = parse_url(getenv('VALIMEX_BASE_URL') ?: 'http://localhost/', PHP_URL_HOST);
    $loopback = ['localhost', '127.0.0.1', '::1', '[::1]'];
    if (!array_key_exists('local-development', $options) || PHP_OS_FAMILY !== 'Windows'
        || !is_file(dirname(__DIR__, 2) . '/apache/conf/httpd.conf')
        || !in_array($settings['host'], $loopback, true) || !in_array($appHost, $loopback, true)
        || !preg_match('/^valimex(?:_test_[a-z0-9_]+)?$/D', $settings['name'])) {
        throw new RuntimeException('Run with --local-development from a local XAMPP VALIMEX checkout and loopback database.');
    }
    $cleanup = array_key_exists('cleanup', $options);
    $pdo = valimexPdo($settings);
    $pdo->exec("SET time_zone = '+00:00'");
    $lock = 'valimex_demo_' . substr(hash('sha256', $settings['name']), 0, 25);
    $locked = (int) demoStatement($pdo, 'SELECT GET_LOCK(?, 10)', [$lock])->fetchColumn() === 1;
    if (!$locked) {
        throw new RuntimeException('Another fixture command is running.');
    }
    $pdo->beginTransaction();
    $seller = demoSeller($pdo, $cleanup);
    if ($seller === null) {
        $result = 'No demo seller or parcels to clean up.';
    } else {
        $existing = demoStatement($pdo, 'SELECT d.tracking_code, e.vendeur_id FROM seller_demo_parcels d
            LEFT JOIN expeditions e USING (tracking_code) WHERE d.vendeur_id = ? FOR UPDATE', [$seller])->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($existing as $code => $owner) {
            if ((int) $owner !== $seller || !preg_match('/^DEMO-VLX-0(0[1-9]|[12][0-9]|30)$/D', $code)) {
                throw new RuntimeException('The demo parcel registry does not match its expected records.');
            }
        }
        $changed = $cleanup ? cleanupDemoParcels($pdo, $seller) : seedDemoParcels($pdo, $seller, $existing);
        $result = $cleanup ? "Removed $changed demo parcels and their fixture events."
            : "Added $changed demo parcels. " . DEMO_SIZE . ' fixture parcels are available for ' . DEMO_EMAIL . '.';
    }
    $pdo->commit();
    echo $settings['name'] . " — $result\n";
} catch (Throwable $error) {
    if ($pdo?->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . "\n");
    $exit = 1;
} finally {
    if ($locked) {
        demoStatement($pdo, 'SELECT RELEASE_LOCK(?)', [$lock]);
    }
}
exit($exit);
