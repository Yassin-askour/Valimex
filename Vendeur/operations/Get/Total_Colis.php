<?php
header('Content-Type: application/json');
require "../../Config/config.php";
require '../verify.php';

$days = isset($_GET['days']) ? intval($_GET['days']) : 365;

// كنقبلو statu من الجافاسكريبت
$statut = is_string($_GET['statu'] ?? null) ? trim($_GET['statu']) : null;

// 🔴 تصحيح مهم: يلا كان الجافاسكريبت كيصيفط 'Refuse' بلا إكسان، كنردوها صحيحة
if ($statut === 'Refuse') {
    $statut = 'Refusé';
}

$today = date('Y-m-d');
$startDate = date('Y-m-d', strtotime("-$days days"));
$prevStartDate = date('Y-m-d', strtotime("-" . ($days * 2) . " days"));
$prevEndDate = $startDate;

// ✅ بناء جزء WHERE حسب وجود الحالة (بدلنا statu بـ statut)
$whereClause = "creation_date >= :start AND creation_date < DATE_ADD(:end, INTERVAL 1 DAY) AND vendeur_id = :vendeur_id";
$statusParams = [];
if ($statut) {
    $whereClause .= parcelStatusFilter($statut, $statusParams);
}

// ✅ الاستعلام الحالي (من طابل expeditions)
$sqlCurrent = "SELECT COUNT(*) AS total FROM active_expeditions WHERE $whereClause";
$stmtCurrent = $pdo->prepare($sqlCurrent);

$paramsCurrent = [
    ':start' => $startDate,
    ':end' => $today,
    ':vendeur_id' => $user_id
];
$paramsCurrent += $statusParams;

$stmtCurrent->execute($paramsCurrent);
$currentTotal = $stmtCurrent->fetchColumn();

// ✅ الاستعلام السابق (من طابل expeditions)
$sqlPrevious = "SELECT COUNT(*) AS total FROM active_expeditions WHERE $whereClause";
$stmtPrevious = $pdo->prepare($sqlPrevious);

$paramsPrevious = [
    ':start' => $prevStartDate,
    ':end' => $prevEndDate,
    ':vendeur_id' => $user_id
];
$paramsPrevious += $statusParams;

$stmtPrevious->execute($paramsPrevious);
$previousTotal = $stmtPrevious->fetchColumn();

// ✅ حساب النسبة
$diff = $currentTotal - $previousTotal;
$percent = $previousTotal > 0 ? round(($diff / $previousTotal) * 100, 1) : 0;
$sign = $diff > 0 ? '+' : ($diff < 0 ? '-' : '');

$response = [
    'total_colis' => $currentTotal,
    'percent' => abs($percent),
    'sign' => $sign
];

$json = json_encode($response);
if ($json === false) {
    echo json_encode(['error' => 'JSON encode failed', 'details' => json_last_error_msg()]);
} else {
    echo $json;
}
die();
?>
