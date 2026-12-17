<?php

function sellerDashboardData(PDO $pdo, int $sellerId, DateTimeImmutable $today, int $days): array
{
    $end = $today->modify('+1 day');
    $start = $end->modify("-$days days");
    $previous = $start->modify("-$days days");
    $cohort = "vendeur_id = ? AND creation_date >= ? AND creation_date < ?
        AND status_code NOT IN ('draft', 'import_edit')";
    $range = [$sellerId, $start->format('Y-m-d'), $end->format('Y-m-d')];
    $run = static function (string $sql, array $params) use ($pdo): PDOStatement {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    };
    $current = $run("SELECT status_code, COUNT(*) FROM active_expeditions WHERE $cohort GROUP BY status_code", $range)
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $prior = $run("SELECT status_code, COUNT(*) FROM active_expeditions WHERE $cohort GROUP BY status_code",
        [$sellerId, $previous->format('Y-m-d'), $start->format('Y-m-d')])->fetchAll(PDO::FETCH_KEY_PAIR);
    $recent = $run("SELECT tracking_code, client_name, client_ville, status_code, statut, last_operation_date
        FROM active_expeditions WHERE $cohort ORDER BY creation_date DESC, id DESC LIMIT 6", $range)->fetchAll();
    $created = $run("SELECT DATE(creation_date), COUNT(*) FROM active_expeditions WHERE $cohort GROUP BY DATE(creation_date)", $range)
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $delivered = $run("SELECT DATE(date_livraison), COUNT(*) FROM active_expeditions WHERE $cohort
        AND status_code = 'delivered' AND date_livraison >= ? AND date_livraison < ? GROUP BY DATE(date_livraison)",
        [...$range, $range[1], $range[2]])->fetchAll(PDO::FETCH_KEY_PAIR);

    $bucketSize = match ($days) { 7 => 1, 30 => 7, 90 => 15, default => 30 };
    $activity = [];
    for ($day = $start; $day < $end;) {
        $bucketStart = $day;
        $totals = [0, 0];
        for ($offset = 0; $offset < $bucketSize && $day < $end; $offset++, $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $totals[0] += $created[$key] ?? 0;
            $totals[1] += $delivered[$key] ?? 0;
        }
        $last = $day->modify('-1 day');
        $label = $bucketStart->format('d/m') . ($bucketSize > 1 ? ' – ' . $last->format('d/m') : '');
        $activity[] = [$label, ...$totals];
    }

    $pickup = $run("SELECT ramassage_id, vendeur_ville, date_ramassage, statu FROM ramassage
        WHERE vendeur_id = ? AND date_ramassage >= ?
        AND statu IN ('En Attente Ramassage', 'Ramassage En Cour', 'Ramassage Reporté')
        ORDER BY date_ramassage, id LIMIT 1", [$sellerId, $today->format('Y-m-d')])->fetch() ?: null;

    return compact('start', 'end', 'current', 'prior', 'recent', 'activity', 'pickup');
}

function sellerDashboardMetrics(array $counts): array
{
    $pending = array_intersect_key($counts, array_flip(['created', 'pickup_requested', 'pickup_assigned', 'postponed']));
    return [
        'total' => array_sum($counts),
        'delivered' => (int) ($counts['delivered'] ?? 0),
        'waiting' => array_sum($pending),
        'cancelled' => (int) ($counts['cancelled'] ?? 0),
    ];
}

function sellerDashboardDate(string $date): string
{
    static $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $value = new DateTimeImmutable($date);
    return $value->format('j') . ' ' . $months[(int) $value->format('n') - 1] . ' ' . $value->format('Y');
}

