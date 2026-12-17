<?php
require "../../Config/config.php";
require '../verify.php';

$days = isset($_GET['days']) ? intval($_GET['days']) : 7;
$startDate = date('Y-m-d H:i:s', strtotime("-$days days"));
$endDate = date('Y-m-d H:i:s');

// Livré =============================================================
    $queryLivre = $pdo->prepare("SELECT last_operation_date FROM active_expeditions WHERE status_code = 'delivered'
        AND vendeur_id = :vendeur_id AND last_operation_date BETWEEN :start AND :end");
    $queryLivre->execute([':vendeur_id' => $user_id, ':start' => $startDate, ':end' => $endDate]);
    $resultsLivre = $queryLivre->fetchAll(PDO::FETCH_COLUMN);

// Annulé ==========================================================
    $queryAnnule = $pdo->prepare("SELECT last_operation_date FROM active_expeditions WHERE status_code = 'cancelled'
        AND vendeur_id = :vendeur_id AND last_operation_date BETWEEN :start AND :end");
    $queryAnnule->execute([':vendeur_id' => $user_id, ':start' => $startDate, ':end' => $endDate]);
    $resultsAnnule = $queryAnnule->fetchAll(PDO::FETCH_COLUMN);

// Refusés =============================================================
    // ملاحظة: تم تصحيح 'Refuse' إلى 'Refusé' باش تطابق الطابل الجديدة
    $queryRefuses = $pdo->prepare("SELECT last_operation_date FROM active_expeditions WHERE status_code = 'refused'
        AND vendeur_id = :vendeur_id AND last_operation_date BETWEEN :start AND :end");
    $queryRefuses->execute([':vendeur_id' => $user_id, ':start' => $startDate, ':end' => $endDate]);
    $resultsRefuses = $queryRefuses->fetchAll(PDO::FETCH_COLUMN);
// =====================================================================

// Process all three datasets
$dataLivre = [];
$dataAnnule = [];
$dataRefuses = [];
$labels = [];

if ($days <= 15) {
    $dateMapLivre = [];
    foreach ($resultsLivre as $date) {
        $key = date('D j', strtotime($date));
        $dateMapLivre[$key] = ($dateMapLivre[$key] ?? 0) + 1;
    }
    
    // Process Annule
    $dateMapAnnule = [];
    foreach ($resultsAnnule as $date) {
        $key = date('D j', strtotime($date));
        $dateMapAnnule[$key] = ($dateMapAnnule[$key] ?? 0) + 1;
    }
    
    // Process Refuses
    $dateMapRefuses = [];
    foreach ($resultsRefuses as $date) {
        $key = date('D j', strtotime($date));
        $dateMapRefuses[$key] = ($dateMapRefuses[$key] ?? 0) + 1;
    }
    
    // Generate labels and data
    $period = new DatePeriod(
        new DateTime($startDate),
        new DateInterval('P1D'),
        (new DateTime($endDate))->modify('+1 day')
    );

    foreach ($period as $day) {
        $label = date('D j', $day->getTimestamp());
        $dataLivre[] = $dateMapLivre[$label] ?? 0;
        $dataAnnule[] = $dateMapAnnule[$label] ?? 0;
        $dataRefuses[] = $dateMapRefuses[$label] ?? 0;
        $labels[] = strtr(substr($label, 0, 3), [
            'Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mer', 'Thu' => 'Jeu',
            'Fri' => 'Ven', 'Sat' => 'Sam', 'Sun' => 'Dim'
        ]) . ' ' . date('j', $day->getTimestamp());
    }

} elseif ($days == 30) {
    // Process all datasets for 2-day intervals
    $processData = function($results, $startDate) {
        $dateMap = [];
        foreach ($results as $date) {
            $index = floor((strtotime($date) - strtotime($startDate)) / (60 * 60 * 24 * 2));
            $dateMap[$index] = ($dateMap[$index] ?? 0) + 1;
        }
        return $dateMap;
    };

    $dateMapLivre = $processData($resultsLivre, $startDate);
    $dateMapAnnule = $processData($resultsAnnule, $startDate);
    $dateMapRefuses = $processData($resultsRefuses, $startDate);

    // Generate labels and data
    for ($i = 0; $i < 15; $i++) {
        $d1 = date('j', strtotime("+".($i * 2)." days", strtotime($startDate)));
        $d2 = date('j', strtotime("+".($i * 2 + 1)." days", strtotime($startDate)));
        $labels[] = "$d1-$d2";
        $dataLivre[] = $dateMapLivre[$i] ?? 0;
        $dataAnnule[] = $dateMapAnnule[$i] ?? 0;
        $dataRefuses[] = $dateMapRefuses[$i] ?? 0;
    }

} else {
    // Monthly processing for all datasets
    $processMonthly = function($results) {
        $monthMap = [];
        foreach ($results as $date) {
            $key = date('Y-m', strtotime($date));
            $monthMap[$key] = ($monthMap[$key] ?? 0) + 1;
        }
        return $monthMap;
    };

    $monthMapLivre = $processMonthly($resultsLivre);
    $monthMapAnnule = $processMonthly($resultsAnnule);
    $monthMapRefuses = $processMonthly($resultsRefuses);

    $totalMonths = $days == 180 ? 6 : 12;
    for ($i = $totalMonths - 1; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $dataLivre[] = $monthMapLivre[$month] ?? 0;
        $dataAnnule[] = $monthMapAnnule[$month] ?? 0;
        $dataRefuses[] = $monthMapRefuses[$month] ?? 0;
        $labels[] = strtr(date('M', strtotime($month)), [
            'Jan' => 'Janv', 'Feb' => 'Fév', 'Mar' => 'Mars', 'Apr' => 'Avr',
            'May' => 'Mai', 'Jun' => 'Juin', 'Jul' => 'Juil', 'Aug' => 'Août',
            'Sep' => 'Sept', 'Oct' => 'Oct', 'Nov' => 'Nov', 'Dec' => 'Déc'
        ]);
    }
}

header('Content-Type: application/json');
echo json_encode([
    'Livre_data' => $dataLivre,
    'Annule_data' => $dataAnnule,
    'Refuses_data' => $dataRefuses,
    'dates' => $labels
]);
?>