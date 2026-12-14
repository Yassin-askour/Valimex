<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../Config/Database.php';

$settings = valimexDatabaseSettings();
$settings['name'] = 'valimex_test_benchmark';
$pdo = valimexPdo($settings);
$rows = (int) $pdo->query('SELECT COUNT(*) FROM expeditions')->fetchColumn();
$historyRows = (int) $pdo->query('SELECT COUNT(*) FROM historique')->fetchColumn();

if ($rows === 0 && $historyRows === 0) {
    $pdo->beginTransaction();
    $pdo->exec("INSERT INTO expeditions
        (tracking_code, vendeur_id, livreur_id, statut, statut_paiement, payment_demanded,
         bon_distribution_id, bon_retour_livreur_id, client_name, client_ville, prix, tarif, creation_date, last_operation_date)
        SELECT CONCAT('BENCH-', seq), IF(MOD(seq, 4) = 0, 1, 2 + MOD(seq, 199)), 1 + MOD(seq, 73),
               CASE MOD(seq, 11) WHEN 0 THEN 'Livré' WHEN 1 THEN 'Retourné'
                   WHEN 2 THEN 'Retour Entrepot' WHEN 3 THEN 'En Cours de Livraison'
                   WHEN 4 THEN 'Annulé' ELSE 'En Attente' END,
               IF(MOD(seq, 7) < 3, 'Facturé', 'Non Payé'), IF(MOD(seq, 13) = 0, 1, 0),
               1 + MOD(seq, 997), IF(MOD(seq, 11) IN (1, 2), 1 + MOD(seq, 499), NULL),
               'Client synthétique', 'Casablanca', 100.25 + MOD(seq, 700), 18.50,
               NOW() - INTERVAL MOD(seq, 120) DAY,
               NOW() - INTERVAL MOD(seq, 28800) MINUTE
        FROM seq_1_to_100000");
    $pdo->exec("INSERT INTO historique (code, vendeur_id, statu, date_text)
        SELECT CONCAT('BENCH-', 1 + MOD(seq - 1, 100000)),
               IF(MOD(1 + MOD(seq - 1, 100000), 4) = 0, 1, 2 + MOD(1 + MOD(seq - 1, 100000), 199)),
               IF(seq <= 100000, 'En Attente', 'Livré'), 'Événement synthétique'
        FROM seq_1_to_200000");
    $pdo->commit();
    $pdo->query('ANALYZE TABLE expeditions, historique')->fetchAll();
    $rows = 100000;
    $historyRows = 200000;
} elseif ($rows !== 100000 || $historyRows !== 200000
    || (int) $pdo->query("SELECT COUNT(*) FROM expeditions WHERE tracking_code LIKE 'BENCH-%'")->fetchColumn() !== $rows) {
    throw new RuntimeException('Use an empty isolated benchmark schema or the existing synthetic benchmark dataset.');
}

$queries = [
    'Seller list' => ['idx_expeditions_seller_list',
        "SELECT SQL_NO_CACHE id, tracking_code, statut, title, prix FROM expeditions %s
         WHERE vendeur_id=1 AND payment_demanded=0 AND statut<>'En Modification'
         ORDER BY last_operation_date DESC, id DESC LIMIT 10"],
    'Delivered seller list' => ['idx_expeditions_seller_status',
        "SELECT SQL_NO_CACHE id, tracking_code, statut, title, prix FROM expeditions %s
         WHERE vendeur_id=1 AND statut='Livré' AND payment_demanded=0
         ORDER BY last_operation_date DESC, id DESC LIMIT 10"],
    'Pending seller payout' => ['idx_expeditions_seller_payout',
        "SELECT SQL_NO_CACHE COUNT(*), SUM(prix), SUM(tarif) FROM expeditions %s
         WHERE vendeur_id=1 AND statut_paiement='Facturé' AND statut='Livré' AND payment_demanded=0"],
    'Courier delivery queue' => ['idx_expeditions_courier_status',
        "SELECT SQL_NO_CACHE id, tracking_code, statut FROM expeditions %s
         WHERE livreur_id=15 AND statut='En Cours de Livraison'
         ORDER BY last_operation_date DESC, id DESC LIMIT 10"],
    'Tracking lookup' => [null,
        "SELECT SQL_NO_CACHE id, tracking_code, statut FROM expeditions %s WHERE tracking_code='BENCH-12345'"],
    'Parcel history' => [null,
        "SELECT SQL_NO_CACHE id, statu, date_text FROM historique %s WHERE code='BENCH-12345' ORDER BY id DESC"],
];

printf("Synthetic dataset: %d shipments, %d tracking events.\n", $rows, $historyRows);
foreach ($queries as $label => [$index, $template]) {
    $variants = ['installed' => ''];
    if ($index) {
        $variants['without target index'] = 'IGNORE INDEX (' . $index . ')';
    }
    foreach ($variants as $variant => $hint) {
        $sql = sprintf($template, $hint);
        $plan = $pdo->query('EXPLAIN ' . $sql)->fetch(PDO::FETCH_ASSOC);
        $pdo->query($sql)->fetchAll();
        $samples = [];
        for ($i = 0; $i < 7; $i++) {
            $start = hrtime(true);
            $pdo->query($sql)->fetchAll();
            $samples[] = (hrtime(true) - $start) / 1_000_000;
        }
        sort($samples, SORT_NUMERIC);
        printf("%s | %s | key=%s | estimated rows=%s | %s | median %.2f ms\n",
            $label, $variant, $plan['key'] ?? 'none', $plan['rows'] ?? '—', $plan['Extra'] ?? '', $samples[3]);
    }
}
